<a href="{{ $href }}" class="group relative block h-[110px] md:h-[150px] rounded-2xl overflow-hidden bg-ink mb-3 md:mb-5 shadow-soft">
<img src="{{ $img }}" alt="" width="800" height="800" loading="lazy" class="absolute right-0 top-0 h-full w-[58%] md:w-[46%] object-cover object-center transition-transform duration-700 group-hover:scale-105">
<span class="absolute inset-0" style="background:linear-gradient(90deg,#16110C 0%,#16110C 42%,rgba(22,17,12,.75) 62%,rgba(22,17,12,.15) 100%)"></span>
<span class="absolute inset-0" style="background:radial-gradient(circle at 12% 50%,rgba(201,162,74,.30),transparent 55%)"></span>
<span class="absolute inset-[5px] md:inset-[7px] rounded-[12px] border border-[#C9A24A]/60 pointer-events-none"></span>
<span class="relative h-full flex flex-col justify-center pl-6 md:pl-12 gap-1 md:gap-1.5">
<span class="flex items-center gap-2 text-[10px] md:text-[12px] tracking-[.32em] uppercase text-[#C9A24A]"><span class="w-6 md:w-10 h-px bg-[#C9A24A]"></span><span @if(!empty($live)) data-live="eyebrow" @endif>{{ $eyebrow }}</span></span>
<span class="font-display font-bold text-[26px] md:text-[44px] leading-none text-transparent bg-clip-text" style="background-image:linear-gradient(100deg,#B27E2B,#F9E380 35%,#FFF18D 50%,#C9A24A 75%,#996B28)" @if(!empty($live)) data-live="title" @endif>{{ $title }}</span>
</span></a>
