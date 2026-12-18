{{-- one home section; in the dashboard editor ($preview) it is wrapped so it can be clicked, and empty sections show a note --}}
@if(!empty($preview))
<div data-hs="{{ $s['key'] }}" @unless($s['active']) data-off @endunless>
@if($show)
@include('store.sections.'.$s['type'])
@else
<div style="max-width:1160px;margin:12px auto;padding:22px;border:2px dashed #D9C08A;border-radius:16px;background:#FBF6EC;color:#6B5640;text-align:center;font-size:14px">
<b style="display:block;color:#2A1A0E;font-size:15px;margin-bottom:2px">{{ ['hero' => 'Banner slider', 'flash' => 'Flash sale', 'products' => $s['title'] ?: 'Product section', 'info' => 'Info box'][$s['type']] }}</b>
{{ ['hero' => 'No active banners. Add slides from the Banners page.', 'flash' => 'No flash sale is running now. This section shows by itself while one runs.', 'products' => 'No products match this section yet. Choose another product source.', 'info' => 'Write a title or text for this box.'][$s['type']] }}
</div>
@endif
</div>
@elseif($show)
@include('store.sections.'.$s['type'])
@endif
