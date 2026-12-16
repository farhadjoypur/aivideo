@extends('layout')
@section('title', 'নতুন পোস্ট')
@section('body')
<div class="head"><h1>Facebook-এ নতুন পোস্ট</h1></div>
<p class="muted">লেখা, ছবি বা লিংকের পোস্ট। YouTube বাইরের অ্যাপ থেকে শুধু ভিডিও নেয়, তাই ভিডিওর জন্য <a href="{{ route('videos.index') }}">ভিডিও পেজে</a> যান।</p><br>
@if ($channels->isEmpty())
<div class="card"><p>আগে একটি Facebook Page দরকার। <a href="{{ route('channels.index') }}">Page কানেক্ট করুন</a></p></div>
@else
<form method="post" enctype="multipart/form-data">@csrf
<div class="cols">
<section class="card">
  <label class="f">পোস্টের লেখা<textarea name="description" style="min-height:11rem" maxlength="20000">{{ old('description') }}</textarea></label>
  <label class="f">ছবি<small>সর্বোচ্চ ১০টি। বড় ছবি নিজেই ছোট হয়ে যাবে।</small><input type="file" name="images[]" accept="image/jpeg,image/png,image/gif" multiple data-shrink data-preview="preview"></label>
  <div class="pics" id="preview"></div>
  @include('comment-fields')
  <label class="f">ট্যাগ<small>কমা দিয়ে আলাদা করুন, হ্যাশট্যাগ হয়ে যাবে</small><input name="tags" maxlength="450" value="{{ old('tags') }}"></label>
  <details @if (old('link')) open @endif><summary>লিংক কার্ড পোস্ট করতে চাই</summary>
    <label class="f" style="margin-top:.6rem">লিংক<small>পোস্টেই লিংকের ছবি ও শিরোনাম দেখাবে। ছবির সাথে দেওয়া যায় না। সাধারণত প্রথম কমেন্টে লিংক দেওয়াই ভালো।</small><input name="link" type="url" value="{{ old('link') }}" placeholder="https://"></label></details>
</section>
<section class="card"><h2>কোন Page-এ, কখন</h2>
  @foreach ($channels as $channel)
  <div class="pick"><label><input class="on" type="checkbox" name="channels[]" value="{{ $channel->id }}" @checked(in_array($channel->id, old('channels', $channels->count() === 1 ? [$channel->id] : [])))> {{ $channel->name }} <span class="muted">{{ $channel->brand }}</span></label>
    <div class="more"><label>{{ $slots[$channel->id] ? 'সময় (পরের খালি স্লট)' : 'তারিখ ও সময়' }}<input type="datetime-local" name="time[{{ $channel->id }}]" value="{{ old("time.$channel->id", ($slots[$channel->id] ?? now()->addDay()->setTime(20, 0))->format('Y-m-d\TH:i')) }}"></label></div></div>
  @endforeach
  <div class="row" style="margin-top:1rem"><button class="btn" name="action" value="approve">শিডিউল করুন</button><button class="btn alt" name="action" value="now" onclick="return confirm('বেছে নেওয়া Page-এ এখনই পোস্ট হবে। ঠিক আছে?')">এখনই পোস্ট করুন</button><button class="btn alt" name="action" value="draft">ড্রাফট রাখুন</button></div>
</section>
</div>
</form>
@endif
@endsection
