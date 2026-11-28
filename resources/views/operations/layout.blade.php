<!doctype html><html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale()==='ar'?'rtl':'ltr' }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>@yield('title') · {{ config('app.name') }}</title><link rel="stylesheet" href="/operations/desk.css"></head><body><main><p class="eyebrow"><a href="/">{{ config('app.name') }}</a> ／ @yield('area','Account')</p><h1>@yield('title')</h1>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('body')</main></body></html>
