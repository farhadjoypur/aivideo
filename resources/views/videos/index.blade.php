@extends('layout')
@section('title', 'ভিডিও')
@section('body')
<div class="head"><h1>ভিডিও</h1></div>
<div class="drop card" id="drop">
  <p><strong>MP4 ফাইল এখানে ছেড়ে দিন</strong></p>
  <p class="muted">একসাথে একাধিক ফাইল দেওয়া যায়</p>
  <label class="btn" style="margin-top:.5rem">ফাইল বেছে নিন<input id="file" type="file" accept="video/mp4,.mp4" multiple hidden></label>
  <div id="jobs" aria-live="polite"></div>
</div>
@if ($channels->isNotEmpty())
<form method="get" class="filters" style="margin-bottom:1rem"><strong>দেখাও:</strong>
  <select name="channel" aria-label="চ্যানেল অনুযায়ী" onchange="this.form.submit()">
    <option value="">সব ভিডিও</option>
    <option value="none" @selected($pick === 'none')>এখনো কোথাও দেওয়া হয়নি</option>
    @foreach ($channels as $name => $list)<optgroup label="{{ $name }}">
      @if ($name !== \App\Models\Channel::NO_CLIENT && $list->count() > 1)<option value="c:{{ $name }}" @selected($pick === "c:$name")>{{ $name }}-এর সব চ্যানেল</option>@endif
      @foreach ($list as $item)<option value="{{ $item->id }}" @selected($pick === (string) $item->id)>{{ $item->name }} ({{ $item->platformName() }})</option>@endforeach
    </optgroup>@endforeach
  </select>
  @if ($pick !== '')<a class="btn alt sm" href="{{ route('videos.index') }}">ফিল্টার মুছুন</a>@endif
</form>
@endif
@if ($videos->isEmpty())
  <p class="muted">{{ $pick === '' ? 'এখনো কোনো ভিডিও নেই।' : 'এই ফিল্টারে কোনো ভিডিও নেই।' }}</p>
@else
<div class="grid">
  @foreach ($videos as $video)
  <a class="vid" href="{{ route('videos.show', $video) }}">
    @if ($video->path)<video src="{{ route('videos.file', $video) }}#t=1" preload="metadata" muted></video>@else<span class="gone">ফাইল মোছা হয়েছে</span>@endif
    <div class="b"><strong>{{ $video->title }}</strong>
      <span class="muted">{{ $video->durationLabel() }} · {{ $video->sizeLabel() }}</span>
      <div class="row" style="gap:.3rem;margin-top:.3rem">@foreach ($video->posts as $post)<span class="st {{ $post->status }}" title="{{ $post->channel->name }} – {{ $post->label() }}">{{ $post->channel->platformName() }} · {{ $post->channel->name }}</span>@endforeach</div>
    </div>
  </a>
  @endforeach
</div>
<p class="row" style="margin-top:1rem">@if ($videos->previousPageUrl())<a class="btn alt" href="{{ $videos->previousPageUrl() }}">নতুনগুলো</a>@endif @if ($videos->nextPageUrl())<a class="btn alt" href="{{ $videos->nextPageUrl() }}">পুরনোগুলো</a>@endif</p>
@endif
@endsection
@section('script')<script src="{{ asset('upload.js') }}?v={{ filemtime(public_path('upload.js')) }}" data-url="{{ route('upload.start') }}"></script>@endsection
