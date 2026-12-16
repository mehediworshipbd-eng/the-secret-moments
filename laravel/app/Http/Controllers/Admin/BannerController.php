<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PageCache;
use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BannerController extends Controller
{
    public function index() { return view('admin.misc.banners', ['banners' => Banner::orderBy('position')->orderBy('sort_order')->get(), 'edit' => null]); }
    public function create() { return view('admin.misc.banners', ['banners' => Banner::orderBy('sort_order')->get(), 'edit' => new Banner(['position' => 'hero', 'is_active' => true])]); }
    public function edit(Banner $banner) { return view('admin.misc.banners', ['banners' => Banner::orderBy('sort_order')->get(), 'edit' => $banner]); }

    private function save(Request $r, Banner $b)
    {
        $d = $r->validate(['title' => 'nullable|string|max:150', 'link_url' => 'nullable|string|max:255', 'sort_order' => 'nullable|integer',
            'image_desktop' => ($b->exists ? 'nullable' : 'required').'|image|max:6144', 'image_mobile' => 'nullable|image|max:4096']);
        foreach (['image_desktop', 'image_mobile'] as $f) {
            if ($r->hasFile($f)) {
                $name = Str::lower(Str::random(12)).'.'.$r->file($f)->extension();
                $r->file($f)->move(public_path('uploads/banners'), $name);
                $b->$f = 'uploads/banners/'.$name;
            }
        }
        $b->fill(['title' => $d['title'] ?? null, 'link_url' => $d['link_url'] ?? null, 'sort_order' => $d['sort_order'] ?? 0, 'position' => 'hero', 'is_active' => $r->boolean('is_active')])->save();
        PageCache::flush();
        return redirect()->route('admin.banners.index')->with('ok', 'Banner saved.');
    }

    public function store(Request $r) { return $this->save($r, new Banner()); }
    public function update(Request $r, Banner $banner) { return $this->save($r, $banner); }
    public function destroy(Banner $banner) { $banner->delete(); PageCache::flush(); return back()->with('ok', 'Banner deleted.'); }
}
