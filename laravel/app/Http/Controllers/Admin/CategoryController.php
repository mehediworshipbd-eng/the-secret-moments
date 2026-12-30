<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PageCache;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** WordPress-style categories: add form + tree table, edit any level, change parent, drag order, safe delete. */
class CategoryController extends Controller
{
    public const MAX_DEPTH = 2; // 0 main, 1 group, 2 sub (3 levels)

    /** All categories in tree order (parent, then its children), each with ->depth set. */
    public static function tree(?Collection $all = null): Collection
    {
        $all ??= Category::withCount('products')->orderBy('sort_order')->orderBy('id')->get();
        $by = $all->groupBy(fn ($c) => (int) $c->parent_id);
        $out = collect();
        $walk = function ($pid, $d) use (&$walk, $by, $out) {
            foreach ($by->get($pid, []) as $c) { $c->depth = $d; $out->push($c); $walk($c->id, $d + 1); }
        };
        $walk(0, 0);
        return $out;
    }

    public function index(Request $request)
    {
        $tree = self::tree();
        $q = trim((string) $request->query('q'));
        $rows = $q === '' ? $tree : $tree->filter(fn ($c) => Str::contains(Str::lower($c->name_en.' '.$c->slug.' '.$c->name_bn), Str::lower($q)))->values();
        $edit = $request->query('edit') ? Category::find($request->query('edit')) : null;
        return view('admin.misc.categories', ['rows' => $rows, 'tree' => $tree, 'q' => $q, 'edit' => $edit, 'total' => $tree->count()]);
    }

    private function rules(?Category $c = null): array
    {
        return [
            'name_en' => 'required|string|max:120', 'name_bn' => 'nullable|string|max:120',
            'slug' => 'nullable|alpha_dash|max:150|unique:categories,slug'.($c ? ','.$c->id : ''),
            'parent_id' => 'nullable|exists:categories,id', 'description_en' => 'nullable|string|max:2000',
            'meta_title' => 'nullable|string|max:255', 'meta_description' => 'nullable|string|max:500',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ];
    }

    /** Parent must exist, not be the category itself or below it, and keep the tree at most 3 levels deep. */
    private function checkParent(?Category $parent, ?Category $self): ?string
    {
        if (! $parent) return null;
        if ($self && ($parent->id === $self->id || in_array($parent->id, $self->subtreeIds()))) return 'A category cannot be placed under itself or one of its own sub-categories.';
        $height = 0;
        if ($self) {
            foreach (Category::where('path', 'like', $self->path.'/%')->pluck('path') as $p) $height = max($height, substr_count($p, '/') - substr_count($self->path, '/'));
        }
        if ($parent->depth + 1 + $height > self::MAX_DEPTH) return 'Categories can be 3 levels deep at most (Main › Group › Sub).';
        return null;
    }

    private function slugFor(string $wanted, ?int $ignore = null): string
    {
        $base = Str::slug($wanted) ?: 'category';
        $slug = $base; $i = 2;
        while (Category::where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) $slug = $base.'-'.$i++;
        return $slug;
    }

    private function saveImage(Request $r, Category $c): void
    {
        foreach (['image' => '', 'banner' => '-banner'] as $field => $suffix) {
            if (! $r->hasFile($field)) continue;
            $name = $c->slug.$suffix.'-'.time().'.'.$r->file($field)->extension();
            $r->file($field)->move(public_path('uploads/categories'), $name);
            $c->$field = 'uploads/categories/'.$name;
        }
    }

    /** Recalculate path + depth for a category and everything below it. */
    private function repath(Category $c): void
    {
        $parent = $c->parent_id ? Category::find($c->parent_id) : null;
        $c->path = $parent ? $parent->path.'/'.$c->id : (string) $c->id;
        $c->depth = $parent ? $parent->depth + 1 : 0;
        $c->saveQuietly();
        foreach (Category::where('parent_id', $c->id)->get() as $child) $this->repath($child);
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        $parent = ($d['parent_id'] ?? null) ? Category::find($d['parent_id']) : null;
        if ($err = $this->checkParent($parent, null)) return back()->withInput()->with('err', $err);
        $c = new Category(collect($d)->except(['image', 'banner', 'slug'])->all() + [
            'slug' => $this->slugFor(($d['slug'] ?? null) ?: $d['name_en']), 'is_active' => true,
            'show_in_menu' => $r->boolean('show_in_menu', true), 'show_on_home' => $r->boolean('show_on_home'),
            'sort_order' => (int) Category::where('parent_id', $parent?->id)->max('sort_order') + 1, 'depth' => 0, 'path' => '',
        ]);
        $c->save();
        $this->saveImage($r, $c);
        $this->repath($c);
        PageCache::flush();
        return redirect()->route('admin.categories.index')->with('ok', '“'.$c->name_en.'” added.');
    }

