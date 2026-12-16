<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PageCache;
use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function index() { return view('admin.misc.pages', ['pages' => Page::orderBy('title_en')->get(), 'edit' => null]); }
    public function edit(Page $page) { return view('admin.misc.pages', ['pages' => Page::orderBy('title_en')->get(), 'edit' => $page]); }

    public function update(Request $r, Page $page)
    {
        $d = $r->validate(['title_en' => 'required|string|max:200', 'content_en' => 'nullable|string', 'meta_title' => 'nullable|string|max:255', 'meta_description' => 'nullable|string|max:500']);
        $page->update($d + ['is_active' => $r->boolean('is_active')]);
        PageCache::flush();
        return back()->with('ok', 'Page saved.');
    }
}
