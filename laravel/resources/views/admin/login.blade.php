<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Dashboard login · {{ setting('site_name') }}</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&display=swap">
<link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}"></head>
<body class="min-h-screen grid place-items-center bg-ink p-4">
<form method="post" class="w-full max-w-sm bg-cream rounded-2xl p-7 grid gap-3 shadow-2xl">
@csrf
<img src="{{ asset('assets/img/logo-light.svg') }}" alt="{{ setting('site_name') }}" class="h-20 w-auto mx-auto">
<h1 class="text-center text-lg font-semibold">Dashboard login</h1>
@if($errors->any())<div class="px-3 py-2 rounded-lg bg-[#FCEDED] text-[#8A1F1F] text-[13px]">{{ $errors->first() }}</div>@endif
<div><label class="lbl" for="em">Email</label><input id="em" name="email" type="email" required autofocus value="{{ old('email') }}" class="inp"></div>
<div><label class="lbl" for="pw">Password</label><input id="pw" name="password" type="password" required class="inp"></div>
<label class="flex items-center gap-2 text-[13px]"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
<button class="btn-primary min-h-[44px]">Log in</button>
</form>
</body></html>
