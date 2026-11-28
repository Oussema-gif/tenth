@extends('operations.layout')
@section('title',['locations'=>'Branch locations','team'=>'Your team','settings'=>'Business profile'][$page])
@section('area',$business->name)
@section('body')
<nav><a href="/dashboard">Overview</a><a href="/locations">Locations</a><a href="/team">Team</a><a href="/settings">Profile</a><a href="/subscription">Subscription</a></nav>
@if($page==='settings')<form method="post">@csrf<label>Business name<input name="name" required value="{{ $business->name }}"></label><label>Business category<input name="category" value="{{ $business->category }}"></label><label>Brand accent<input type="color" name="accent" value="{{ $business->settings['accent']??'#18382d' }}"></label><button>Save profile</button></form>
@elseif($page==='locations')<p><a href="/branches">Open branch directory</a></p>@foreach($branches as $branch)<details><summary>{{ $branch->name }}</summary><form method="post" action="/locations/{{ $branch->id }}">@csrf
@foreach(['name'=>'Branch name','address'=>'Address','contact'=>'Contact information','opening_hours'=>'Opening hours'] as $k=>$v)<label>{{ $v }}<input name="{{ $k }}" value="{{ $branch->$k }}"></label>@endforeach<label><span><input type="checkbox" name="active" value="1" @checked($branch->active)> Active location</span></label><button>Save location</button></form></details>@endforeach
@else
<h2>Staff invitations</h2><form action="/team/invite" method="post">@csrf<label>Email<input type="email" name="email" required></label>@include('operations.assignment',['member'=>null])<button>Invite employee</button></form>
@foreach($invites as $invite)<p>{{ $invite->email }} · Expires {{ $invite->expires_at }}</p>@endforeach
<h2>Employees</h2>@forelse($staff as $member)<details><summary>{{ $member->name }} · {{ $member->role }}</summary><form method="post" action="/team/{{ $member->id }}">@csrf @include('operations.assignment')<label><span><input type="checkbox" name="active" value="1" @checked($member->active)> Active account</span></label><button>Save access</button></form></details>@empty<p>No staff members yet.</p>@endforelse
@endif
@endsection
