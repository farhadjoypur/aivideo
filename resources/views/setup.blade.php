@extends('layout')
@section('title', 'প্রথম সেটআপ')
@section('body')
<div class="card narrow">
  <h1>প্রথম সেটআপ</h1>
  <p class="muted">ডাটাবেসের টেবিল আর আপনার অ্যাকাউন্ট তৈরি হবে। এই পেজ একবারই কাজ করে।</p><br>
  <form method="post">@csrf
    <label class="f">SETUP_KEY<small>সার্ভারের .env ফাইলে যেটি দিয়েছেন</small><input name="key" type="password" required autocomplete="off"></label>
    <label class="f">নাম<input name="name" value="{{ old('name') }}" required></label>
    <label class="f">ইমেইল<input name="email" type="email" value="{{ old('email') }}" required></label>
    <label class="f">পাসওয়ার্ড<small>অন্তত ১০ অক্ষর</small><input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
    <label class="f">পাসওয়ার্ড আবার<input name="password_confirmation" type="password" required autocomplete="new-password"></label>
    <button class="btn">সেটআপ করুন</button>
  </form>
</div>
@endsection
