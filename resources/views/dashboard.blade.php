@extends('layout')
@section('title', 'হোম')
@section('body')
<div class="head"><h1>আজ {{ now()->format('d/m/Y') }}</h1><div class="row"><a class="btn" href="{{ route('videos.index') }}">ভিডিও যোগ করুন</a><a class="btn alt" href="{{ route('compose') }}">লেখা বা ছবি পোস্ট</a></div></div>

@if ((! config('autocaster.studio.enabled') || $channels->isNotEmpty()) && (! $cron || $cron->lt(now()->subMinutes(10))))
  <div class="note bad">ক্রন চলছে না{{ $cron ? ', শেষ চলেছে '.$cron->format('d/m/Y h:i A') : '' }}। ক্রন না চললে কিছু পোস্ট হবে না। <a href="{{ route('settings') }}#cron">কীভাবে চালু করবেন</a></div>
@endif
@foreach ($channels as $channel)
  @if ($channel->last_error)
    <div class="note bad">{{ $channel->name }}: {{ $channel->last_error }} <a href="{{ route('channels.index') }}">চ্যানেল পেজে যান</a></div>
  @elseif ($channel->needsReconnectSoon())
    <div class="note warn">{{ $channel->name }}: Facebook অনুমতি {{ $channel->token_expires_at->format('d/m/Y') }}-এ শেষ হবে। <a href="{{ route('channels.index') }}">আবার কানেক্ট করুন</a></div>
  @endif
@endforeach
@if ($channels->isEmpty())
  <div class="note">এখনো কোনো চ্যানেল নেই। <a href="{{ route('channels.index') }}">YouTube বা Facebook কানেক্ট করুন</a></div>
@endif

@if ($attention->isNotEmpty())
  <section class="card"><h2>আপনার কাজ বাকি</h2>@include('post-list', ['posts' => $attention])</section>
@endif
<div class="cols">
  <section class="card"><h2>সামনের পোস্ট</h2>
    @if ($upcoming->isEmpty())<p class="muted">শিডিউলে কিছু নেই। একটি ভিডিও খুলে চ্যানেল ও সময় বেছে দিন।</p>@else @include('post-list', ['posts' => $upcoming]) @endif
  </section>
  <section class="card"><h2>শিডিউল হয়নি এমন ভিডিও</h2>
    @forelse ($unused as $video)<p><a href="{{ route('videos.show', $video) }}">{{ $video->title }}</a> <span class="muted">{{ $video->durationLabel() }}</span></p>@empty<p class="muted">সব ভিডিওর শিডিউল দেওয়া আছে।</p>@endforelse
  </section>
</div>
@if ($recent->isNotEmpty())<section class="card"><h2>সদ্য পোস্ট হয়েছে</h2>@include('post-list', ['posts' => $recent])</section>@endif
@endsection
