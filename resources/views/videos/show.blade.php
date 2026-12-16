@extends('layout')
@section('title', $video->title)
@section('body')
<div class="head"><h1>{{ $video->title }}</h1><a href="{{ route('videos.index') }}">সব ভিডিও</a></div>
<div class="cols">
<div>
  @if ($posts->isNotEmpty())<section class="card"><h2>এই ভিডিওর পোস্ট</h2>@include('post-list', ['posts' => $posts])</section>@endif

  @php($free = $channels->whereNotIn('id', $posts->pluck('channel_id')))
  <section class="card"><h2>নতুন শিডিউল</h2>
  @if ($channels->isEmpty())
    <p>আগে একটি চ্যানেল দরকার। <a href="{{ route('channels.index') }}">চ্যানেল কানেক্ট করুন</a></p>
  @elseif (! $video->path)
    <p class="muted">ভিডিও ফাইলটি সার্ভার থেকে মোছা হয়েছে, তাই নতুন পোস্ট দেওয়া যাবে না।</p>
  @elseif ($free->isEmpty())
    <p class="muted">সব চ্যানেলেই এই ভিডিওর পোস্ট আছে।</p>
  @else
    <form method="post" action="{{ route('posts.store', $video) }}">@csrf
      @foreach ($free as $channel)
      <div class="pick">
        <label><input class="on" type="checkbox" name="channels[]" value="{{ $channel->id }}" @checked(in_array($channel->id, old('channels', [])))>
          <span class="pf {{ $channel->platform }}">{{ $channel->platformName() }}</span> {{ $channel->name }} @if ($channel->brand)<span class="muted">{{ $channel->brand }}</span>@endif</label>
        <div class="more">
          <label>{{ $slots[$channel->id] ? 'সময় (পরের খালি স্লট)' : 'তারিখ ও সময়' }}<input class="time" type="datetime-local" name="time[{{ $channel->id }}]" value="{{ old("time.$channel->id", ($slots[$channel->id] ?? now()->addDay()->setTime(20, 0))->format('Y-m-d\TH:i')) }}"></label>
          @if ($channel->platform === 'facebook')
          <label>ধরন<select name="type[{{ $channel->id }}]">
            @if ($video->fitsReel())<option value="reel">Reel</option>@endif
            <option value="video">সাধারণ ভিডিও</option></select></label>
          @elseif ($channel->playlists)
          <label>প্লেলিস্ট<select name="playlist[{{ $channel->id }}]"><option value="">কোনোটি নয়</option>@foreach ($channel->playlists as $list)<option value="{{ $list['id'] }}" @selected(old("playlist.$channel->id", $channel->default_playlist) === $list['id'])>{{ $list['title'] }}</option>@endforeach</select></label>
          @endif
        </div>
      </div>
      @endforeach
      <label class="f">টাইটেল<input name="title" maxlength="100" required value="{{ old('title', $video->title) }}"></label>
      <label class="f">বর্ণনা<small>বাংলায় প্রায় ১৬০০ অক্ষর পর্যন্ত</small><textarea name="description">{{ old('description', $video->description) }}</textarea></label>
      <label class="f">ট্যাগ<small>কমা দিয়ে আলাদা করুন। Facebook-এ এগুলো হ্যাশট্যাগ হবে।</small><input name="tags" value="{{ old('tags', $video->tags) }}"></label>
      @include('comment-fields')
      @if ($video->isPortrait() && $free->contains('platform', 'youtube'))<p class="muted">ভিডিওটি লম্বালম্বি, তাই YouTube-এ Shorts হতে পারে। Shorts-এর বর্ণনা বা কমেন্টের লিংকে ক্লিক হয় না, এটি YouTube-এর নিয়ম।</p><br>@endif
      @if ($free->contains('platform', 'youtube'))
      <label class="f">YouTube-এ কে দেখবে<select name="privacy"><option value="public">সবাই</option><option value="unlisted" @selected(old('privacy') === 'unlisted')>শুধু লিংক থাকলে</option><option value="private" @selected(old('privacy') === 'private')>শুধু আমি</option></select></label>
      @else<input type="hidden" name="privacy" value="public">@endif
      <label class="check"><input type="checkbox" name="is_ai" value="1" @checked(old('_token') ? old('is_ai') : $video->is_ai)> AI দিয়ে তৈরি (YouTube ও Reel-এ লেবেল যাবে)</label>
      <label class="check"><input type="checkbox" name="made_for_kids" value="1" @checked(old('made_for_kids'))> শিশুদের জন্য তৈরি (YouTube)</label>
      <div class="row" style="margin-top:1rem"><button class="btn" name="action" value="approve">অনুমোদন দিয়ে শিডিউল করুন</button><button class="btn alt" name="action" value="now" onclick="return confirm('বেছে নেওয়া চ্যানেলে এখনই পোস্ট হবে। ঠিক আছে?')">এখনই পোস্ট করুন</button><button class="btn alt" name="action" value="draft">ড্রাফট রাখুন</button></div>
    </form>
  @endif
  </section>
