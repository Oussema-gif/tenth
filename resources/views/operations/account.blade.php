@extends('operations.layout')
@section('title',['profile'=>'Your account','forgot'=>'Recover your account','reset'=>'Choose a password','verify'=>'Verify your email'][$mode])
@section('body')
@if($mode==='profile')
@php($u=auth()->user())
<nav><a href="{{ ['admin'=>'/admin','customer'=>'/wallet','staff'=>'/scanner'][$u->role]??'/dashboard' }}">Return to workspace</a></nav>
<p>{{ $u->email }} · {{ $u->email_verified_at?'Verified':'Awaiting verification' }}</p>
@if(!$u->email_verified_at)<a href="/verify-email">Verify email</a>@endif
<form method="post">@csrf<label>Display name<input required name="name" value="{{ $u->name }}"></label><label>Preferred language<select name="language">@foreach(['en'=>'English','fr'=>'Français','ar'=>'العربية'] as $k=>$v)<option value="{{ $k }}" @selected(($u->preferences['language']??'en')===$k)>{{ $v }}</option>@endforeach</select></label>
@foreach(['email_updates'=>'Email reward updates','marketing'=>'Program announcements'] as $k=>$v)<label><span><input name="{{ $k }}" type="checkbox" value="1" @checked($u->preferences[$k==='email_updates'?'email':$k]??false)> {{ $v }}</span></label>@endforeach<button>Save preferences</button></form>
@if(in_array($u->role,['owner','admin'],true) && !$u->demo_group)<p><a href="/two-factor">Manage two-factor authentication</a></p>@endif
<details><summary>Change password</summary><form method="post" action="/account/password">@csrf<label>Current password<input name="current_password" type="password" required></label>@include('operations.newpassword')<button>Change password</button></form></details>
@if($u->role==='customer')<a href="/api/account/export">Download personal data</a><details><summary>Close account</summary><p>Closing removes your profile and access. Anonymized transaction records remain in the loyalty ledger.</p><form method="post" action="/account/close">@csrf<label>Current password<input required name="current_password" type="password"></label><label><span><input required name="confirm" value="1" type="checkbox"> Permanently close this account</span></label><button>Close account</button></form></details>@endif
@elseif($mode==='verify')<form method="post" action="/email/verification-notification">@csrf<p>Use the link sent to your account email to verify ownership.</p><button>Send verification email</button></form>
@else
<form method="post" action="{{ $mode==='forgot'?'/forgot-password':'/reset-password' }}">@csrf<label>Email address<input required type="email" name="email" value="{{ $email??'' }}"></label>
@if($mode==='reset')<input type="hidden" name="token" value="{{ $token }}">@include('operations.newpassword')@endif
<button>{{ $mode==='forgot'?'Send recovery link':'Save new password' }}</button></form><p><a href="/login">Return to sign in</a></p>
@endif
@endsection
