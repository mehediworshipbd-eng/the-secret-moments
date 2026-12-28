{{-- the promise, drawn: a plain parcel with nothing on it but a neutral label --}}
<section class="bg-ink text-white mt-14 md:mt-24">
<div class="shell py-12 md:py-20 grid md:grid-cols-2 items-center gap-8 md:gap-16">
<svg aria-hidden="true" viewBox="0 0 420 270" class="w-full max-w-[250px] md:max-w-[420px] md:mx-auto">
<path d="M40 92 98 40h224l58 52z" fill="#D9B98A"/><path d="M188 40h44l12 52h-68z" fill="#C6A15B"/>
<path d="M40 92h340v160H40z" fill="#C49E6A"/><path d="M176 92h68v46l-8.500-6-8.500 6-8.500-6-8.500 6-8.500-6-8.500 6-8.500-6-8.500 6z" fill="#B0884F"/>
<path d="M40 92h340" stroke="#9A743F"/>
<path d="M232 164h124v66H232z" fill="#fff"/><text x="244" y="184" font-size="11" fill="#191512">Personal care item</text>
<path d="M244 196h72M244 206h50" stroke="#CFC8BD" stroke-width="3"/><path d="M326 194v24M330 194v24M335 194v24M338 194v24M343 194v24" stroke="#191512" stroke-width="2"/>
</svg>
<div><h2 class="font-display text-[34px] md:text-[56px] leading-[1.05] text-goldl">{{ $s['title'] }}</h2>@if($s['text'])<p class="mt-4 text-[17px] md:text-[20px] leading-relaxed text-white/75 max-w-[42ch]">{{ $s['text'] }}</p>@endif</div>
</div>
</section>
