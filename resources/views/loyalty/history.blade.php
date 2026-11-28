@extends('operations.layout')
@section('title', $card->program_name)
@section('area', $card->business_name)
@section('body')
<nav><a href="{{ auth()->user()->role==='customer' ? '/wallet' : '/customers' }}">{{ __('Back') }}</a></nav>
<h2>{{ $card->name }}</h2><p>{{ $card->email }}</p>
<p>{{ __('Balance') }} · {{ $card->balance }} {{ __($card->type) }}</p>
<p>{{ __('Enrolled') }} · {{ $card->created_at }} UTC</p>
<section><h2>{{ __('Rewards') }}</h2>
@forelse($rewards as $reward)<p>{{ $reward->name }} · {{ __($reward->redeemed_at?'Redeemed':($reward->voided_at?'Reversed':($reward->expires_at?->isPast()?'Expired':'Available'))) }}</p>@empty<p>{{ __('No rewards yet.') }}</p>@endforelse</section>
<section><h2>{{ __('Activity history') }}</h2>
@forelse($rows as $row)<p>{{ $row->created_at }} UTC · {{ __(str_replace('_',' ',$row->type)) }} · {{ $row->amount }} @if($row->reason) · {{ $row->reason }} @endif</p>
@empty<p>{{ __('No transactions yet.') }}</p>@endforelse
<nav>@if($rows->previousPageUrl())<a href="{{ $rows->previousPageUrl() }}">{{ __('Previous') }}</a>@endif @if($rows->nextPageUrl())<a href="{{ $rows->nextPageUrl() }}">{{ __('Next') }}</a>@endif</nav></section>
@endsection
