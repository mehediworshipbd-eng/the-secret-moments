<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PageCache;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Services\HomeLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Live home page editor: draft in settings, preview in an iframe, publish to home_sections. */
class HomeEditorController extends Controller
{
    public function __construct(private HomeLayout $layout) {}

    public function index()
    {
        $sections = $this->layout->draft();
        $ids = collect($sections)->pluck('product_ids')->flatten()->unique()->all();
        $cats = Category::where('is_active', 1)->orderBy('parent_id')->orderBy('sort_order')->get(['id', 'parent_id', 'name_en']);
        $byId = $cats->keyBy('id');
        $categories = $cats->map(fn ($c) => ['id' => $c->id, 'name' => ($c->parent_id && $byId->has($c->parent_id) ? $byId[$c->parent_id]->name_en.' › ' : '').$c->name_en])
            ->sortBy('name')->values();

        return view('admin.home.editor', [
            'sections' => $sections,
            'hasDraft' => $this->layout->hasDraft(),
            'categories' => $categories,
            'picked' => $this->productCards(Product::whereIn('id', $ids)->get()),
        ]);
    }

    public function preview()
    {
        return response()->view('store.home', ['blocks' => $this->layout->resolve($this->layout->draft(), true), 'preview' => true])
            ->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'no-store');
    }

    public function draft(Request $r)
    {
        $r->validate(['sections' => 'present|array|max:40']);
        $sections = $this->layout->saveDraft($r->input('sections', []));
        return response()->json(['ok' => true, 'sections' => $sections, 'hasDraft' => true]);
    }

    public function publish()
    {
        $this->layout->publish();
        PageCache::flush();
        ActivityLog::create(['admin_id' => auth('admin')->id(), 'action' => 'home.publish', 'subject_type' => 'home_sections', 'subject_id' => 0, 'description' => 'Published home page layout', 'ip' => request()->ip()]);
        return response()->json(['ok' => true, 'hasDraft' => false]);
    }

    public function discard()
    {
        $this->layout->discardDraft();
        return response()->json(['ok' => true, 'sections' => $this->layout->published(), 'hasDraft' => false]);
    }

    public function upload(Request $r)
    {
        $r->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp|max:6144']);
        $name = Str::lower(Str::random(14)).'.'.$r->file('image')->extension();
        $r->file('image')->move(public_path('uploads/home'), $name);
        return response()->json(['path' => 'uploads/home/'.$name, 'url' => asset('uploads/home/'.$name)]);
    }

    public function products(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $rows = Product::active()->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('name_en', 'like', '%'.$q.'%')->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', '%'.$q.'%'))))
            ->latest('id')->limit(20)->get();
        return response()->json($this->productCards($rows));
    }

    private function productCards($rows)
    {
        return $rows->map(fn (Product $p) => ['id' => $p->id, 'name' => $p->name_en, 'img' => $p->img('sm')])->values();
    }
}
