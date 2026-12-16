<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
<title>@yield('title') – AI ভিডিও</title>
<link rel="stylesheet" href="{{ asset('app.css') }}?v={{ filemtime(public_path('app.css')) }}">
</head>
<body>
@auth
<header class="top"><div>
  <a class="logo" href="{{ route('dashboard') }}">AI ভিডিও</a>
  @foreach (array_filter(['dashboard' => 'হোম', 'videos.index' => 'ভিডিও', 'compose' => 'নতুন পোস্ট', 'bulk' => 'একসাথে শিডিউল', 'posts.index' => 'ক্যালেন্ডার', 'studio.index' => config('autocaster.studio.enabled') ? 'AI স্টুডিও' : null, 'channels.index' => 'চ্যানেল', 'settings' => 'সেটিংস']) as $name => $label)
    <a class="nav" href="{{ route($name) }}" @if(request()->routeIs(explode('.', $name)[0].'*')) aria-current="page" @endif>{{ $label }}</a>
  @endforeach
  <form method="post" action="{{ route('logout') }}">@csrf<button>লগ আউট</button></form>
</div></header>
@endauth
<main>
  @if (session('ok'))<div class="note" role="status">{{ session('ok') }}</div>@endif
  @if ($errors->any())<div class="note bad" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  @yield('body')
</main>
<script src="{{ asset('app.js') }}?v={{ filemtime(public_path('app.js')) }}"></script>
@yield('script')
</body>
</html>
