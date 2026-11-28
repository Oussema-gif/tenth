@extends('operations.layout')
@section('title', __('Reward catalog'))
@section('area', $business->name)
@section('body')
<nav><a href="/dashboard">{{ __('Dashboard') }}</a> · <a href="/programs">{{ __('Programs') }}</a></nav>
@if($programs->isEmpty())
<p>{{ __('Create a points program to offer customers a choice of rewards.') }}</p><a href="/programs/new">{{ __('Create program') }}</a>
@else
<section><h2>{{ __('Points programs') }}</h2>
@foreach($programs as $program)
<article><h3>{{ $program->name }}</h3>
@if($program->catalog_points)<p>{{ __('Customers save their points and choose a reward.') }}</p>
@else<p>{{ __('Customers currently unlock the configured reward automatically. Switching to customer choice preserves earned rewards and remaining points. Future points accumulate until the customer exchanges them. This setting is permanent.') }}</p>
<form method="post" action="/catalog/programs/{{ $program->id }}/enable">@csrf<button>{{ __('Enable customer choice') }}</button></form>@endif
</article>@endforeach</section>
<section><h2>{{ __('New catalog reward') }}</h2>@include('loyalty.option',['option'=>null])</section>
@foreach($options as $option)<details><summary>{{ $option->name }} · {{ $option->points }} {{ __('points') }}</summary>@include('loyalty.option')</details>@endforeach
@endif
@endsection
