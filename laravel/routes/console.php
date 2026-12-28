<?php

use App\Models\Admin;
use App\Models\OtpCode;
use App\Models\Shipment;
use App\Services\Courier\CourierManager;
use App\Services\Import\CloviaClient;
use App\Services\Import\ImageStore;
use App\Services\Import\KalyaniClient;
use App\Services\Import\ProductImporter;
use App\Services\Import\ShapeLingerieClient;
use App\Services\Import\WooStoreClient;
use App\Services\PhotoCleanup;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

// php artisan tsm:create-admin  -> first Super Admin on the live server (no default password in seeds)
Artisan::command('tsm:create-admin {email} {name=Owner}', function (string $email, string $name) {
    $password = $this->secret('Password (min 8 characters)');
    if (strlen((string) $password) < 8) { $this->error('Password too short.'); return 1; }
    Admin::updateOrCreate(['email' => $email], ['name' => $name, 'role_id' => 1, 'password' => $password, 'is_active' => 1]);
    $this->info("Super Admin {$email} is ready. Log in at /".config('shop.admin_path').'/login');
})->purpose('Create or reset a Super Admin login');

// Bulk products, step 1: download a WooCommerce shop's category into our CSV template (open it in Excel, check, then import)
// php artisan tsm:fetch-woo lacefitawala.com colour-cosmetics   (category "all" = whole shop)
Artisan::command('tsm:fetch-woo {site} {category} {--out=} {--limit=0} {--prefix=LF-}', function (string $site, string $category) {
    $out = $this->option('out') ?: storage_path('app/imports/'.Str::slug(parse_url((str_contains($site, '://') ? '' : 'https://').$site, PHP_URL_HOST) ?: $site).'-'.$category.'.csv');
    $client = new WooStoreClient($site, $this->option('prefix'));
    $this->info('Reading categories...');
    $rows = $client->products($category, fn ($n) => $this->line("  {$n} rows so far"), (int) $this->option('limit'));
    WooStoreClient::writeCsv($out, $rows);
    $this->info(count($rows)." rows saved to {$out}");
})->purpose('Download products of a WooCommerce category into an import CSV');

// Bulk products from clovia.com (custom store): only sections that match our Inner Garments categories.
// Prices are rupees x --rate. Writes rows as it goes, so a stopped run keeps what it read.
// php artisan tsm:fetch-clovia --rate=1.28        (test first with --limit=3)
Artisan::command('tsm:fetch-clovia {--rate=1.28 : rupee to taka} {--out=} {--limit=0 : products per listing, 0 = all} {--only= : comma list, e.g. "Push Up,Thong"}', function () {
    $out = $this->option('out') ?: storage_path('app/imports/clovia-inner-garments.csv');
    $client = new CloviaClient((float) $this->option('rate'));
    $only = $this->option('only') ? explode(',', $this->option('only')) : null;
    $this->info('Reading Clovia category pages...');
    $picked = $client->pick(fn ($m) => $this->line('  '.$m), (int) $this->option('limit'), $only);
    $this->info(count($picked).' products to read. Reading details (sizes, photos, prices)...');
    WooStoreClient::writeCsv($out, []);
    $bar = $this->output->createProgressBar(count($picked)); $rows = 0; $miss = 0;
    foreach ($picked as $sku => $item) {
        $r = $client->productRows($item['url'], $item['category'], $sku);
        if (! $r) $miss++;
        WooStoreClient::writeCsv($out, $r, append: true);
        $rows += count($r);
        $bar->advance();
    }
    $bar->finish(); $this->newLine();
    $this->info("{$rows} rows saved to {$out}".($miss ? " ({$miss} product pages could not be read)" : ''));
})->purpose('Download matching clovia.com products into an import CSV');

