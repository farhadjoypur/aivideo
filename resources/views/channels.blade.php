@extends('layout')
@section('title', 'চ্যানেল ও পেজ')
@section('body')
@php($youtubeCount = $all->where('platform', 'youtube')->count())
<div class="head">
  <div><h1>চ্যানেল ও পেজ</h1>
    @if ($all->isNotEmpty())<p class="muted">{{ $youtubeCount }}টি YouTube চ্যানেল · {{ $all->count() - $youtubeCount }}টি Facebook পেজ @if ($named = $clients->reject(fn ($c) => $c === \App\Models\Channel::NO_CLIENT)->count()) · {{ $named }}টি ক্লায়েন্ট @endif</p>@endif</div>
  <div class="row" style="gap:.5rem">
    @if ($all->isNotEmpty())<form method="post" action="{{ route('channels.stats') }}">@csrf<input type="hidden" name="client" value="{{ $client }}">
      <button class="btn alt" title="ফলোয়ার, ভিডিও আর ভিউয়ের সংখ্যা নিজে থেকে প্রতি ঘণ্টায় আপডেট হয়">↻ সংখ্যা আপডেট করুন</button></form>@endif
    <button class="btn big" type="button" data-open="add">+ নতুন যোগ করুন</button>
  </div>
</div>
@php($statsOf = $all->mapWithKeys(fn ($c) => [$c->id => \App\Services\ChannelStats::get($c)]))
@php($shownIds = $groups->flatten()->pluck('id'))
@php($totalFollowers = $shownIds->sum(fn ($id) => $statsOf[$id]['followers'] ?? 0))
@if ($totalFollowers > 0)
<div class="totals">
  <div><b>{{ \App\Services\ChannelStats::short($totalFollowers) }}</b><span>মোট ফলোয়ার ও সাবস্ক্রাইবার</span></div>
  <div><b>{{ \App\Services\ChannelStats::short($shownIds->sum(fn ($id) => $statsOf[$id]['videos'] ?? 0)) }}</b><span>মোট ভিডিও</span></div>
  <div><b>{{ \App\Services\ChannelStats::short($shownIds->sum(fn ($id) => $statsOf[$id]['photos'] ?? 0)) }}</b><span>Facebook-এ মোট ছবি</span></div>
</div>
@endif
@if (! $google || ! $facebook)<div class="note warn">{{ ! $google && ! $facebook ? 'Google ও Facebook' : (! $google ? 'Google' : 'Facebook') }} অ্যাপের আইডি ও সিক্রেট এখনো দেওয়া হয়নি। <a href="{{ route('settings') }}">সেটিংসে দিন</a></div>@endif

<dialog id="add" class="modal" aria-labelledby="add-title">
  <form method="post" action="{{ route('oauth.connect', 'google') }}">@csrf
    <div class="modal-head"><h2 id="add-title">নতুন চ্যানেল বা পেজ যোগ করুন</h2><button class="x" type="button" data-close aria-label="বন্ধ করুন">×</button></div>
    <p class="step"><span>১</span> কোন ক্লায়েন্টের জন্য?</p>
    <label class="f"><small>নতুন নাম লিখুন বা আগের একটা বেছে নিন। খালি রাখলে পরেও ঠিক করা যাবে।</small>
      <input name="brand" list="brands" maxlength="80" placeholder="যেমন: DoDoBazar" value="{{ $client !== \App\Models\Channel::NO_CLIENT ? $client : '' }}" autocomplete="off"></label>
    <p class="step"><span>২</span> কোথায় যোগ করবেন?</p>
    <div class="choose">
      <button class="opt youtube" formaction="{{ route('oauth.connect', 'google') }}" @disabled(! $google)>
        <b class="ico">▶</b><strong>YouTube চ্যানেল</strong>
        <small>Google-এর পাতায় যে চ্যানেলটা চান সেটা বেছে নিন। প্রতিটা চ্যানেলের জন্য একবার করে।</small></button>
      <button class="opt facebook" formaction="{{ route('oauth.connect', 'facebook') }}" @disabled(! $facebook)>
        <b class="ico">f</b><strong>Facebook পেজ</strong>
        <small>পেজ বাছাইয়ের পাতায় নতুন পেজের সাথে আগের পেজগুলোতেও টিক রাখুন।</small></button>
    </div>
    @if (! $google || ! $facebook)<p class="note warn" style="margin:.8rem 0 0">ধূসর বাটন চালু করতে আগে <a href="{{ route('settings') }}">সেটিংসে</a> অ্যাপের আইডি ও সিক্রেট দিন।</p>@endif
    <p class="muted" style="margin-top:.8rem">যোগ করা চ্যানেল বা পেজ আবার দিলে নতুন করে তৈরি হবে না, শুধু অনুমতি নতুন হবে।</p>
  </form>
