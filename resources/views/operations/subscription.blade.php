@extends('operations.layout')
@section('title',$business->name)
@section('area','Subscription')
@section('body')
<nav><a href="{{ auth()->user()->role==='admin'?'/admin/businesses':'/dashboard' }}">Back to overview</a></nav>
<h2>{{ $plan->name }} plan</h2><p>{{ ucfirst($subscription->status??'active') }} · {{ $subscription->renews_at??'No scheduled renewal' }}</p>
<div class="grid">@foreach(['customers'=>'customer_limit','programs'=>'program_limit','branches'=>'branch_limit'] as $k=>$col)<article><strong class="num">{{ $usage[$k] }}</strong><div>{{ ucfirst($k) }} / {{ $plan->$col??'unlimited' }}</div></article>@endforeach</div>
@if($operator)
<details><summary>Manage subscription</summary><form method="post" action="/admin/business/{{ $business->id }}/subscription">@csrf<label>Plan<select name="plan_id">@foreach($plans as $p)<option value="{{ $p->id }}" @selected($p->id===$plan->id)>{{ $p->name }}</option>@endforeach</select></label>
@foreach(['status'=>['active','trial','cancelled'],'interval'=>['monthly','annual']] as $field=>$values)<label>{{ ucfirst($field) }}<select name="{{ $field }}">@foreach($values as $v)<option @selected(($subscription->$field??'')===$v)>{{ $v }}</option>@endforeach</select></label>@endforeach<label>Renewal date<input name="renews_at" type="date" value="{{ $subscription->renews_at??'' }}"></label><label>Grace period in days<input name="grace_days" type="number" value="{{ $subscription->grace_days??7 }}"></label><button>Save subscription</button></form></details>
<details><summary>Record a received payment</summary><form method="post" action="/admin/business/{{ $business->id }}/payment">@csrf
@foreach(['amount_minor'=>'Amount in minor currency units','currency'=>'Currency code','reference'=>'Receipt reference','received_on'=>'Date received'] as $key=>$label)<label>{{ $label }}<input required name="{{ $key }}" type="{{ $key==='received_on'?'date':'text' }}" value="{{ $key==='currency'?'USD':'' }}"></label>@endforeach<button>Record payment</button></form></details>
<details><summary>Business access</summary><form method="post" action="/admin/business/{{ $business->id }}/business">@csrf<label>Access<select name="status">@foreach(['active','suspended'] as $s)<option @selected($business->status===$s)>{{ $s }}</option>@endforeach</select></label><button>Update access</button></form></details>
@endif<h2>Receipts</h2>@forelse($payments as $p)<p>{{ $p->received_on }} · {{ $p->reference }} · {{ $p->amount_minor }} {{ $p->currency }} minor units</p>@empty<p>No recorded payments.</p>@endforelse
<h2>Subscription history</h2>@forelse($history as $event)<p>{{ $event->created_at }} · {{ $event->action }}</p>@empty<p>No subscription changes yet.</p>@endforelse
@endsection
