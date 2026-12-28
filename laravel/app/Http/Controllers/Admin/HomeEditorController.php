<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PageCache;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Services\HomeBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Dashboard > Home page: live, click-to-edit editor for the home page sections. */
class HomeEditorController extends Controller
{
    public function __construct(private HomeBuilder $home) {}

    public function edit()
    {
        $draft = $this->home->draft();
        return view('admin.home-editor', [
            'sections' => $draft ?? $this->home->published(),
            'hasDraft' => $draft !== null,
            'categories' => Category::where('is_active', 1)->orderBy('path')->get(['id', 'name_en', 'parent_id', 'path']),
            'sources' => HomeBuilder::SOURCES,
            'banners' => Banner::where('position', 'hero')->orderBy('sort_order')->get(['id', 'title', 'image_desktop', 'is_active']),
            'picked' => $this->productInfo(collect($draft ?? $this->home->published())->pluck('product_ids')->flatten()->unique()->all()),
        ]);
    }

    /** The home page as the draft looks, shown inside the editor's frame. */
    public function preview()
    {
        $sections = $this->home->draft() ?? $this->home->published();
        return response()->view('store.home', ['blocks' => $this->home->blocks($sections, true), 'editorPreview' => true])
            ->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'no-store');
    }

    /** HTML of one section, for the live preview. */
    public function render(Request $r)
    {
        $s = $this->home->normalize((array) $r->input('section'));
        $block = $this->home->blocks([$s], true)[0];
        return response(view('store.sections._one', $block)->render())->header('Cache-Control', 'no-store');
    }

    public function saveDraft(Request $r)
    {
        $this->home->saveDraft((array) $r->input('sections', []));
        return response()->json(['ok' => true]);
    }

    public function publish(Request $r)
    {
        $this->home->publish((array) $r->input('sections', []));
        PageCache::flush();
        return response()->json(['ok' => true]);
    }

    public function discard()
    {
        $this->home->discardDraft();
        return redirect()->route('admin.home.edit')->with('ok', 'Unpublished changes were discarded.');
    }

    /** Image upload: resized to at most 1000px wide (2000px for wide banners) and saved as WebP so pages stay light. */
    public function upload(Request $r)
    {
        $r->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp|max:8192']);
        $file = $r->file('image');
        $dir = public_path('uploads/home');
        if (! is_dir($dir)) mkdir($dir, 0755, true);
        $name = Str::lower(Str::random(14));

        $src = function_exists('imagewebp') ? @imagecreatefromstring(file_get_contents($file->getRealPath())) : false;
        if ($src) {
            $w = imagesx($src); $h = imagesy($src);
            $max = $w >= $h * 2 ? 2000 : 1000;
            if ($w > $max) {
                $nh = (int) round($h * $max / $w);
                $dst = imagecreatetruecolor($max, $nh);
                imagealphablending($dst, false); imagesavealpha($dst, true);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $max, $nh, $w, $h);
                imagedestroy($src); $src = $dst;
            }
            imagewebp($src, "$dir/$name.webp", 80);
            imagedestroy($src);
            $path = "uploads/home/$name.webp";
        } else {
            $file->move($dir, $name.'.'.$file->extension());
            $path = "uploads/home/$name.".$file->extension();
        }
        return response()->json(['path' => $path, 'url' => asset($path)]);
    }

    /** Product search for "pick products by hand". */
    public function products(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $ids = Product::active()->when($q !== '', fn ($w) => $w->where('name_en', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->latest('id')->limit(20)->pluck('id')->all();
        return response()->json(array_values($this->productInfo($ids)));
    }

    private function productInfo(array $ids): array
    {
        return Product::whereIn('id', $ids ?: [0])->get()->mapWithKeys(fn (Product $p) => [$p->id => ['id' => $p->id, 'name' => $p->name_en, 'img' => $p->img('sm')]])->all();
    }
}
