<ul class="list">
@foreach ($posts as $post)
  <li>
    <span class="pf {{ $post->channel->platform }}">{{ $post->channel->platformName() }}</span>
    <div class="grow">
      <a class="t" href="{{ route('posts.edit', $post) }}">{{ $post->title }}</a>
      <div class="muted">{{ $post->channel->name }} · {{ \App\Models\Post::TYPES[$post->type] }} · {{ ($post->published_at ?? $post->scheduled_at)->format('d/m/Y h:i A') }}@if ($post->status === 'uploading') · {{ $post->progress }}%@endif</div>
      @if ($post->error && $post->status !== 'published')<div class="muted" style="color:var(--bad)">{{ $post->error }}</div>@endif
      @if ($post->followup_error)<div class="muted" style="color:var(--bad);white-space:pre-line">{{ $post->followup_error }}</div>
      @elseif ($post->followups && in_array('pending', $post->followups))<div class="muted">বাকি: {{ implode(', ', array_intersect_key(\App\Models\Post::FOLLOWUPS, array_filter($post->followups, fn ($s) => $s === 'pending'))) }}</div>@endif
    </div>
    <span class="st {{ $post->status }}">{{ $post->label() }}</span>
    @if ($post->external_url)<a href="{{ $post->external_url }}" target="_blank" rel="noopener">দেখুন</a>@endif
  </li>
@endforeach
</ul>
