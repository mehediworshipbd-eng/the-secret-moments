<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? 'Dashboard' }} · {{ setting('site_name') }}</title>
<link rel="icon" href="{{ asset('assets/img/logo.svg') }}" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap">
<link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ filemtime(public_path('assets/css/admin.css')) }}">
<script defer src="{{ asset('assets/js/admin.js') }}?v={{ filemtime(public_path('assets/js/admin.js')) }}"></script>
</head>
<body>
@php($me = auth('admin')->user())
@php($nav = [
  ['admin.dashboard', 'Dashboard', 'dashboard.view', 'M4 13h6V4H4zM14 20h6v-9h-6zM4 20h6v-4H4zM14 8h6V4h-6z'],
  ['admin.orders.index', 'Orders', 'orders.view', 'M5 8h14l-1 12H6L5 8zM9 8V6a3 3 0 0 1 6 0v2'],
  ['admin.orders.incomplete', 'Incomplete orders', 'orders.view', 'M12 8v5l3 2M12 21a9 9 0 1 1 0-18 9 9 0 0 1 0 18z'],
  ['admin.products.index', 'Products', 'products.view', 'M3 7l9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10'],
  ['admin.categories.index', 'Categories', 'categories.edit', 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
  ['admin.stock.index', 'Stock', 'stock.view', 'M3 21V9l9-6 9 6v12M8 21v-7h8v7'],
  ['admin.customers.index', 'Customers', 'customers.view', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21c1-4 4-6 7-6s6 2 7 6M17 11a3 3 0 1 0 0-6M22 20c-.6-2.6-2.3-4.3-4.5-5'],
  ['admin.reports.profit', 'Profit & loss', 'reports.profit', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
  ['admin.reports.sales', 'Sales report', 'reports.sales', 'M3 17l6-6 4 4 8-8M15 7h6v6'],
  ['admin.coupons.index', 'Coupons', 'promotions.edit', 'M4 7h16v4a2 2 0 0 0 0 4v4H4v-4a2 2 0 0 0 0-4zM10 7v12'],
  ['admin.flash-sales.index', 'Flash sales', 'promotions.edit', 'M13 2L4 14h7l-1 8 9-12h-7z'],
  ['admin.banners.index', 'Banners', 'content.edit', 'M3 5h18v14H3zM3 15l5-5 5 5 3-3 5 5'],
  ['admin.pages.index', 'Pages & policies', 'content.edit', 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7'],
  ['admin.settings.edit', 'Settings', 'settings.edit', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19 12a7 7 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 0 0-2-1.2L14 3h-4l-.5 2.6a7 7 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6a7 7 0 0 0 0 2.4l-2 1.6 2 3.4 2.4-1a7 7 0 0 0 2 1.2L10 21h4l.5-2.6a7 7 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z'],
  ['admin.staff.index', 'Staff & roles', 'staff.manage', 'M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z'],
])
<div class="min-h-screen md:grid md:grid-cols-[232px_1fr]">
<div class="md:bg-ink">
<aside class="bg-ink text-[#D9C08A] md:sticky md:top-0 md:h-screen overflow-y-auto hidden md:block" data-sidebar>
<div class="px-4 py-4 flex items-center justify-between"><a href="{{ route('admin.dashboard') }}"><img src="{{ asset('assets/img/logo.svg') }}" alt="{{ setting('site_name') }}" class="h-12 w-auto"></a><button class="md:hidden text-goldl text-2xl" data-sidebar-close aria-label="Close">×</button></div>
<div class="gold-line h-[2px]" style="background:linear-gradient(90deg,#996B28,#F9E380,#FFF18D,#B27E2B)"></div>
<nav class="p-3 grid gap-0.5 text-[14px]">
@foreach($nav as [$r, $label, $perm, $icon])
@if($me->hasPermission($perm))
<a href="{{ route($r) }}" class="nav-a {{ request()->routeIs(str_replace(['.index', '.edit'], '', $r).'*') && !($r === 'admin.orders.index' && request()->routeIs('admin.orders.incomplete')) ? 'on' : '' }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}"/></svg>{{ $label }}
@if($r === 'admin.orders.index' && ($pendingCount = \App\Models\Order::where('status', 'pending')->count()))<span class="ml-auto badge bg-gold text-ink">{{ $pendingCount }}</span>@endif</a>
@endif
@endforeach
</nav>
<div class="px-4 py-4 text-[12px] text-[#8F7E64]"><a href="{{ route('home') }}" target="_blank" class="text-goldl">View website ↗</a></div>
</aside>
</div>
<div class="min-w-0">
<header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-line px-4 md:px-6 h-14 flex items-center gap-3">
<button class="md:hidden btn px-2" data-sidebar-open aria-label="Menu">☰</button>
<h1 class="text-[17px] font-semibold truncate">{{ $title ?? 'Dashboard' }}</h1>
<form action="{{ route('admin.orders.index') }}" class="ml-auto hidden sm:block"><input name="q" placeholder="Search order no. / phone" class="inp w-64 min-h-[34px]"></form>
<div class="text-right leading-tight"><div class="text-[13px] font-medium">{{ $me->name }}</div><div class="text-[11px] text-mute">{{ $me->role?->label }}</div></div>
<form method="post" action="{{ route('admin.logout') }}">@csrf<button class="btn px-3" title="Log out">Log out</button></form>
</header>
<main class="p-4 md:p-6 max-w-[1400px]">
@if(session('ok'))<div class="mb-4 px-4 py-3 rounded-lg bg-[#EAF5EC] text-[#1E5B2B] border border-[#CBE6D0]">{{ session('ok') }}</div>@endif
@if(session('err'))<div class="mb-4 px-4 py-3 rounded-lg bg-[#FCEDED] text-[#8A1F1F] border border-[#F1C9C9]">{{ session('err') }}</div>@endif
@if($errors->any())<div class="mb-4 px-4 py-3 rounded-lg bg-[#FCEDED] text-[#8A1F1F] border border-[#F1C9C9]">{{ $errors->first() }}</div>@endif
@yield('content')
</main>
</div>
</div>
</body>
</html>
