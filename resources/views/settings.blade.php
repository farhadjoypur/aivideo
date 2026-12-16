@extends('layout')
@section('title', 'সেটিংস')
@section('body')
<div class="head"><h1>সেটিংস</h1></div>
@if (session('token'))<div class="note"><strong>স্টুডিও টোকেন:</strong> <code>{{ session('token') }}</code><br>এখনই কপি করে পিসির .env ফাইলে <code>STUDIO_SERVER_TOKEN</code>-এ দিন। এটি আর দেখানো হবে না।</div>@endif
@if ($pending)<div class="note warn">নতুন ভার্সনের জন্য ডাটাবেস আপডেট করতে হবে।<form method="post" action="{{ route('settings.upgrade') }}" style="margin-top:.5rem">@csrf<button class="btn">ডাটাবেস আপডেট করুন</button></form></div>@endif
<form method="post" action="{{ route('settings.update') }}">@csrf @method('put')
<section class="card"><h2>YouTube (Google Cloud)</h2>
  <p>Redirect URI: <code>{{ route('oauth.callback', 'google') }}</code></p><br>
  <label class="f">Client ID<input name="google_client_id" value="{{ old('google_client_id', $values['google_client_id']) }}" autocomplete="off"></label>
  <label class="f">Client Secret<small>{{ $saved['google_client_secret'] ? 'সেভ করা আছে। বদলাতে চাইলে নতুনটি লিখুন।' : 'এখনো দেওয়া হয়নি' }}</small><input name="google_client_secret" type="password" autocomplete="new-password"></label>
</section>
<section class="card"><h2>Facebook (Meta for Developers)</h2>
  <p>Redirect URI: <code>{{ route('oauth.callback', 'facebook') }}</code></p>
  <p>Privacy Policy URL: <code>{{ route('privacy') }}</code></p><br>
  <label class="f">App ID<input name="facebook_app_id" value="{{ old('facebook_app_id', $values['facebook_app_id']) }}" autocomplete="off"></label>
  <label class="f">App Secret<small>{{ $saved['facebook_app_secret'] ? 'সেভ করা আছে। বদলাতে চাইলে নতুনটি লিখুন।' : 'এখনো দেওয়া হয়নি' }}</small><input name="facebook_app_secret" type="password" autocomplete="new-password"></label>
  <label class="f">Login Configuration ID<small>শুধু "Facebook Login for Business" ব্যবহার করলে দিন</small><input name="facebook_config_id" value="{{ old('facebook_config_id', $values['facebook_config_id']) }}"></label>
</section>
<section class="card"><h2>অন্যান্য</h2>
  <label class="f">পোস্ট ফেল করলে এই ইমেইলে জানাবে<small>মেইল পাঠাতে সার্ভারের .env-এ MAIL সেটিংস লাগবে</small><input name="notify_email" type="email" value="{{ old('notify_email', $values['notify_email']) }}"></label>
  <label class="f">পোস্টের কত দিন পর ভিডিও ফাইল মুছবে<small>হোস্টিংয়ের জায়গা বাঁচাতে। ০ দিলে মুছবে না। YouTube ও Facebook-এর ভিডিও মুছবে না।</small><input name="keep_days" type="number" min="0" max="365" value="{{ old('keep_days', $values['keep_days'] ?? 0) }}"></label>
  <button class="btn">সেভ করুন</button>
</section>
</form>
<section class="card" id="cron"><h2>ক্রন জব</h2>
  <p>cPanel-এর Cron Jobs-এ প্রতি মিনিটে (<code>* * * * *</code>) এটি দিন:</p>
  <p><code>php {{ base_path('artisan') }} schedule:run >/dev/null 2>&1</code></p>
  <p class="muted">হোস্টিংয়ে PHP-এর পুরো পথ লাগতে পারে, যেমন <code>/usr/local/bin/php</code>। কমান্ড ক্রন না থাকলে প্রতি মিনিটে এই লিংক খুললেও চলবে, তবে লিংকটি গোপন রাখুন:</p>
  <p><code>{{ $cronUrl }}</code></p>
</section>
<section class="card"><h2>পিসির স্টুডিও সংযোগ</h2>
  <p class="muted">{{ $hasToken ? 'একটি টোকেন চালু আছে। নতুন বানালে আগেরটি বন্ধ হবে।' : 'পিসিতে বানানো ভিডিও সরাসরি এখানে পাঠাতে একটি টোকেন লাগবে।' }}</p>
  <form method="post" action="{{ route('settings.token') }}">@csrf<button class="btn alt">নতুন টোকেন বানান</button></form>
</section>
@endsection
