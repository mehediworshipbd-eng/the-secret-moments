<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Services\HomeLayout;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    private function cardQuery()
    {
        return Product::active()->with(['variants' => fn ($q) => $q->where('is_active', 1)]);
    }

    public function home(HomeLayout $layout)
    {
        return view('store.home', ['blocks' => $layout->resolve($layout->published()), 'preview' => false]);
    }

    public function category(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->where('is_active', 1)->firstOrFail();
        $ids = $category->subtreeIds();
        $sort = $request->query('sort', 'new');
        $products = $this->cardQuery()->with('categories:id')
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $ids))
            ->when($sort === 'price_asc', fn ($q) => $q->orderBy('min_price'))
            ->when($sort === 'price_desc', fn ($q) => $q->orderByDesc('min_price'))
            ->when($sort === 'popular', fn ($q) => $q->orderByDesc('sold_count'))
            ->latest('id')->paginate(24);

        // capsules = direct children (groups or subs); each card gets the ids of the capsule(s) it falls under
        $capsules = $category->children()->where('is_active', 1)->get();
        $capMap = [];
        foreach ($capsules as $cap) foreach ($cap->subtreeIds() as $id) $capMap[$id][] = $cap->id;
        foreach ($products as $p) {
            $p->filter_ids = implode(' ', array_unique(array_merge(...array_map(fn ($c) => $capMap[$c->id] ?? [], $p->categories->all() ?: [new Category]))));
        }
        $capsules = $capsules->filter(fn ($c) => $products->contains(fn ($p) => in_array((string) $c->id, explode(' ', $p->filter_ids), true)))->values();

        $crumbs = collect();
        $p = $category->parent;
        while ($p) { $crumbs->prepend($p); $p = $p->parent; }
        $groups = $category->children()->with('children')->get();

        return view('store.category', compact('category', 'products', 'capsules', 'crumbs', 'groups'));
    }

    public function product(string $slug)
    {
        $product = Product::active()->where('slug', $slug)->with(['variants', 'images', 'category', 'brand'])->firstOrFail();
        $root = $product->category->root();
        $pairs = $product->related()->active()->with('variants')->limit(3)->get()->filter(fn ($p) => $p->total_stock > 0 && $p->defaultVariant());
        $together = $product->total_stock > 0 ? collect([$product])->merge($pairs->take(2)) : collect();
        $related = $pairs->merge(
            $this->cardQuery()->where('id', '!=', $product->id)->whereNotIn('id', $pairs->pluck('id'))
                ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $root->subtreeIds()))->inRandomOrder()->limit(4)->get()
        )->take(4);
        Product::whereKey($product->id)->increment('view_count');

        return view('store.product', compact('product', 'root', 'together', 'related'));
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = $this->cardQuery();
        if ($request->boolean('flash') && ($flash = FlashSale::running()->with('items')->first())) {
            $query->whereIn('id', $flash->items->pluck('product_id'));
        }
        if ($q !== '') {
            $words = array_filter(preg_split('/\s+/', mb_substr($q, 0, 60)));
            foreach ($words as $w) {
                $query->where(fn ($x) => $x->where('name_en', 'like', "%{$w}%")->orWhere('short_description_en', 'like', "%{$w}%")
                    ->orWhereHas('categories', fn ($c) => $c->where('name_en', 'like', "%{$w}%")));
            }
        }
        $products = $query->orderByDesc('sold_count')->paginate(24);
        return view('store.search', compact('q', 'products'));
    }

    public function page(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_active', 1)->firstOrFail();
        return view('store.page', compact('page'));
    }

    public function track(Request $request)
    {
        $order = null;
        if ($request->filled('order') && ($phone = bd_phone($request->query('phone')))) {
            $order = Order::where('order_number', strtoupper(trim($request->query('order'))))->where('phone', $phone)
                ->with(['histories', 'activeShipment.courier'])->first();
        }
        return response()->view('store.track', compact('order'))->header('X-Robots-Tag', 'noindex');
    }

    public function sitemap()
    {
        $urls = [route('home')];
        foreach (Category::where('is_active', 1)->pluck('slug') as $s) $urls[] = route('category', $s);
        foreach (Product::active()->pluck('slug') as $s) $urls[] = route('product', $s);
        foreach (Page::where('is_active', 1)->pluck('slug') as $s) $urls[] = route('page', $s);
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) $xml .= '<url><loc>'.e($u).'</loc></url>'."\n";
        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    public function robots()
    {
        return response("User-agent: *\nDisallow: /cart\nDisallow: /checkout\nDisallow: /account\nDisallow: /api/\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
