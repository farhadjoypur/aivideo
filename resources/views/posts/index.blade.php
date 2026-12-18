@extends('layout')
@section('title', 'ক্যালেন্ডার')
@section('body')
@php($names = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'])
<div class="head">
  <h1>{{ $names[$month->month] }} {{ $month->year }}</h1>
  <div class="row">
    <a class="btn alt" href="{{ route('posts.index', ['month' => $month->copy()->subMonth()->format('Y-m')] + $filter) }}">← আগের মাস</a>
    <a class="btn alt" href="{{ route('posts.index', ['month' => $month->copy()->addMonth()->format('Y-m')] + $filter) }}">পরের মাস →</a>
  </div>
</div>
<form method="get" class="card filters" style="padding:.8rem 1rem">
  <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
  <strong>দেখাও:</strong>
  @if ($clients->count() > 1)
  <select name="client" aria-label="ক্লায়েন্ট" onchange="this.form.channel.value='';this.form.submit()">
    <option value="">সব ক্লায়েন্ট</option>@foreach ($clients as $name)<option value="{{ $name }}" @selected($client === $name)>{{ $name }}</option>@endforeach
  </select>
  @endif
  <select name="channel" aria-label="চ্যানেল" onchange="this.form.submit()">
    <option value="">{{ $client === '' ? 'সব চ্যানেল ও পেজ' : 'এই ক্লায়েন্টের সব' }}</option>
    @foreach ($channels as $name => $list)<optgroup label="{{ $name }}">@foreach ($list as $item)<option value="{{ $item->id }}" @selected($channel?->id === $item->id)>{{ $item->name }} ({{ $item->platformName() }})</option>@endforeach</optgroup>@endforeach
  </select>
  @if ($filter)<a class="btn alt sm" href="{{ route('posts.index', ['month' => $month->format('Y-m')]) }}">ফিল্টার মুছুন</a>@endif
  <span class="muted" style="margin-left:auto">এই মাসে {{ $count->sum() }}টি পোস্ট@if ($count->sum()) · পোস্ট হয়েছে {{ $count['published'] ?? 0 }} · বাকি {{ $count->sum() - ($count['published'] ?? 0) - ($count['failed'] ?? 0) }}@if ($count['failed'] ?? 0) · ফেল {{ $count['failed'] }}@endif @endif</span>
</form>
<div class="cal">
  @foreach (['শনি', 'রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র'] as $day)<div class="dow">{{ $day }}</div>@endforeach
  @for ($day = $from->copy(); $day->lte($to); $day->addDay())
    @php($items = $days[$day->toDateString()] ?? collect())
    <div class="day {{ $day->month !== $month->month ? 'out' : '' }} {{ $day->isToday() ? 'today' : '' }} {{ $items->isEmpty() ? 'empty' : '' }}"><span class="n">{{ $day->day }}</span>
      @foreach ($items as $post)<a class="{{ $post->channel->platform }} {{ $post->status }}" href="{{ route('posts.edit', $post) }}" title="{{ $post->channel->name }} – {{ $post->label() }}">{{ $post->scheduled_at->format('h:i A') }} {{ $post->title }}@unless ($channel)<small class="cn">{{ $post->channel->name }}</small>@endunless</a>@endforeach
    </div>
  @endfor
</div>
<p class="muted" style="margin-top:.8rem">বাঁ পাশের দাগ লাল হলে YouTube, নীল হলে Facebook। সবুজ মানে পোস্ট হয়েছে, হলুদ মানে অনুমোদন বাকি, লাল মানে ফেল।</p>
@endsection
