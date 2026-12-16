@extends('layout')
@section('title', 'লগইন')
@section('body')
<div class="card narrow">
  <h1>AI ভিডিও</h1><br>
  <form method="post">@csrf
    <label class="f">ইমেইল<input name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
    <label class="f">পাসওয়ার্ড<input name="password" type="password" required autocomplete="current-password"></label>
    <button class="btn">লগইন</button>
  </form>
</div>
@endsection
