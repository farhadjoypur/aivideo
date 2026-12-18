<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Video;
use App\Services\PostComposer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $month = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', (string) $request->query('month'))
            ? Carbon::createFromFormat('!Y-m', $request->query('month'))
            : now()->startOfMonth();
        $from = $month->copy()->startOfWeek(Carbon::SATURDAY);
        $to = $month->copy()->endOfMonth()->endOfWeek(Carbon::FRIDAY);

        $channels = Channel::orderBy('platform')->orderBy('name')->get();
        $client = (string) $request->query('client', '');
        $shown = $client === '' ? $channels : $channels->filter(fn (Channel $channel) => $channel->clientName() === $client);
        $channel = $shown->firstWhere('id', (int) $request->query('channel'));

        $posts = Post::with(['channel', 'video'])
            ->whereBetween('scheduled_at', [$from, $to])
            ->whereIn('channel_id', $channel ? [$channel->id] : $shown->pluck('id'))
            ->orderBy('scheduled_at')->get();

        return view('posts.index', [
            'month' => $month,
            'from' => $from,
            'to' => $to,
            'days' => $posts->groupBy(fn (Post $post) => $post->scheduled_at->toDateString()),
            'count' => $posts->where('scheduled_at', '>=', $month)->where('scheduled_at', '<', $month->copy()->addMonth())->countBy('status'),
            'channels' => $shown->groupBy(fn (Channel $channel) => $channel->clientName())->sortBy(fn ($list, $name) => [$name === Channel::NO_CLIENT ? 1 : 0, $name]),
            'clients' => Channel::sortClients($channels->map->clientName()),
            'client' => $client,
            'channel' => $channel,
            'filter' => array_filter(['client' => $client, 'channel' => $channel?->id]),
        ]);
    }

    /** One post per chosen channel, each with its own time. */
    public function store(Request $request, Video $video, PostComposer $composer)
    {
        $text = self::validateText($request);
        $data = $request->validate([
            'channels' => 'required|array|min:1',
            'channels.*' => ['integer', 'distinct', Rule::exists('channels', 'id')->where('active', true)],
            'time' => 'array',
            'type' => 'array',
            'playlist' => 'array',
            'playlist.*' => 'nullable|string|max:100',
            'privacy' => ['required', Rule::in(['public', 'unlisted', 'private'])],
            'first_comment' => 'nullable|string|max:5000',
        ], ['channels.required' => 'অন্তত একটি চ্যানেল বেছে নিন।']);

        if (! $video->fileExists()) {
            throw ValidationException::withMessages(['channels' => 'ভিডিও ফাইলটি আর সার্ভারে নেই।']);
        }

        $now = $request->input('action') === 'now';
        $posts = Channel::findMany($data['channels'])->map(function (Channel $channel) use ($request, $video, $text, $data, $composer, $now) {
            if ($video->posts()->where('channel_id', $channel->id)->exists()) {
                throw ValidationException::withMessages(['channels' => "\"{$channel->name}\"-এ এই ভিডিওর একটি পোস্ট আগেই আছে।"]);
            }
            $youtube = $channel->platform === Channel::YOUTUBE;

            return $composer->compose($channel, $text['description'] ?? '', $data['first_comment'] ?? '', $request->boolean('move_links')) + $text + [
                'video_id' => $video->id,
                'channel_id' => $channel->id,
                'type' => $this->type($channel, $video, $data['type'][$channel->id] ?? 'video'),
                'privacy' => $youtube ? $data['privacy'] : 'public',
                'playlist_id' => $youtube ? ($data['playlist'][$channel->id] ?? null) : null,
                'made_for_kids' => $youtube && $request->boolean('made_for_kids'),
                'is_ai' => $request->boolean('is_ai'),
                'scheduled_at' => $now ? now() : self::time($data['time'][$channel->id] ?? null, $channel->name),
                'status' => $now || $request->input('action') === 'approve' ? Post::SCHEDULED : Post::DRAFT,
            ];
        });
        DB::transaction(fn () => $posts->each(fn (array $post) => Post::create($post)));

        return back()->with('ok', match (true) {
            $now => $posts->count().'টি পোস্ট এক মিনিটের মধ্যে শুরু হবে।',
            $request->input('action') === 'approve' => $posts->count().'টি পোস্ট শিডিউল হয়েছে।',
            default => $posts->count().'টি পোস্ট ড্রাফট হিসেবে রাখা হয়েছে। অনুমোদন না দিলে পোস্ট হবে না।',
        });
    }

    public function edit(Post $post)
    {
        return view('posts.edit', ['post' => $post->load(['video', 'channel'])]);
    }

    public function update(Request $request, Post $post, PostComposer $composer)
    {
        $this->idle($post);
        $data = ($post->isVideo() ? self::validateText($request) : $request->validate([
            'description' => 'nullable|string|max:20000',
            'tags' => 'nullable|string|max:450',
        ])) + $request->validate([
            'privacy' => ['sometimes', Rule::in(['public', 'unlisted', 'private'])],
            'playlist_id' => 'nullable|string|max:100',
            'first_comment' => 'nullable|string|max:5000',
            'link' => [Rule::requiredIf($post->type === 'link'), 'nullable', 'url:http,https', 'max:1000'],
        ], ['link.*' => 'সঠিক লিংক দিন, যেমন https://example.com']);
        $data = $composer->finish($post->channel, trim((string) ($data['description'] ?? '')), trim((string) ($data['first_comment'] ?? '')), $request->boolean('move_links')) + $data;
        $data['scheduled_at'] = self::time($request->input('scheduled_at'), $post->channel->name, $post->scheduled_at);
        if ($post->isVideo()) {
            $data['type'] = $this->type($post->channel, $post->video, $request->input('type', $post->type));
            $data['is_ai'] = $request->boolean('is_ai');
            $data['made_for_kids'] = $request->boolean('made_for_kids');
        } else {
            if ($post->type === 'text' && $data['description'] === '') {
                throw ValidationException::withMessages(['description' => 'পোস্টের লেখা দিন।']);
            }
            $data['title'] = ContentController::titleFor($data['description'], $data['link'] ?? null);
        }
        $post->fill($data);

        // An upload already begun carries the old title, text, kind and publish time.
        if ($post->isDirty(['title', 'description', 'tags', 'privacy', 'type', 'is_ai', 'made_for_kids', 'scheduled_at', 'link'])) {
            $post->fill(['upload_state' => null, 'progress' => 0]);
        }
        $post->save();

        return back()->with('ok', 'পোস্ট সেভ হয়েছে।');
    }

    /** Approves a draft, or tries a failed post again. */
    public function approve(Post $post)
    {
        $this->idle($post);
        // Facebook drops pictures that were uploaded but not used within a day.
        $post->update(($post->type === 'photo' ? ['upload_state' => null] : []) + [
            'status' => Post::SCHEDULED,
            'scheduled_at' => $post->scheduled_at->isPast() ? now() : $post->scheduled_at,
            'attempts' => 0,
            'next_attempt_at' => null,
            'error' => null,
        ]);

        return back()->with('ok', $post->scheduled_at->isFuture()
            ? 'অনুমোদন হয়েছে। '.$post->scheduled_at->format('d/m/Y h:i A').'-এ পোস্ট হবে।'
            : 'সময় পার হয়ে গিয়েছিল, তাই পরের মিনিটেই পোস্ট শুরু হবে।');
    }

    public function now(Post $post)
    {
        $this->idle($post);
        // An early upload was given the old publish time.
        $fresh = $post->scheduled_at->isFuture() || $post->type === 'photo' ? ['upload_state' => null, 'progress' => 0] : [];
        $post->update($fresh + ['status' => Post::SCHEDULED, 'scheduled_at' => now(), 'attempts' => 0, 'next_attempt_at' => null, 'error' => null]);

        return back()->with('ok', 'এক মিনিটের মধ্যে পোস্ট শুরু হবে।');
    }

    public function hold(Post $post)
    {
        abort_unless($post->canHold(), 409, 'পোস্টটি এখন চলছে বা হয়ে গেছে, তাই থামানো যাবে না।');
        $post->update(['status' => Post::DRAFT, 'upload_state' => null, 'progress' => 0, 'next_attempt_at' => null]);

        return back()->with('ok', 'পোস্ট থামানো হয়েছে। আবার অনুমোদন দিলে চলবে।');
    }

    /** Tries the failed comment, cover or playlist again, or accepts that it stays undone. */
    public function followup(Request $request, Post $post)
    {
        abort_if($post->isLocked() || ! $post->followup_error, 409);
        if ($request->input('action') === 'ignore') {
            $post->update(['followup_error' => null]);

            return back()->with('ok', 'ঠিক আছে, এটি আর দেখানো হবে না।');
        }
        $data = $request->validate(['first_comment' => 'nullable|string|max:5000']);
        $comment = trim((string) ($data['first_comment'] ?? $post->first_comment));
        $steps = array_map(fn ($status) => $status === 'failed' ? 'pending' : $status, $post->followups ?? []);
        if ($comment === '') {
            unset($steps['comment']);
        }
        $post->update([
            'first_comment' => $comment, 'followups' => $steps, 'followup_at' => now(), 'followup_attempts' => 0, 'followup_error' => null,
        ]);

        return back()->with('ok', 'এক মিনিটের মধ্যে আবার চেষ্টা হবে।');
    }

    public function destroy(Post $post)
    {
        abort_if(in_array($post->status, Post::BUSY, true) || $post->isLocked(), 409, 'পোস্টটি এখন চলছে।');
        $post->delete();

        return ($post->video_id ? redirect()->route('videos.show', $post->video_id) : redirect()->route('posts.index'))->with('ok', $post->status === Post::PUBLISHED
            ? 'তালিকা থেকে মুছেছে। প্ল্যাটফর্মের ভিডিওটি আগের মতোই আছে।'
            : 'পোস্ট মুছে ফেলা হয়েছে।');
    }

    /** YouTube's limits are the stricter ones, so they apply to every video. */
    public static function validateText(Request $request): array
    {
        $noAngle = fn ($attribute, $value, $fail) => strpbrk((string) $value, '<>') === false ?: $fail('< বা > চিহ্ন YouTube নেয় না।');

        return $request->validate([
            'title' => ['required', 'string', 'max:100', $noAngle],
            'description' => ['nullable', 'string', $noAngle, fn ($a, $value, $fail) => strlen((string) $value) <= 5000
                ?: $fail('বর্ণনা বেশি বড়। YouTube ৫০০০ বাইট নেয়, বাংলায় প্রায় ১৬০০ অক্ষর।')],
            'tags' => ['nullable', 'string', 'max:450', $noAngle],
        ], ['title.required' => 'টাইটেল দিন।', 'title.max' => 'টাইটেল ১০০ অক্ষরের মধ্যে রাখুন।', 'tags.max' => 'ট্যাগ ৪৫০ অক্ষরের মধ্যে রাখুন।']);
    }

    private function idle(Post $post): void
    {
        abort_if(! $post->isEditable() || $post->isLocked(), 409, 'পোস্টটি এখন চলছে বা হয়ে গেছে, তাই বদলানো যাবে না।');
    }

    private function type(Channel $channel, Video $video, string $wanted): string
    {
        if ($channel->platform !== Channel::FACEBOOK || $wanted !== 'reel') {
            return 'video';
        }
        if (! $video->fitsReel()) {
            throw ValidationException::withMessages(['type' => 'Reel-এর জন্য ভিডিও লম্বালম্বি এবং ৩ থেকে ৯০ সেকেন্ডের হতে হবে।']);
        }

        return 'reel';
    }

    public static function time(?string $value, string $channel, ?Carbon $current = null): Carbon
    {
        $time = $value ? rescue(fn () => Carbon::createFromFormat('!Y-m-d\TH:i', $value), null, false) : null;
        if (! $time) {
            throw ValidationException::withMessages(['time' => "\"$channel\"-এর তারিখ ও সময় দিন।"]);
        }
        $unchanged = $current && $current->format('Y-m-d H:i') === $time->format('Y-m-d H:i');
        if (! $unchanged && $time->lt(now()->subMinutes(5))) {
            throw ValidationException::withMessages(['time' => "\"$channel\"-এর সময় পার হয়ে গেছে।"]);
        }

        return $time;
    }
}