</dialog>
<datalist id="brands">@foreach ($brands as $brand)<option value="{{ $brand }}">@endforeach</datalist>

@if ($all->isEmpty())
  <section class="card empty-state">
    <p class="big-ico">📺</p>
    <h2>এখনো কোনো চ্যানেল বা পেজ নেই</h2>
    <p class="muted">YouTube চ্যানেল বা Facebook পেজ যোগ করলে এখানে তালিকা দেখাবে। প্রতিটা ক্লায়েন্টের চ্যানেল আলাদা আলাদা দলে থাকবে।</p>
    <button class="btn big" type="button" data-open="add" style="margin-top:.8rem">+ প্রথম চ্যানেল যোগ করুন</button>
  </section>
@else
  @if ($clients->count() > 1)
  <nav class="chips" aria-label="ক্লায়েন্ট">
    <a href="{{ route('channels.index') }}" @if($client === '') aria-current="true" @endif>সব <span>{{ $all->count() }}</span></a>
    @foreach ($clients as $name)<a href="{{ route('channels.index', ['client' => $name]) }}" @if($client === $name) aria-current="true" @endif>{{ $name }} <span>{{ $all->filter(fn ($c) => $c->clientName() === $name)->count() }}</span></a>@endforeach
  </nav>
  @endif

  @foreach ($groups as $name => $channels)
  <section class="group">
    <div class="group-head"><h2>{{ $name }} <span class="muted">· {{ $channels->count() }}টি</span></h2>
      @if ($name !== \App\Models\Channel::NO_CLIENT)<a class="btn alt sm" href="{{ route('posts.index', ['client' => $name]) }}">এই ক্লায়েন্টের ক্যালেন্ডার</a>@endif</div>
    @foreach ($channels as $channel)
    @php($problem = $channel->last_error ? 'bad' : ($channel->needsReconnectSoon() ? 'warn' : null))
    <article class="ch {{ $channel->active ? '' : 'off' }}" id="ch-{{ $channel->id }}">
      <div class="ch-main">
        <b class="ico {{ $channel->platform }}" aria-hidden="true">{{ $channel->platform === 'youtube' ? '▶' : 'f' }}</b>
        <div class="grow">
          <div class="row" style="gap:.4rem"><strong class="ch-name">{{ $channel->name }}</strong>
            <span class="pf {{ $channel->platform }}">{{ $channel->platform === 'youtube' ? 'YouTube চ্যানেল' : 'Facebook পেজ' }}</span>
            @if (! $channel->active)<span class="st">বন্ধ</span>@elseif ($problem === 'bad')<span class="st failed">সমস্যা</span>@elseif ($problem === 'warn')<span class="st draft">শিগগির আবার কানেক্ট</span>@else<span class="st published">চালু</span>@endif</div>
          <div class="muted ch-meta">
            @if ($summary = $channel->slotSummary())<span>🕒 {{ $summary }}</span>@else<span class="warn-t">🕒 {{ $channel->slotTimes() ? "নিয়মিত পোস্টের দিন বেছে নেওয়া নেই" : "নিয়মিত পোস্টের সময় ঠিক করা নেই" }}</span>@endif
            <span>সামনে {{ $channel->upcoming_count }}টি · পোস্ট হয়েছে {{ $channel->published_count }}টি</span>
          </div>
          @php($st = $statsOf[$channel->id] ?? null)
          @php($n = fn ($v) => \App\Services\ChannelStats::short($v))
          @php($yt = $channel->platform === 'youtube')
          @if ($st && isset($st['videos']))
          <div class="ch-stats">
            <span><b>{{ $st['followers'] === null ? 'লুকানো' : $n($st['followers']) }}</b> {{ $yt ? 'সাবস্ক্রাইবার' : 'ফলোয়ার' }}</span>
            <span><b>{{ $n($st['videos']) }}{{ ! empty($st['videos_more']) ? '+' : '' }}</b> ভিডিও</span>
            @if ($yt)<span><b>{{ $n($st['views']) }}</b> মোট ভিউ</span>@else<span><b>{{ $n($st['photos']) }}{{ ! empty($st['photos_more']) ? '+' : '' }}</b> ছবি</span>@endif
          </div>
          @if ($last = $st['last'])
          <p class="ch-last">শেষ ভিডিও: @if ($last['url'])<a href="{{ $last['url'] }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($last['title'] ?: 'ভিডিও', 60) }}</a>@else{{ \Illuminate\Support\Str::limit($last['title'] ?: 'ভিডিও', 60) }}@endif
            — @if ($last['views'] === null)<span class="muted">ভিউ দেখতে Facebook-এর একটা অনুমতি লাগবে</span>@else<b>{{ $n($last['views']) }}</b> ভিউ @endif
            @if (isset($last['likes']))· {{ $n($last['likes']) }} লাইক @endif @if (isset($last['comments']))· {{ $n($last['comments']) }} কমেন্ট @endif</p>
          @endif
          <p class="ch-upd">@if (! empty($st['error']))<span class="warn-t">{{ $st['error'] }}</span> · @endif আপডেট: {{ \Illuminate\Support\Carbon::createFromTimestamp($st['at'] ?? $st['tried'] ?? time())->timezone(config('app.timezone'))->format('d/m h:i A') }}</p>
          @elseif ($channel->active)
          <p class="ch-upd">{{ $st ? $st['error'] : 'ফলোয়ার আর ভিউয়ের সংখ্যা কয়েক মিনিটের মধ্যে আসবে।' }}</p>
          @endif
        </div>
        <div class="row ch-act">
          <a class="btn alt sm" href="{{ route('posts.index', ['channel' => $channel->id]) }}">শিডিউল দেখুন</a>
          <button class="btn alt sm" type="button" data-toggle="set-{{ $channel->id }}" aria-expanded="{{ $open === $channel->id || $errors->any() && old('channel_id') == $channel->id ? 'true' : 'false' }}">সেটিংস</button>
        </div>
      </div>
      @if ($channel->last_error)<div class="note bad" style="margin:.8rem 0 0">{{ $channel->last_error }}
        <button class="btn sm" type="button" data-open="add" style="margin-left:.4rem">আবার কানেক্ট করুন</button></div>
      @elseif ($channel->token_expires_at)<p class="muted" style="margin-top:.5rem;font-size:.88rem">সাধারণ ভিডিওর অনুমতি {{ $channel->token_expires_at->format('d/m/Y') }} পর্যন্ত। Reel-এ এই সীমা নেই।</p>@endif

      <div class="ch-set" id="set-{{ $channel->id }}" @unless ($open === $channel->id || ($errors->any() && old('channel_id') == $channel->id)) hidden @endunless>
        <form method="post" action="{{ route('channels.update', $channel) }}">@csrf @method('put')
          <input type="hidden" name="client" value="{{ $client }}"><input type="hidden" name="channel_id" value="{{ $channel->id }}">
          <div class="row" style="align-items:start">
            <label class="f" style="flex:1;min-width:200px">ক্লায়েন্ট<small>একই ক্লায়েন্টের চ্যানেল এক দলে থাকবে</small><input name="brand" list="brands" maxlength="80" value="{{ $channel->brand }}" placeholder="যেমন: DoDoBazar"></label>
            <label class="f" style="flex:2;min-width:240px">পোস্টের সময়<small>২৪ ঘণ্টার হিসাবে, কমা দিয়ে। রাত সাড়ে ৮টা মানে 20:30</small><input name="slot_times" value="{{ str_replace(',', ', ', (string) $channel->slot_times) }}" placeholder="10:00, 20:30"></label>
          </div>
          <p class="lbl">যেসব দিনে পোস্ট হবে</p>
          <div class="days">@foreach ([6 => 'শনি', 0 => 'রবি', 1 => 'সোম', 2 => 'মঙ্গল', 3 => 'বুধ', 4 => 'বৃহস্পতি', 5 => 'শুক্র'] as $day => $dayName)<label><input type="checkbox" name="slot_days[]" value="{{ $day }}" @checked(in_array($day, $channel->slotDays(), true))> {{ $dayName }}</label>@endforeach</div>
          <label class="f">প্রতিটি পোস্টের শেষে যা থাকবে<small>ঐচ্ছিক, যেমন যোগাযোগের ঠিকানা</small><textarea name="footer" maxlength="1500" style="min-height:4rem">{{ $channel->footer }}</textarea></label>
          <label class="f">নিজস্ব প্রথম কমেন্ট<small>ঐচ্ছিক। পোস্টে আলাদা কমেন্ট না দিলে এটি যাবে।</small><textarea name="default_comment" maxlength="2000" style="min-height:4rem">{{ $channel->default_comment }}</textarea></label>
          @if ($channel->playlists)<label class="f">সাধারণত কোন প্লেলিস্টে<select name="default_playlist"><option value="">কোনোটি নয়</option>@foreach ($channel->playlists as $list)<option value="{{ $list['id'] }}" @selected($channel->default_playlist === $list['id'])>{{ $list['title'] }}</option>@endforeach</select></label>@endif
          <label class="check"><input type="checkbox" name="active" value="1" @checked($channel->active)> চালু রাখুন <span class="muted">(বন্ধ করলে নতুন পোস্টে এটা দেখাবে না)</span></label>
          <div class="row"><button class="btn">সেভ করুন</button><button class="btn alt" type="button" data-toggle="set-{{ $channel->id }}">বাতিল</button></div>
        </form>
        <div class="row danger">
          @if ($channel->platform === 'youtube')<form method="post" action="{{ route('channels.playlists', $channel) }}">@csrf<button class="btn alt sm">প্লেলিস্টের তালিকা আনুন</button></form>@endif
          <form method="post" action="{{ route('channels.destroy', $channel) }}" onsubmit="return confirm('&quot;{{ $channel->name }}&quot; ও এর সব শিডিউল এই অ্যাপ থেকে মুছে যাবে। মুছবেন?')">@csrf @method('delete')<button class="btn del sm">এই অ্যাপ থেকে সরিয়ে দিন</button></form>
        </div>
      </div>
    </article>
    @endforeach
  </section>
  @endforeach
@endif
@endsection
@section('script')
<script>
document.querySelectorAll('[data-open]').forEach(button => button.addEventListener('click', () => {
  const dialog = document.getElementById(button.dataset.open);
  dialog.showModal();
  dialog.querySelector('input:not([type=hidden])')?.focus();
}));
document.querySelectorAll('dialog').forEach(dialog => {
  dialog.querySelectorAll('[data-close]').forEach(button => button.addEventListener('click', () => dialog.close()));
  dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
});
document.querySelectorAll('[data-toggle]').forEach(button => button.addEventListener('click', () => {
  const panel = document.getElementById(button.dataset.toggle);
  panel.hidden = !panel.hidden;
  document.querySelectorAll(`[data-toggle="${button.dataset.toggle}"][aria-expanded]`).forEach(b => b.setAttribute('aria-expanded', String(!panel.hidden)));
  if (!panel.hidden) panel.querySelector('input:not([type=hidden])')?.focus();
}));
</script>
@endsection
