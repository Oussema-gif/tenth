@extends('operations.layout')
@section('title', ucfirst($section))
@section('area','Platform administration')
@section('body')
<nav>@foreach(['overview','businesses','users','plans','payments','audit','settings','system'] as $item)<a href="/admin/{{ $item }}" @if($section===$item) aria-current="page" @endif>{{ ucfirst($item) }}</a>@endforeach<a href="/account">Account</a></nav>
@if($section==='overview')
<div class="grid">@foreach($counts as $name=>$value)<article><strong class="num">{{ number_format($value) }}</strong><div>{{ ucfirst($name) }}</div></article>@endforeach</div>
@elseif(in_array($section,['users','businesses']))
<form><label>Search {{ $section }}<input name="q" value="{{ $lookup }}"></label><button>Search</button></form>
<div class="scroll"><table><thead><tr><th>Name</th><th>{{ $section==='users'?'Role':'Status' }}</th></tr></thead><tbody>@forelse(($section==='users'?$users:$businesses) as $row)<tr><td>@if($section==='businesses')<a href="/admin/business/{{ $row->id }}">{{ $row->name }}</a>@else{{ $row->name }} · {{ $row->email }}@endif</td><td>{{ $row->role??$row->status }}</td></tr>@empty<tr><td>No matches.</td></tr>@endforelse</tbody></table></div>
{{ ($section==='users'?$users:$businesses)->withQueryString()->links('pagination::simple-bootstrap-5') }}
@elseif($section==='plans')
@foreach($plans->concat([null]) as $p)<details><summary>{{ $p->name??'Create plan' }}</summary><form method="post" action="/admin/plans/{{ $p->id??'' }}">@csrf
@foreach(['name'=>'Plan name','monthly_price'=>'Monthly price (USD cents)','annual_price'=>'Annual price (USD cents)','trial_days'=>'Trial duration (days)','customer_limit'=>'Customer allowance','branch_limit'=>'Branch allowance','program_limit'=>'Program allowance'] as $key=>$label)<label>{{ $label }}<input name="{{ $key }}" type="{{ $key==='name'?'text':'number' }}" value="{{ $p->$key??'' }}" placeholder="{{ str_ends_with($key,'_limit')?'Unlimited':'' }}"></label>@endforeach<label><span><input type="checkbox" name="active" value="1" @checked($p->active??true)> Available for assignment</span></label><button @disabled($readOnly)>Save plan</button></form></details>@endforeach
@elseif($section==='settings')
<form method="post" enctype="multipart/form-data">@csrf<label>Platform logo<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label><label>Favicon<input type="file" name="favicon" accept="image/png"></label>
@foreach(['app_name'=>'Platform name','contact_email'=>'Support email','footer_text'=>'Footer text','support_info'=>'Support information','default_currency'=>'Default currency'] as $k=>$label)<label>{{ $label }}<input name="{{ $k }}" value="{{ $settings[$k]??(['app_name'=>'Tenth','default_currency'=>'USD'][$k]??'') }}"></label>@endforeach
<label>Default language<select name="default_locale">@foreach(['en'=>'English','fr'=>'Français','ar'=>'العربية'] as $k=>$v)<option value="{{ $k }}" @selected(($settings['default_language']??'en')===$k)>{{ $v }}</option>@endforeach</select></label>
@foreach(['subscriptions_enabled'=>'Enforce subscription plans','maintenance'=>'Enable maintenance mode'] as $k=>$label)<label><span><input type="checkbox" name="{{ $k }}" value="1" @checked(($settings[$k]??($k==='subscriptions_enabled'?'1':'0'))==='1')> {{ $label }}</span></label>@endforeach
<button @disabled($readOnly)>Save settings</button></form>
@elseif($section==='system')
<dl><dt>PHP</dt><dd>{{ PHP_VERSION }}</dd><dt>Laravel</dt><dd>{{ app()->version() }}</dd><dt>Database</dt><dd>{{ DB::connection()->getDriverName() }}</dd><dt>Queue</dt><dd>{{ config('queue.default') }}</dd><dt>Mail delivery</dt><dd>{{ config('mail.default') }}</dd></dl>
@else
<div class="scroll"><table><tr><th>Recorded</th><th>{{ $section==='audit'?'Event':'Payment' }}</th></tr>@forelse(($section==='audit'?$audits:$payments) as $row)<tr><td>{{ $row->created_at }}</td><td>{{ $row->action??($row->business.' · '.$row->amount_minor.' '.$row->currency.' minor units · '.$row->reference) }}</td></tr>@empty<tr><td>No entries yet.</td></tr>@endforelse</table></div>{{ ($section==='audit'?$audits:$payments)->links('pagination::simple-bootstrap-5') }}
@endif
@endsection
