@extends('layout')
@section('title', $post->title)
@section('body')
<div class="head"><h1>{{ $post->title }}</h1>@if ($post->video)<a href="{{ route('videos.show', $post->video) }}">ভিডিওতে যান</a>@endif</div>
<div class="card">
  <div class="row"><span class="pf {{ $post->channel->platform }}">{{ $post->channel->platformName() }}</span> <strong>{{ $post->channel->name }}</strong> <span class="muted">{{ \App\Models\Post::TYPES[$post->type] }}</span> <span class="st {{ $post->status }}">{{ $post->label() }}@if ($post->status === 'uploading') {{ $post->progress }}%@endif</span>
  @if ($post->external_url)<a href="{{ $post->external_url }}" target="_blank" rel="noopener">পোস্টটি দেখুন</a>@endif</div>
  <p>{{ $post->published_at ? 'পোস্ট হয়েছে' : 'নির্ধারিত সময়' }}: {{ ($post->published_at ?? $post->scheduled_at)->format('d/m/Y h:i A') }}</p>
  @if ($post->error && $post->status !== 'published')<div class="note bad">{{ $post->error }}@if ($post->next_attempt_at)<br>আবার চেষ্টা হবে {{ $post->next_attempt_at->format('h:i A') }}-এ।@endif</div>@endif
  <div class="row">
    @if (in_array($post->status, ['draft', 'failed']))<form method="post" action="{{ route('posts.approve', $post) }}">@csrf<button class="btn">{{ $post->status === 'draft' ? 'অনুমোদন দিন' : 'আবার চেষ্টা করুন' }}</button></form>@endif
    @if ($post->isEditable() && $post->scheduled_at->isFuture())<form method="post" action="{{ route('posts.now', $post) }}" onsubmit="return confirm('এখনই পোস্ট হবে। ঠিক আছে?')">@csrf<button class="btn alt">এখনই পোস্ট করুন</button></form>@endif
    @if ($post->canHold())<form method="post" action="{{ route('posts.hold', $post) }}">@csrf<button class="btn alt">থামিয়ে রাখুন</button></form>@endif
    @if (! in_array($post->status, \App\Models\Post::BUSY))<form method="post" action="{{ route('posts.destroy', $post) }}" onsubmit="return confirm('এই পোস্ট তালিকা থেকে মুছবেন?')">@csrf @method('delete')<button class="btn del">মুছুন</button></form>@endif
  </div>
  @if ($post->status === 'waiting')<p class="muted">ভিডিওটি YouTube-এ উঠে গেছে এবং ঠিক সময়ে নিজেই খুলবে। থামাতে চাইলে YouTube Studio থেকে থামান।</p>@endif
  @if ($post->followups)
  <p class="row" style="margin-top:.8rem">@foreach ($post->followups as $step => $state)<span class="st {{ ['done' => 'published', 'failed' => 'failed'][$state] ?? '' }}">{{ \App\Models\Post::FOLLOWUPS[$step] }}: {{ ['done' => 'হয়েছে', 'failed' => 'হয়নি'][$state] ?? 'অপেক্ষায়' }}</span>@endforeach</p>
  @endif
  @if ($post->first_comment && $post->commentProblem())<p class="muted">{{ $post->commentProblem() }}</p>@endif
  @if ($post->images)<div class="pics">@foreach ($post->images as $i => $image)<img src="{{ route('posts.image', [$post, $i]) }}" alt="ছবি {{ $i + 1 }}">@endforeach</div>@endif
  @if (! $post->isEditable() && $post->description)<p style="white-space:pre-line;margin-top:.8rem">{{ $post->description }}</p>@endif
</div>
@if ($post->followup_error)
<form class="card" method="post" action="{{ route('posts.followup', $post) }}">@csrf
  <h2>পোস্ট হয়েছে, এই কাজটি বাকি</h2><div class="note bad" style="white-space:pre-line">{{ $post->followup_error }}</div>
  @if (($post->followups['comment'] ?? '') === 'failed')<label class="f">কমেন্ট<textarea name="first_comment" maxlength="5000">{{ $post->first_comment }}</textarea></label>@endif
  <div class="row"><button class="btn" name="action" value="retry">আবার চেষ্টা করুন</button><button class="btn alt" name="action" value="ignore">দরকার নেই</button></div>
</form>
@endif
@if ($post->isEditable())
<form class="card" method="post" action="{{ route('posts.update', $post) }}">@csrf @method('put')
  <label class="f">তারিখ ও সময়<input type="datetime-local" name="scheduled_at" required value="{{ old('scheduled_at', $post->scheduled_at->format('Y-m-d\TH:i')) }}"></label>
  @if ($post->isVideo())<label class="f">টাইটেল<input name="title" maxlength="100" required value="{{ old('title', $post->title) }}"></label>@endif
  @if ($post->type === 'link')<label class="f">লিংক<input name="link" type="url" required value="{{ old('link', $post->link) }}"></label>@endif
  <label class="f">{{ $post->isVideo() ? 'বর্ণনা' : 'পোস্টের লেখা' }}<textarea name="description">{{ old('description', $post->description) }}</textarea></label>
  <label class="f">ট্যাগ<input name="tags" value="{{ old('tags', $post->tags) }}"></label>
  @include('comment-fields', ['comment' => $post->first_comment])
  @if ($post->channel->platform === 'youtube')
    @if ($post->channel->playlists)<label class="f">প্লেলিস্ট<select name="playlist_id"><option value="">কোনোটি নয়</option>@foreach ($post->channel->playlists as $list)<option value="{{ $list['id'] }}" @selected($post->playlist_id === $list['id'])>{{ $list['title'] }}</option>@endforeach</select></label>@endif
    <label class="f">কে দেখবে<select name="privacy">@foreach (['public' => 'সবাই', 'unlisted' => 'শুধু লিংক থাকলে', 'private' => 'শুধু আমি'] as $value => $label)<option value="{{ $value }}" @selected($post->privacy === $value)>{{ $label }}</option>@endforeach</select></label>
    <label class="check"><input type="checkbox" name="made_for_kids" value="1" @checked($post->made_for_kids)> শিশুদের জন্য তৈরি</label>
  @elseif ($post->isVideo())
    <label class="f">ধরন<select name="type"><option value="video">সাধারণ ভিডিও</option>@if ($post->video->fitsReel())<option value="reel" @selected($post->type === 'reel')>Reel</option>@endif</select></label>
  @endif
  @if ($post->isVideo())<label class="check"><input type="checkbox" name="is_ai" value="1" @checked($post->is_ai)> AI দিয়ে তৈরি</label>@endif
  <button class="btn">সেভ করুন</button>
</form>
@endif
@endsection
@section('script')@if (in_array($post->status, ['uploading', 'processing']))<script>setTimeout(() => location.reload(), 15000)</script>@endif @endsection
