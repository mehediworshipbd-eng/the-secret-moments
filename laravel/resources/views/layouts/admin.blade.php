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
@php($ico = [
  'dashboard' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
  'orders' => 'M5 8h14l-1 12H6L5 8zM9 8V6a3 3 0 0 1 6 0v2',
  'incomplete' => 'M12 8v5l3 2M12 21a9 9 0 1 1 0-18 9 9 0 0 1 0 18z',
  'customers' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21c1-4 4-6 7-6s6 2 7 6M17 11a3 3 0 1 0 0-6M22 20c-.6-2.6-2.3-4.3-4.5-5',
  'products' => 'M3 7l9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10',
  'categories' => 'M4 6h16M4 12h16M4 18h10',
  'stock' => 'M3 21V9l9-6 9 6v12M8 21v-7h8v7',
  'profit' => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
  'sales' => 'M3 17l6-6 4 4 8-8M15 7h6v6',
  'coupons' => 'M4 7h16v4a2 2 0 0 0 0 4v4H4v-4a2 2 0 0 0 0-4zM10 7v12',
  'flash' => 'M13 2L4 14h7l-1 8 9-12h-7z',
  'layout' => 'M3 4h18v6H3zM3 14h8v6H3zM15 14h6v6h-6z',
  'banners' => 'M3 5h18v14H3zM3 15l5-5 5 5 3-3 5 5',
  'pages' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7',
  'settings' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19 12a7 7 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 0 0-2-1.2L14 3h-4l-.5 2.6a7 7 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6a7 7 0 0 0 0 2.4l-2 1.6 2 3.4 2.4-1a7 7 0 0 0 2 1.2L10 21h4l.5-2.6a7 7 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z',
  'staff' => 'M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z',
  'site' => 'M14 4h6v6M20 4l-9 9M18 14v6H4V6h6',
  'logout' => 'M15 4h4v16h-4M10 8l-4 4 4 4M6 12h11',
])
{{-- Sidebar sections: [title, [[route, label, permission, icon, active-pattern, badge-key]]] --}}
@php($sections = [
  ['Main menu', [
    ['admin.dashboard', 'Dashboard', 'dashboard.view', 'dashboard', 'admin.dashboard', null],
    ['admin.orders.index', 'Orders', 'orders.view', 'orders', 'admin.orders.*|admin.shipments.*', 'pending'],
    ['admin.orders.incomplete', 'Incomplete orders', 'orders.view', 'incomplete', 'admin.orders.incomplete', 'incomplete'],
    ['admin.customers.index', 'Customers', 'customers.view', 'customers', 'admin.customers.*', null],
  ]],
  ['Catalog', [
    ['admin.products.index', 'Products', 'products.view', 'products', 'admin.products.*', null],
    ['admin.categories.index', 'Categories', 'categories.edit', 'categories', 'admin.categories.*', null],
    ['admin.stock.index', 'Stock', 'stock.view', 'stock', 'admin.stock.*', 'low'],
  ]],
  ['Reports', [
    ['admin.reports.profit', 'Profit & loss', 'reports.profit', 'profit', 'admin.reports.profit', null],
    ['admin.reports.sales', 'Sales report', 'reports.sales', 'sales', 'admin.reports.sales', null],
  ]],
  ['Website', [
    ['admin.home.editor', 'Home page editor', 'content.edit', 'layout', 'admin.home.*', null],
    ['admin.banners.index', 'Banners', 'content.edit', 'banners', 'admin.banners.*', null],
    ['admin.pages.index', 'Pages & policies', 'content.edit', 'pages', 'admin.pages.*', null],
  ]],
  ['Marketing', [
    ['admin.coupons.index', 'Coupons', 'promotions.edit', 'coupons', 'admin.coupons.*', null],
    ['admin.flash-sales.index', 'Flash sales', 'promotions.edit', 'flash', 'admin.flash-sales.*', null],
  ]],
  ['General', [
    ['admin.settings.edit', 'Settings', 'settings.edit', 'settings', 'admin.settings.*', null],
    ['admin.staff.index', 'Staff & roles', 'staff.manage', 'staff', 'admin.staff.*', null],
  ]],
])
@php($badges = [
  'pending' => $me->hasPermission('orders.view') ? \App\Models\Order::where('status', 'pending')->count() : 0,
  'incomplete' => $me->hasPermission('orders.view') ? \App\Models\IncompleteOrder::where('status', 'open')->count() : 0,
  'low' => $me->hasPermission('stock.view') ? \App\Models\ProductVariant::where('is_active', 1)->whereColumn('stock_qty', '<=', 'low_stock_threshold')->whereHas('product', fn ($q) => $q->whereNull('deleted_at'))->count() : 0,
])
<script>try{if(localStorage.getItem('tsm-sb')==='mini')document.documentElement.classList.add('sb-mini')}catch(e){}</script>
<div class="sb-shell min-h-screen">
<div class="sb-overlay" data-sidebar-close></div>
<aside class="sb" data-sidebar aria-label="Dashboard menu">
<div class="sb-head">
<a href="{{ route('admin.dashboard') }}" class="sb-logo"><img src="{{ asset('assets/img/logo-light.svg') }}" alt="{{ setting('site_name') }}" width="94" height="54"></a>
<button type="button" class="sb-toggle hidden md:inline-flex" data-sidebar-mini aria-label="Collapse menu" title="Collapse menu"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 17l-5-5 5-5M18 17l-5-5 5-5"/></svg></button>
<button type="button" class="sb-toggle md:hidden" data-sidebar-close aria-label="Close menu"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
</div>
<nav class="sb-nav">
@foreach($sections as [$heading, $items])
@php($items = array_filter($items, fn ($i) => $me->hasPermission($i[2])))
@continue(!$items)
<div class="sb-sec">
<div class="sb-title">{{ $heading }}</div>
@foreach($items as [$r, $label, $perm, $icon, $pattern, $badge])
@php($on = request()->routeIs(...explode('|', $pattern)) && !($r === 'admin.orders.index' && request()->routeIs('admin.orders.incomplete')))
<a href="{{ route($r) }}" class="sb-a {{ $on ? 'on' : '' }}" title="{{ $label }}" @if($on) aria-current="page" @endif>
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ico[$icon] }}"/></svg>
<span class="sb-label">{{ $label }}</span>
@if($badge && ($n = $badges[$badge] ?? 0))<span class="sb-count {{ $badge === 'low' ? 'warn' : '' }}">{{ $n > 99 ? '99+' : $n }}</span>@endif
</a>
@endforeach
@if($heading === 'General')
<a href="{{ route('home') }}" target="_blank" rel="noopener" class="sb-a" title="View website"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ico['site'] }}"/></svg><span class="sb-label">View website</span></a>
<form method="post" action="{{ route('admin.logout') }}">@csrf<button class="sb-a w-full" title="Log out"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ico['logout'] }}"/></svg><span class="sb-label">Log out</span></button></form>
@endif
</div>
@endforeach
</nav>
<div class="sb-user">
<span class="sb-avatar">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span>
<span class="sb-label leading-tight min-w-0"><span class="block text-[13px] font-medium text-txt truncate">{{ $me->name }}</span><span class="block text-[11px] text-mute truncate">{{ $me->role?->label }}</span></span>
</div>
</aside>
<div class="min-w-0">
<header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-line px-4 md:px-6 h-14 flex items-center gap-3">
<button class="md:hidden btn px-2" data-sidebar-open aria-label="Open menu"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
<h1 class="text-[17px] font-semibold truncate">{{ $title ?? 'Dashboard' }}</h1>
<form action="{{ route('admin.orders.index') }}" class="ml-auto hidden sm:block"><input name="q" placeholder="Search order no. / phone" class="inp w-64 min-h-[34px]"></form>
</header>
<main class="p-4 md:p-6 {{ empty($wide) ? 'max-w-[1400px]' : '' }}">
@if(session('ok'))<div class="mb-4 px-4 py-3 rounded-lg bg-[#EAF5EC] text-[#1E5B2B] border border-[#CBE6D0]">{{ session('ok') }}</div>@endif
@if(session('err'))<div class="mb-4 px-4 py-3 rounded-lg bg-[#FCEDED] text-[#8A1F1F] border border-[#F1C9C9]">{{ session('err') }}</div>@endif
@if($errors->any())<div class="mb-4 px-4 py-3 rounded-lg bg-[#FCEDED] text-[#8A1F1F] border border-[#F1C9C9]">{{ $errors->first() }}</div>@endif
@yield('content')
</main>
</div>
</div>
@stack('scripts')
</body>
</html>
