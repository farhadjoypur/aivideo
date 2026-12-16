@extends('layout')
@section('title', 'একসাথে শিডিউল')
@section('body')
<div class="head"><h1>একসাথে শিডিউল</h1></div>
<p class="muted">ভিডিও ও চ্যানেল বেছে নিন। প্রতিটি চ্যানেলের পরের খালি সময়গুলোতে একটি একটি করে বসে যাবে, পুরনো ভিডিও আগে।</p><br>
@if ($videos->isEmpty())<div class="card"><p>আগে <a href="{{ route('videos.index') }}">ভিডিও আপলোড করুন</a>।</p></div>
@elseif ($channels->isEmpty())<div class="card"><p>আগে <a href="{{ route('channels.index') }}">চ্যানেল কানেক্ট করুন</a>।</p></div>
@else
<form method="post" class="cols">@csrf
<section class="card"><h2>ভিডিও</h2>
  <label class="tick"><input type="checkbox" data-all=".v"> <strong>সবগুলো</strong></label>
  @foreach ($videos as $video)
  <label class="tick"><input class="v" type="checkbox" name="videos[]" value="{{ $video->id }}" @checked(in_array($video->id, old('videos', [])))><span class="grow">{{ $video->title }}</span><span class="muted">{{ $video->durationLabel() }}{{ $video->posts_count ? ' · '.$video->posts_count.'টি পোস্ট আছে' : '' }}</span></label>
  @endforeach
</section>
<section class="card"><h2>চ্যানেল</h2>
  @foreach ($channels as $channel)
  <label class="tick"><input type="checkbox" name="channels[]" value="{{ $channel->id }}" @disabled(! $slots[$channel->id]) @checked(in_array($channel->id, old('channels', [])))><span class="pf {{ $channel->platform }}">{{ $channel->platformName() }}</span><span class="grow">{{ $channel->name }}<br>
    <span class="muted">@if ($slots[$channel->id])শুরু {{ $slots[$channel->id]->format('d/m/Y h:i A') }} থেকে@else<a href="{{ route('channels.index') }}">আগে পোস্টের সময় ঠিক করুন</a>@endif</span></span></label>
  @endforeach
  <br>@include('comment-fields')
  <p class="muted">টাইটেল, বর্ণনা ও ট্যাগ প্রতিটি ভিডিওর নিজের তথ্য থেকে যাবে।</p>
  <div class="row" style="margin-top:1rem"><button class="btn" name="action" value="approve">শিডিউল করুন</button><button class="btn alt" name="action" value="draft">ড্রাফট রাখুন</button></div>
</section>
</form>
@endif
@endsection
