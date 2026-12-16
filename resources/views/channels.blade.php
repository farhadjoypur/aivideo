@extends('layout')
@section('title', 'চ্যানেল')
@section('body')
<div class="head"><h1>চ্যানেল</h1>
  <div class="row">
    <form method="post" action="{{ route('oauth.connect', 'google') }}">@csrf<button class="btn">YouTube কানেক্ট করুন</button></form>
    <form method="post" action="{{ route('oauth.connect', 'facebook') }}">@csrf<button class="btn">Facebook Page কানেক্ট করুন</button></form>
  </div>
</div>
@if (! $google || ! $facebook)<div class="note warn">{{ ! $google && ! $facebook ? 'Google ও Facebook' : (! $google ? 'Google' : 'Facebook') }} অ্যাপের আইডি ও সিক্রেট এখনো দেওয়া হয়নি। <a href="{{ route('settings') }}">সেটিংসে দিন</a></div>@endif
<p class="muted">একাধিক YouTube চ্যানেল থাকলে প্রতিটির জন্য একবার করে কানেক্ট করুন এবং Google-এর পেজে চ্যানেলটি বেছে নিন। Facebook-এ একবারেই সব Page যোগ করা যায়।</p>
@foreach ($channels as $channel)
<section class="card">
  <div class="row"><span class="pf {{ $channel->platform }}">{{ $channel->platformName() }}</span> <strong>{{ $channel->name }}</strong> <span class="muted">{{ $channel->posts_count }}টি পোস্ট</span>
  @if (! $channel->active)<span class="st">বন্ধ</span>@endif</div>
  @if ($channel->last_error)<div class="note bad" style="margin-top:.7rem">{{ $channel->last_error }}</div>@endif
  @if ($channel->token_expires_at)<p class="muted">সাধারণ ভিডিওর অনুমতি {{ $channel->token_expires_at->format('d/m/Y') }} পর্যন্ত। তার আগে আবার কানেক্ট করুন। Reel-এ এই সীমা নেই।</p>@endif
  <form method="post" action="{{ route('channels.update', $channel) }}" style="margin-top:.8rem">@csrf @method('put')
    <div class="row" style="align-items:start">
      <label class="f" style="flex:1;min-width:200px">ব্র্যান্ড<small>ঐচ্ছিক, নিজের সুবিধার জন্য</small><input name="brand" value="{{ $channel->brand }}" placeholder="যেমন: নিউজ"></label>
      <label class="f" style="flex:2;min-width:240px">পোস্টের সময়<small>২৪ ঘণ্টার হিসাবে, কমা দিয়ে। রাত সাড়ে ৮টা মানে 20:30</small><input name="slot_times" value="{{ str_replace(',', ', ', (string) $channel->slot_times) }}" placeholder="10:00, 20:30"></label>
    </div>
    <div class="days">@foreach ([6 => 'শনি', 0 => 'রবি', 1 => 'সোম', 2 => 'মঙ্গল', 3 => 'বুধ', 4 => 'বৃহস্পতি', 5 => 'শুক্র'] as $day => $name)<label><input type="checkbox" name="slot_days[]" value="{{ $day }}" @checked(in_array($day, $channel->slotDays(), true))> {{ $name }}</label>@endforeach</div>
    <label class="f">প্রতিটি পোস্টের শেষে যা থাকবে<small>ঐচ্ছিক, যেমন যোগাযোগের নম্বর</small><textarea name="footer" maxlength="1500" style="min-height:4rem">{{ $channel->footer }}</textarea></label>
    <label class="f">নিজস্ব প্রথম কমেন্ট<small>ঐচ্ছিক। পোস্টে আলাদা কমেন্ট না দিলে এটি যাবে।</small><textarea name="default_comment" maxlength="2000" style="min-height:4rem">{{ $channel->default_comment }}</textarea></label>
    @if ($channel->playlists)<label class="f">সাধারণত কোন প্লেলিস্টে<select name="default_playlist"><option value="">কোনোটি নয়</option>@foreach ($channel->playlists as $list)<option value="{{ $list['id'] }}" @selected($channel->default_playlist === $list['id'])>{{ $list['title'] }}</option>@endforeach</select></label>@endif
    <label class="check"><input type="checkbox" name="active" value="1" @checked($channel->active)> চ্যানেলটি চালু</label>
    <button class="btn">সেভ করুন</button>
  </form>
  <div class="row" style="margin-top:.8rem">
    @if ($channel->platform === 'youtube')<form method="post" action="{{ route('channels.playlists', $channel) }}">@csrf<button class="btn alt sm">প্লেলিস্টের তালিকা আনুন</button></form>@endif
    <form method="post" action="{{ route('channels.destroy', $channel) }}" onsubmit="return confirm('চ্যানেলটি ও তার সব শিডিউল মুছে যাবে। মুছবেন?')">@csrf @method('delete')<button class="btn del sm">চ্যানেল মুছুন</button></form>
  </div>
</section>
@endforeach
@endsection
