@extends('operations.layout')
@section('title','Authenticator')
@section('body')
@if($challenge)<p>Enter the current code from your authenticator or one of your recovery codes.</p><form method="post">@csrf<label>Verification code<input name="code" autocomplete="one-time-code" required autofocus></label><button>Verify</button></form>
@elseif($enabled)
<p>Two-factor authentication is enabled.</p>@if(session('recovery_codes'))<h2>Recovery codes</h2><p>Save these codes privately now. Each code works once.</p><ul>@foreach(session('recovery_codes') as $code)<li><code>{{ $code }}</code></li>@endforeach</ul>@endif
<form method="post" action="/two-factor/disable">@csrf<label>Current password<input required type="password" name="current_password"></label><button>Disable authenticator</button></form>
@elseif(session('pending_factor.0')===auth()->id() && session('pending_factor.2')>=time())
<p>Add a time-based entry for {{ auth()->user()->email }} to your authenticator with this setup key.</p><code>{{ session('pending_factor.1') }}</code><form method="post" action="/two-factor/confirm">@csrf<label>Six-digit code<input name="code" inputmode="numeric" pattern="[0-9]{6}" required></label><button>Enable authenticator</button></form>
@else<form method="post" action="/two-factor/begin">@csrf<label>Current password<input name="current_password" type="password" required></label><button>Set up authenticator</button></form>@endif
@endsection
