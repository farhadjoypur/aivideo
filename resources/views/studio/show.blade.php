@extends('layout')
@section('title', $script['title'])
@section('body')
<div class="head"><h1>{{ $script['title'] }}</h1><a href="{{ route('studio.index') }}">সব প্রজেক্ট</a></div>
@if ($project->video)<div class="note">ভিডিও তৈরি আছে। <a href="{{ route('videos.show', $project->video) }}">ভিডিওটি দেখুন</a></div>@endif
<section class="card" id="render">
  <p>আগে স্ক্রিপ্ট পড়ে নিন, কারণ ভয়েস বানাতে ElevenLabs ক্রেডিট খরচ হয়। না বদলানো অংশের ভয়েস দ্বিতীয়বার বানানো হয় না।</p>
  <button class="btn" id="go">ভিডিও তৈরি করুন</button>
  <p id="msg" aria-live="polite"></p><progress id="bar" value="0" hidden></progress>
</section>
<form class="card" id="form" method="post" action="{{ route('studio.update', $project) }}" enctype="multipart/form-data">@csrf @method('put')
  <label class="f">টাইটেল<input name="title" maxlength="100" required value="{{ old('title', $script['title']) }}"></label>
  <label class="f">বর্ণনা<textarea name="description" style="min-height:5rem">{{ old('description', $script['description']) }}</textarea></label>
  <label class="f">ট্যাগ<input name="tags" value="{{ old('tags', implode(', ', $script['tags'])) }}"></label>
  <h2>দৃশ্য</h2><p class="muted">ছবি না দিলে রঙিন পটভূমি হবে। কোনো দৃশ্য বাদ দিতে তার কথা মুছে দিন।</p>
  @foreach ($script['scenes'] as $i => $scene)
  <div class="scene">
    <label class="f">{{ $i + 1 }}. স্ক্রিনের লেখা<input name="scenes[{{ $i }}][heading]" maxlength="80" value="{{ $scene['heading'] ?? '' }}"></label>
    <label class="f">যা বলা হবে<textarea name="scenes[{{ $i }}][narration]" style="min-height:4.5rem">{{ $scene['narration'] }}</textarea></label>
    <label class="f">ছবি<small>{{ ! empty($scene['image']) ? 'একটি ছবি দেওয়া আছে। নতুন দিলে বদলে যাবে।' : 'JPG, PNG বা WebP' }}</small><input type="file" name="scenes[{{ $i }}][file]" accept="image/jpeg,image/png,image/webp"></label>
    @if (! empty($scene['image']))<label><input type="checkbox" name="scenes[{{ $i }}][drop]" value="1"> ছবিটি বাদ দিন</label>@endif
  </div>
  @endforeach
  <button class="btn alt">স্ক্রিপ্ট সেভ করুন</button>
</form>
<form method="post" action="{{ route('studio.destroy', $project) }}" onsubmit="return confirm('স্ক্রিপ্ট, ভয়েস ও ছবি মুছে যাবে। মুছবেন?')">@csrf @method('delete')<button class="btn del">প্রজেক্ট মুছুন</button></form>
@endsection
@section('script')
<script>
(() => {
  const total = {{ count($script['scenes']) }};
  const base = @json(route('studio.show', $project));
  const go = document.getElementById('go'), msg = document.getElementById('msg'), bar = document.getElementById('bar'), form = document.getElementById('form');
  let dirty = false, busy = false;
  form.addEventListener('input', () => { dirty = true; msg.textContent = 'বদলানো স্ক্রিপ্ট আগে সেভ করুন।'; go.disabled = true; });
  form.addEventListener('submit', () => { dirty = false; });
  addEventListener('beforeunload', e => { if (dirty || busy) e.preventDefault(); });
  const post = async path => {
    const res = await fetch(base + path, { method: 'POST', headers: { 'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json' } });
    const json = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(json.message || 'সমস্যা হয়েছে (' + res.status + ')');
    return json;
  };
  go.onclick = async () => {
    go.disabled = busy = true; bar.hidden = false; msg.style.color = '';
    try {
      for (let i = 0; i < total; i++) {
        msg.textContent = `দৃশ্য ${i + 1} / ${total} তৈরি হচ্ছে`;
        await post('/scene/' + i);
        bar.value = (i + 1) / (total + 1);
      }
      msg.textContent = 'সব দৃশ্য জোড়া হচ্ছে';
      const done = await post('/finish');
      busy = false;
      location.href = done.url;
    } catch (error) {
      busy = false; go.disabled = false; msg.style.color = 'var(--bad)'; msg.textContent = error.message;
    }
  };
})();
</script>
@endsection
