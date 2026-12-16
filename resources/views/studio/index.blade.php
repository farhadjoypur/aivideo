@extends('layout')
@section('title', 'AI স্টুডিও')
@section('body')
<div class="head"><h1>AI স্টুডিও</h1></div>
@if (! $ffmpeg || ! $claude || ! $voice)
<div class="note warn"><strong>যা বাকি আছে</strong><ul>
  @if (! $ffmpeg)<li>FFmpeg ইনস্টল নেই, তাই ভিডিও তৈরি হবে না।</li>@endif
  @if (! $claude)<li>.env-এ <code>ANTHROPIC_API_KEY</code> নেই। ততক্ষণ নিজের স্ক্রিপ্ট লিখে কাজ করা যাবে।</li>@endif
  @if (! $voice)<li>.env-এ <code>ELEVENLABS_API_KEY</code> ও <code>ELEVENLABS_VOICE_ID</code> নেই, তাই ভয়েস হবে না।</li>@endif
</ul></div>
@endif
<div class="cols">
<form class="card" method="post" onsubmit="const b=this.querySelector('.btn');b.disabled=true;b.textContent='লেখা হচ্ছে, এক মিনিট লাগতে পারে'">@csrf
  <label class="f">ভিডিওর বিষয়<input name="topic" required maxlength="1000" value="{{ old('topic') }}" placeholder="যেমন: সকালে পানি খাওয়ার ৩টি উপকার"></label>
  <div class="row" style="align-items:start">
    <label class="f" style="flex:1">মাপ<select name="format"><option value="portrait">লম্বালম্বি (Shorts, Reel)</option><option value="landscape" @selected(old('format') === 'landscape')>আড়াআড়ি (YouTube)</option></select></label>
    <label class="f" style="flex:1">দৈর্ঘ্য<select name="seconds">@foreach ([30 => '৩০ সেকেন্ড', 60 => '১ মিনিট', 85 => 'দেড় মিনিটের কম', 180 => '৩ মিনিট'] as $value => $label)<option value="{{ $value }}" @selected(old('seconds', 60) == $value)>{{ $label }}</option>@endforeach</select></label>
    <label class="f" style="flex:1">ভাষা<select name="language"><option value="bn">বাংলা</option><option value="en" @selected(old('language') === 'en')>English</option></select></label>
  </div>
  <label class="f">বাড়তি নির্দেশনা<small>ঐচ্ছিক</small><input name="notes" maxlength="2000" value="{{ old('notes') }}"></label>
  <label class="f">নিজের স্ক্রিপ্ট<small>ঐচ্ছিক। লিখলে Claude ব্যবহার হবে না। ফাঁকা লাইন দিয়ে প্রতিটি দৃশ্য আলাদা করুন।</small><textarea name="own">{{ old('own') }}</textarea></label>
  <button class="btn">স্ক্রিপ্ট তৈরি করুন</button>
</form>
<section class="card"><h2>আগের প্রজেক্ট</h2>
  @if ($projects->isEmpty())<p class="muted">এখনো কিছু নেই।</p>@endif
  <ul class="list">@foreach ($projects as $project)<li><div class="grow"><a class="t" href="{{ route('studio.show', $project) }}">{{ $project->script['title'] }}</a></div><span class="st {{ $project->status === 'done' ? 'published' : 'draft' }}">{{ $project->status === 'done' ? 'তৈরি' : 'স্ক্রিপ্ট' }}</span></li>@endforeach</ul>
</section>
</div>
@endsection