// Bulk products from shapelingerie.com. Categories and short lines: config/import_shapelingerie.php
// php artisan tsm:fetch-shape     (adult items go to a second file: import that one with --adult)
Artisan::command('tsm:fetch-shape {--out=}', function (ShapeLingerieClient $client) {
    $out = $this->option('out') ?: storage_path('app/imports/shapelingerie.csv');
    $files = [$out => [], preg_replace('/\.csv$/', '-adult.csv', $out) => []];
    $adult = array_keys($files)[1];
    foreach ($products = $client->products() as $p) {
        array_push($files[in_array($p['handle'], config('import_shapelingerie.adult'), true) ? $adult : $out], ...$client->rows($p));
        if (! config('import_shapelingerie.products.'.$p['handle'])) $this->warn('Not in config/import_shapelingerie.php: '.$p['handle']);
    }
    foreach ($files as $file => $rows) { WooStoreClient::writeCsv($file, $rows); $this->line(count($rows)." rows saved to {$file}"); }
    $this->info(count($products).' products read.');
})->purpose('Download shapelingerie.com products into import CSV files');

// Bulk products from kalyaniinnerwear.com > All sets or Panties. Prices are rupees x --rate. Names and facts: config/import_kalyani.php
// php artisan tsm:fetch-kalyani panties --rate=1.28
Artisan::command('tsm:fetch-kalyani {collection=all-sets : all-sets or panties} {--rate=1.28 : rupee to taka} {--out=}', function (string $collection) {
    if (! config("import_kalyani.categories.{$collection}")) { $this->error('Collection must be all-sets or panties.'); return 1; }
    $out = $this->option('out') ?: storage_path("app/imports/kalyani-{$collection}.csv");
    $client = new KalyaniClient((float) $this->option('rate'), $collection);
    $rows = [];
    foreach ($products = $client->products() as $p) array_push($rows, ...$client->rows($p));
    WooStoreClient::writeCsv($out, $rows);
    $this->info(count($products).' products, '.count($rows)." rows saved to {$out}");
})->purpose('Download kalyaniinnerwear.com sets or panties into an import CSV');

// Bulk products, step 2: import a CSV (our template or a WooCommerce export). Same SKU again = update, not duplicate.
// php artisan tsm:import-products storage/app/imports/lacefitawala-com-colour-cosmetics.csv --root=cosmetic --status=draft --stock=10
Artisan::command('tsm:import-products {file} {--root= : main category slug to match names inside, e.g. cosmetic} {--fallback= : category id for rows with no match} {--status=draft} {--stock=0 : opening stock for new products} {--no-images} {--no-update} {--skip-unmatched : leave out products whose category matches none of ours} {--adult : mark as adult (discreet name on parcel)} {--max-photos=5 : photos per product}', function (string $file) {
    if (! is_file($file)) { $this->error("File not found: {$file}"); return 1; }
    $importer = new ProductImporter(app(StockService::class), app(ImageStore::class), [
        'root' => $this->option('root'), 'fallback' => $this->option('fallback'), 'status' => $this->option('status'),
        'default_stock' => (int) $this->option('stock'), 'images' => ! $this->option('no-images'), 'update' => ! $this->option('no-update'), 'skip_unmatched' => (bool) $this->option('skip-unmatched'), 'adult' => (bool) $this->option('adult'), 'max_images' => (int) $this->option('max-photos'),
    ]);
    $rows = ProductImporter::readCsv($file);
    $count = []; $notExact = [];
    $bar = $this->output->createProgressBar(count($rows));
    foreach ($rows as $i => $row) {
        $r = $importer->importRow($row);
        $count[$r['result']] = ($count[$r['result']] ?? 0) + 1;
        if (in_array($r['result'], ['error', 'skipped'], true)) { $this->newLine(); $this->warn('Row '.($i + 2).': '.$r['message']); }
        if (isset($r['category']) && empty($r['exact'])) $notExact[($row['category'] ?? '').' => '.$r['category']] = true;
        $bar->advance();
    }
    $bar->finish(); $this->newLine(2);
    foreach ($count as $k => $n) $this->line(str_pad($k, 10).$n);
    if ($notExact) { $this->newLine(); $this->warn('Put in the nearest category (no exact match):'); foreach (array_keys($notExact) as $l) $this->line('  '.$l); }
})->purpose('Bulk import products from a CSV file');

