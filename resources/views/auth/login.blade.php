<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title>{{ __('Sign in · Standard') }}</title><script src="{{ asset('js/theme.js') }}?v={{ filemtime(public_path('js/theme.js')) }}"></script><link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
<link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
<link rel="icon" type="image/png" href="{{ asset('images/pwa-192.png') }}">
<x-pwa-head />
</head>
<body class="login-body">
<main class="login-shell" data-login-side="shared">
<div class="brand">
<img class="brand-logo" src="{{ asset('images/pwa-192.png') }}" alt="" width="48" height="48">
<span class="brand-copy">Standard<small>{{ __('YANGON ↔ SINGAPORE') }}</small></span>
</div>
<h1>{{ __('Sign in to your workspace') }}</h1>
@if($errors->any())
<div class="notice error" role="alert">
{{ $errors->first() }}
</div>
@endif
<form class="login-form" method="post" action="{{ route('login.store') }}">
@csrf
<label>
{{ __('Email address') }}<input name="email" type="email" value="{{ old('email') }}" autocomplete="username" autofocus required>
</label>
<label>
{{ __('Password') }}<input name="password" type="password" autocomplete="current-password" required>
</label>
<button class="button">{{ __('Sign in') }}</button>
</form>
<div class="login-help subtle">
<p>{{ __('Need access? Contact your branch administrator.') }}</p>
<p>{{ __('Admin can choose YGN or SG on Home after signing in.') }}</p>
</div>
<div class="login-preferences">
<x-language-switch />
<x-theme-switch />
</div>
<div class="pwa-actions"><button type="button" class="button secondary small" data-pwa-install hidden>{{ __('Install app') }}</button></div>
</main>
<x-pwa-controls />
</body>
</html>
