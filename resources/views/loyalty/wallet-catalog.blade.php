@extends('operations.layout')
@section('title', __('Browse rewards'))
@section('area', __('Wallet'))
@section('body')
<nav><a href="/wallet">{{ __('Back to wallet') }}</a></nav>
@forelse($options as $option)
@php($card=$cards[$option->program_id])
@php($balance=$card->balance_expires_at?->isPast() ? 0 : $card->balance)
<article><p class="eyebrow">{{ $programs[$option->program_id]->name }}</p><h2>{{ $option->name }}</h2>
<p>{{ __('Point cost') }} · {{ $option->points }}<br>{{ __('Your balance') }} · {{ $balance }}</p>
@if($option->valid_days)<p>{{ __('Days to redeem after exchange') }} · {{ $option->valid_days }}</p>@endif
<form method="post" action="/wallet/catalog/{{ $option->id }}/exchange">@csrf<input type="hidden" name="idempotency_key" value="{{ Str::uuid() }}"><button @disabled($balance<$option->points)>{{ __('Exchange points') }}</button></form></article>
@empty<p>{{ __('Your joined programs have no catalog rewards available today.') }}</p>@endforelse
@endsection