// Product photos: remove copies / blurry / promo-badge photos and put the best full product shot first.
// php artisan tsm:photo-cleanup            -> dry run, writes public/photo-audit.html to look at first
// php artisan tsm:photo-cleanup --apply    -> does it
Artisan::command('tsm:photo-cleanup {--apply} {--product= : one product id} {--limit=0}', function (PhotoCleanup $cleanup) {
    $apply = (bool) $this->option('apply');
    $q = Product::query()->whereHas('images')->orderBy('id');
    if ($this->option('product')) $q->whereKey($this->option('product'));
    if ((int) $this->option('limit')) $q->limit((int) $this->option('limit'));
    $total = $q->count(); $changes = []; $removed = 0; $reordered = 0;
    $bar = $this->output->createProgressBar($total);
    $q->chunkById(100, function ($products) use ($cleanup, $apply, &$changes, &$removed, &$reordered, $bar) {
        foreach ($products as $p) {
            $c = $cleanup->product($p, $apply);
            if ($c) { $changes[] = $c; $removed += count($c['removed']); if ($c['after'][0] !== $c['before'][0]) $reordered++; }
            $bar->advance();
        }
    });
    $bar->finish(); $this->newLine(2);
    $this->line("Products checked: {$total}");
    $this->line("Products changed: ".count($changes));
    $this->line("Main photo changed: {$reordered}");
    $this->line("Photos removed: {$removed}");
    if (! $apply) {
        $e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES);
        $img = fn ($p, $bad = false) => '<img src="/'.$e($p).'-sm.webp" style="width:110px;height:110px;object-fit:contain;border:2px solid '.($bad ? '#c00' : '#ddd').';margin:2px">';
        $html = '<!doctype html><meta charset="utf-8"><title>Photo cleanup preview</title><body style="font:14px sans-serif;margin:20px">'
            .'<h2>Photo cleanup preview: '.count($changes).' products change, '.$removed.' photos removed (red), main photo changes for '.$reordered.'</h2><p>Left = now, right = after. Nothing has changed yet; run with --apply.</p><table>';
        foreach ($changes as $c) {
            $gone = array_column($c['removed'], 'path');
            $html .= '<tr><td style="padding:6px;border-top:1px solid #eee;width:220px">#'.$c['product'].' '.$e($c['name']).'<br><small style="color:#888">'.$e(implode(' · ', array_column($c['removed'], 'why'))).'</small></td><td style="border-top:1px solid #eee">'
                .implode('', array_map(fn ($p) => $img($p, in_array($p, $gone, true)), $c['before'])).'</td><td style="border-top:1px solid #eee;padding-left:20px">'
                .implode('', array_map(fn ($p) => $img($p), $c['after'])).'</td></tr>';
        }
        file_put_contents(public_path('photo-audit.html'), $html.'</table>');
        $this->info('Preview: open /photo-audit.html on the site. Then run again with --apply.');
    } else {
        @unlink(public_path('photo-audit.html'));
        \App\Http\Middleware\PageCache::flush();
    }
})->purpose('Remove bad product photos and set the best main photo');

// Pull courier status for parcels not updated by webhook in the last 2 hours
Artisan::command('tsm:sync-shipments', function (CourierManager $couriers) {
    $n = 0;
    Shipment::with('courier', 'order')->where('is_active', 1)->whereIn('status', ['created', 'picked', 'in_transit'])
        ->whereHas('courier', fn ($q) => $q->where('code', '!=', 'manual')->whereNotNull('credentials'))
        ->where(fn ($q) => $q->whereNull('last_synced_at')->orWhere('last_synced_at', '<', now()->subHours(2)))
        ->limit(200)->get()->each(function ($s) use ($couriers, &$n) {
            try { $couriers->sync($s); $n++; } catch (\Throwable $e) { report($e); }
        });
    $this->info("Synced {$n} shipments.");
})->purpose('Update courier statuses');

// Hostinger cron: * * * * * cd /home/USER/domains/thesecretmoments.com/app/laravel && php -d disable_functions= artisan schedule:run >> /dev/null 2>&1
Schedule::command('tsm:sync-shipments')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
Schedule::call(fn () => OtpCode::where('created_at', '<', now()->subDay())->delete())->daily();