    public function update(Request $r, Category $category)
    {
        if ($r->boolean('quick')) {
            $d = $r->validate(['name_en' => 'required|string|max:120', 'slug' => 'required|alpha_dash|max:150|unique:categories,slug,'.$category->id]);
            $category->fill($d + ['is_active' => $r->boolean('is_active'), 'show_in_menu' => $r->boolean('show_in_menu'), 'show_on_home' => $r->boolean('show_on_home')])->save();
            PageCache::flush();
            return back()->with('ok', '“'.$category->name_en.'” updated.');
        }
        $d = $r->validate($this->rules($category));
        $parent = ($d['parent_id'] ?? null) ? Category::find($d['parent_id']) : null;
        if ($err = $this->checkParent($parent, $category)) return back()->withInput()->with('err', $err);
        $moved = (int) $category->parent_id !== (int) $parent?->id;
        $category->fill(collect($d)->except(['image', 'banner', 'slug'])->all() + [
            'slug' => ($d['slug'] ?? null) ? $this->slugFor($d['slug'], $category->id) : $category->slug,
            'is_active' => $r->boolean('is_active'), 'show_in_menu' => $r->boolean('show_in_menu'), 'show_on_home' => $r->boolean('show_on_home'),
        ]);
        if ($r->boolean('remove_image')) $category->image = null;
        if ($r->boolean('remove_banner')) $category->banner = null;
        $this->saveImage($r, $category);
        if ($moved) $category->sort_order = (int) Category::where('parent_id', $parent?->id)->max('sort_order') + 1;
        $category->save();
        if ($moved) $this->repath($category);
        PageCache::flush();
        return redirect()->route('admin.categories.index', ['edit' => $category->id])->with('ok', '“'.$category->name_en.'” saved.');
    }

    /** Sub-categories move up one level; products move to the parent. A main category with products needs a target. */
    public function destroy(Request $r, Category $category)
    {
        $parent = $category->parent_id ? Category::find($category->parent_id) : null;
        $target = $parent ?? ($r->input('move_to') ? Category::find($r->input('move_to')) : null);
        if ($target && in_array($target->id, $category->subtreeIds())) $target = null;
        $productIds = DB::table('category_product')->where('category_id', $category->id)->pluck('product_id')
            ->merge(Product::withTrashed()->where('category_id', $category->id)->pluck('id'))->unique();
        if ($productIds->isNotEmpty() && ! $target) {
            return back()->with('err', '“'.$category->name_en.'” is a main category with products. Choose where its products should go, then delete.');
        }
        DB::transaction(function () use ($category, $parent, $target, $productIds) {
            foreach ($productIds as $pid) {
                DB::table('category_product')->insertOrIgnore(['category_id' => $target->id, 'product_id' => $pid]);
            }
            if ($target) Product::withTrashed()->where('category_id', $category->id)->update(['category_id' => $target->id]);
            foreach (Category::where('parent_id', $category->id)->get() as $ch) { $ch->parent_id = $parent?->id; $ch->save(); $this->repath($ch); }
            Category::where('link_to_category_id', $category->id)->update(['link_to_category_id' => null]);
            $category->delete();
        });
        PageCache::flush();
        return redirect()->route('admin.categories.index')->with('ok', '“'.$category->name_en.'” deleted.'.($target ? ' Its products moved to “'.$target->name_en.'”.' : ''));
    }

    /** Drag & drop: new order of one parent's children. */
    public function reorder(Request $r)
    {
        $d = $r->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
        $rows = Category::whereIn('id', $d['ids'])->get()->keyBy('id');
        if ($rows->pluck('parent_id')->unique()->count() > 1) return response()->json(['message' => 'Only categories under the same parent can be reordered together.'], 422);
        foreach (array_values($d['ids']) as $i => $id) if (isset($rows[$id])) $rows[$id]->update(['sort_order' => $i]);
        PageCache::flush();
        return response()->json(['ok' => true]);
    }

    /** One-click switches in the table (Active / Menu / Home). */
    public function toggle(Request $r, Category $category)
    {
        $f = $r->validate(['field' => 'required|in:is_active,show_in_menu,show_on_home'])['field'];
        $category->update([$f => ! $category->$f]);
        PageCache::flush();
        return response()->json(['ok' => true, 'value' => (bool) $category->$f]);
    }
}