</div>
<div>
  <section class="card">
    @if ($video->path)<video class="player" controls preload="metadata" src="{{ route('videos.file', $video) }}"></video>@endif
    <p class="muted">{{ $video->durationLabel() }} · {{ $video->width }}×{{ $video->height }} · {{ $video->sizeLabel() }}</p>
    @if ($video->path && ! $video->fitsReel())<p class="muted">Facebook Reel হবে না: লম্বালম্বি ও ৩–৯০ সেকেন্ড হতে হয়।</p>@endif
    @if (config('autocaster.studio.enabled') && config('autocaster.studio.server_url') && $video->path)
      <form method="post" action="{{ route('studio.send', $video) }}" onsubmit="this.querySelector('button').disabled=true">@csrf<button class="btn">অনলাইন সার্ভারে পাঠান</button></form>
    @endif
  </section>
  @if ($video->path)
  <section class="card"><h2>থাম্বনেইল (YouTube ও Facebook)</h2>
    @if ($video->thumbnail)<img class="player" src="{{ route('videos.cover', $video) }}?v={{ $video->updated_at->timestamp }}" alt="বর্তমান থাম্বনেইল">@endif
    <p class="muted">ভিডিও চালিয়ে পছন্দের জায়গায় থামিয়ে ফ্রেমটি নিন, অথবা নিজের ছবি দিন। পোস্টের পরে নিজেই বসে যাবে।</p>
    <form id="cover" method="post" enctype="multipart/form-data" action="{{ route('videos.thumbnail', $video) }}">@csrf
      <div class="row"><button class="btn alt sm" type="button" data-frame>এই ফ্রেমটি নিন</button>
      <label class="btn alt sm">ছবি দিন<input type="file" name="thumbnail" accept="image/jpeg,image/png" data-shrink data-submit hidden></label>
      @if ($video->thumbnail)<button class="btn del sm">বাদ দিন</button>@endif</div>
    </form></section>
  @endif
  <details class="card"><summary><strong>ভিডিওর মূল তথ্য বদলান</strong></summary><br>
    <form method="post" action="{{ route('videos.update', $video) }}">@csrf @method('put')
      <label class="f">টাইটেল<input name="title" maxlength="100" required value="{{ $video->title }}"></label>
      <label class="f">বর্ণনা<textarea name="description">{{ $video->description }}</textarea></label>
      <label class="f">ট্যাগ<input name="tags" value="{{ $video->tags }}"></label>
      <label class="check"><input type="checkbox" name="is_ai" value="1" @checked($video->is_ai)> AI দিয়ে তৈরি</label>
      <button class="btn alt">সেভ করুন</button>
    </form><br>
    <form method="post" action="{{ route('videos.destroy', $video) }}" onsubmit="return confirm('ভিডিও ফাইল ও তার সব শিডিউল মুছে যাবে। ফেরানো যাবে না। মুছবেন?')">@csrf @method('delete')<button class="btn del">ভিডিও মুছুন</button></form>
  </details>
</div>
</div>
@endsection
