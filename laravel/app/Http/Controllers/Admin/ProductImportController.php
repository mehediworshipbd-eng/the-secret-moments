<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Import\ImageStore;
use App\Services\Import\ProductImporter;
use App\Services\Import\WooStoreClient;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Products > Bulk import. Two ways in:
 *  - upload a CSV (our template, or a WooCommerce export)
 *  - paste a WooCommerce shop's category link: its products are read into a CSV first
 * The import then runs a few rows per request from the browser, so a slow host never times out.
 */
class ProductImportController extends Controller
{
    private const BATCH = 5;

    public function index()
    {
        $cats = CategoryController::tree(Category::orderBy('sort_order')->orderBy('id')->get());
        $mains = Category::whereNull('parent_id')->orderBy('sort_order')->get();
        return view('admin.products.import', compact('cats', 'mains'));
    }

    public function template()
    {
        $rows = [
            ProductImporter::TEMPLATE_HEADER,
            ['Matte Velvet Lipstick - Ruby Red', 'LIP-001', 'Cosmetic > Lips > Lipstick', '450', '550', '300', '20', 'Maybelline', 'Long lasting matte finish', '<p>Rich colour in one stroke.</p>', 'https://example.com/lipstick.jpg', 'active', '', ''],
            ['Silky Face Powder', 'FACE-010', 'Cosmetic > Face Makeup', '650', '', '420', '', '', '', '', '', '', '', ''],
            ['Silky Face Powder', 'FACE-010-L', '', '650', '', '420', '8', '', '', '', '', '', 'Light', 'FACE-010'],
            ['Silky Face Powder', 'FACE-010-M', '', '650', '', '420', '5', '', '', '', '', '', 'Medium', 'FACE-010'],
        ];
        return response()->streamDownload(function () use ($rows) {
            $fh = fopen('php://output', 'w');
            fwrite($fh, "\xEF\xBB\xBF");
            foreach ($rows as $r) fputcsv($fh, $r, ',', '"', '');
            fclose($fh);
        }, 'product-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    /** Step 1a: CSV upload. */
    public function upload(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:20480']);
        $token = Str::lower(Str::random(20));
        $request->file('file')->move($this->dir(), $token.'.csv');
        $rows = ProductImporter::readCsv($this->dir().'/'.$token.'.csv');
        if (! $rows) return back()->with('err', 'The file has no product rows. Use the template header row.');
        $this->saveJob($token, ['source' => $request->file('file')->getClientOriginalName(), 'total' => count($rows), 'options' => $this->options($request)]);
        return redirect()->route('admin.products.import.show', $token);
    }

    /** Step 1b: read a WooCommerce shop category, one page of 100 products per call (JS loops). */
    public function fetchShop(Request $request)
    {
        $data = $request->validate(['url' => 'required|url', 'page' => 'nullable|integer|min:1', 'token' => 'nullable|alpha_num']);
        if (! preg_match('#^(https?://[^/]+)/.*?product-category/(?:.+/)?([^/?]+)/?#', $data['url'], $m)) {
            return response()->json(['error' => 'Paste a category link like https://shop.com/product-category/colour-cosmetics/'], 422);
        }
        $page = (int) ($data['page'] ?? 1);
        $token = $data['token'] ?? Str::lower(Str::random(20));
        $host = parse_url($m[1], PHP_URL_HOST);
        $client = new WooStoreClient($m[1], strtoupper(substr(preg_replace('/[^a-z]/i', '', $host), 0, 2)).'-');
        try {
            $client->categories();
            [$rows, $more] = $client->productsPage($m[2], $page);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Could not read that shop: '.Str::limit($e->getMessage(), 200)], 422);
        }
        $file = $this->dir().'/'.$token.'.csv';
        WooStoreClient::writeCsv($file, $rows, append: $page > 1);
        $total = (int) $request->input('rows', 0) + count($rows);
        if (! $more) $this->saveJob($token, ['source' => $data['url'], 'total' => $total, 'options' => $this->options($request)]);
        return response()->json(['token' => $token, 'rows' => $total, 'more' => $more, 'next' => $page + 1,
            'done_url' => $more ? null : route('admin.products.import.show', $token)]);
    }

    /** Step 2: preview counts + category matches, then run. */
    public function show(string $token)
    {
        $job = $this->job($token);
        $rows = ProductImporter::readCsv($this->dir().'/'.$token.'.csv');
        $matcher = new \App\Services\Import\CategoryMatcher($job['options']['root'] ?: null);
        $groups = [];
        foreach ($rows as $r) {
            if (! empty($r['parent_sku'])) continue;
            // group by the one category of theirs that decided the match (a product often lists several)
            $match = $matcher->match($r['category'] ?? '');
            $src = $match['source'] ?: ($r['category'] ?? '');
            $groups[$src] ??= ['source' => $src, 'count' => 0, 'match' => $match];
            $groups[$src]['count']++;
        }
        uasort($groups, fn ($a, $b) => $b['count'] <=> $a['count']);
        $products = count(array_filter($rows, fn ($r) => empty($r['parent_sku'])));
        $fallback = $job['options']['fallback'] ? Category::find($job['options']['fallback']) : null;
        return view('admin.products.import-run', compact('token', 'job', 'groups', 'products', 'matcher', 'fallback') + ['batch' => self::BATCH]);
    }

    public function download(string $token)
    {
        $this->job($token);
        return response()->download($this->dir().'/'.$token.'.csv', 'products-'.$token.'.csv');
    }

    /** Step 3: import rows [offset, offset+BATCH). */
    public function run(Request $request, string $token, StockService $stock, ImageStore $images)
    {
        @set_time_limit(300);
        $job = $this->job($token);
        $offset = max(0, (int) $request->input('offset'));
        $rows = array_slice(ProductImporter::readCsv($this->dir().'/'.$token.'.csv'), $offset, self::BATCH);
        $importer = new ProductImporter($stock, $images, $job['options']);
        $out = [];
        foreach ($rows as $i => $row) $out[] = ['row' => $offset + $i + 2] + $importer->importRow($row);
        return response()->json(['results' => $out, 'next' => $offset + count($rows), 'done' => $offset + count($rows) >= $job['total']]);
    }

    private function options(Request $request): array
    {
        return [
            'root' => $request->input('root') ?: null,
            'fallback' => $request->input('fallback') ?: null,
            'status' => in_array($request->input('status'), ['draft', 'active', 'hidden'], true) ? $request->input('status') : 'draft',
            'default_stock' => max(0, (int) $request->input('default_stock', 0)),
            'images' => $request->boolean('images', true),
            'update' => $request->boolean('update', true),
            'skip_unmatched' => $request->boolean('skip_unmatched'),
        ];
    }

    private function dir(): string
    {
        $d = storage_path('app/imports');
        @mkdir($d, 0775, true);
        return $d;
    }

    private function saveJob(string $token, array $job): void
    {
        file_put_contents($this->dir().'/'.$token.'.json', json_encode($job + ['created_at' => now()->toIso8601String()]));
    }

    private function job(string $token): array
    {
        abort_unless(preg_match('/^[a-z0-9]{20}$/', $token) && is_file($this->dir().'/'.$token.'.json'), 404);
        return json_decode(file_get_contents($this->dir().'/'.$token.'.json'), true);
    }
}
