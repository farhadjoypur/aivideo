@extends('layout')
@section('title', 'ক্যালেন্ডার')
@section('body')
@php($names = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'])
<div class="head">
  <h1>{{ $names[$month->month] }} {{ $month->year }}</h1>
  <div class="row">
    <form method="get"><input type="hidden" name="month" value="{{ $month->format('Y-m') }}"><select name="channel" aria-label="চ্যানেল" onchange="this.form.submit()"><option value="">সব চ্যানেল</option>@foreach ($channels as $channel)<option value="{{ $channel->id }}" @selected(request('channel') == $channel->id)>{{ $channel->name }} ({{ $channel->platformName() }})</option>@endforeach</select></form>
    <a class="btn alt" href="{{ route('posts.index', ['month' => $month->copy()->subMonth()->format('Y-m'), 'channel' => request('channel')]) }}">আগের মাস</a>
    <a class="btn alt" href="{{ route('posts.index', ['month' => $month->copy()->addMonth()->format('Y-m'), 'channel' => request('channel')]) }}">পরের মাস</a>
  </div>
</div>
<div class="cal">
  @foreach (['শনি', 'রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র'] as $day)<div class="dow">{{ $day }}</div>@endforeach
  @for ($day = $from->copy(); $day->lte($to); $day->addDay())
    @php($items = $days[$day->toDateString()] ?? collect())
    <div class="day {{ $day->month !== $month->month ? 'out' : '' }} {{ $day->isToday() ? 'today' : '' }} {{ $items->isEmpty() ? 'empty' : '' }}"><span class="n">{{ $day->day }}</span>
      @foreach ($items as $post)<a class="{{ $post->channel->platform }} {{ $post->status }}" href="{{ route('posts.edit', $post) }}" title="{{ $post->channel->name }} – {{ $post->label() }}">{{ $post->scheduled_at->format('h:i A') }} {{ $post->title }}</a>@endforeach
    </div>
  @endfor
</div>
<p class="muted" style="margin-top:.8rem">বাঁ পাশের দাগ লাল হলে YouTube, নীল হলে Facebook। সবুজ মানে পোস্ট হয়েছে, হলুদ মানে অনুমোদন বাকি, লাল মানে ফেল।</p>
@endsection
