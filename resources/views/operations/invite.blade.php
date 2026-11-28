@extends('operations.layout')
@section('title','Join your team')
@section('body')
<p>Accept your invitation for {{ $invite->email }} as {{ $invite->role }}.</p><form method="post">@csrf<label>Your name<input required name="name"></label>@include('operations.newpassword')<button>Accept invitation</button></form>
@endsection
