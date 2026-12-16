<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PageCache;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $mains = Category::whereNull('parent_id')->with('children.children')->withCount('products')->orderBy('sort_order')->get();
        return view('admin.misc.categories', compact('mains'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name_en' => 'required|string|max:120', 'parent_id' => 'nullable|exists:categories,id']);
        $parent = $data['parent_id'] ? Category::find($data['parent_id']) : null;
        if ($parent && $parent->depth >= 2) return back()->with('err', 'Categories can be 3 levels deep at most.');
        $slug = Str::slug($data['name_en']);
        if (Category::where('slug', $slug)->exists()) $slug .= '-'.Str::lower(Str::random(3));
        $c = Category::create(['name_en' => $data['name_en'], 'slug' => $slug, 'parent_id' => $parent?->id, 'depth' => $parent ? $parent->depth + 1 : 0, 'sort_order' => 99]);
        $c->update(['path' => $parent ? $parent->path.'/'.$c->id : (string) $c->id]);
        PageCache::flush();
        return back()->with('ok', 'Category added.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate(['name_en' => 'required|string|max:120', 'slug' => 'required|alpha_dash|max:150|unique:categories,slug,'.$category->id,
            'sort_order' => 'nullable|integer', 'meta_title' => 'nullable|string|max:255', 'meta_description' => 'nullable|string|max:500', 'image' => 'nullable|image|max:4096']);
        $category->fill(collect($data)->except('image')->all() + ['is_active' => $request->boolean('is_active'), 'show_in_menu' => $request->boolean('show_in_menu')]);
        if ($request->hasFile('image')) {
            $name = 'uploads/categories/'.$category->slug.'-'.time().'.'.$request->file('image')->extension();
            $request->file('image')->move(public_path('uploads/categories'), basename($name));
            $category->image = $name;
        }
        $category->save();
        PageCache::flush();
        return back()->with('ok', 'Category saved.');
    }

    public function destroy(Category $category)
    {
        if ($category->children()->exists() || $category->products()->exists()) return back()->with('err', 'Move its products and sub-categories first.');
        $category->delete();
        PageCache::flush();
        return back()->with('ok', 'Category deleted.');
    }
}
