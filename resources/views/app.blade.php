<!doctype html>
<html lang="{{ str_replace('_','-',app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#243e32">
<link rel="stylesheet" href="/operations/page-transitions.css">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="{{ config('tenth.favicon','/favicon.svg') }}" >
<title>{{ config('app.name') }} · Every visit counts.</title>
@viteReactRefresh
@vite('resources/js/app.tsx')
@inertiaHead
</head>
<body>@inertia</body>
</html>
