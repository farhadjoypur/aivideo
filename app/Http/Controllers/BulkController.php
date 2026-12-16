<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Video;
use App\Services\PostComposer;
use App\Services\SlotFinder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Fills the free slots of each channel with many videos at once. */
class BulkController extends Controller
{
    public function show(SlotFinder $slots)
    {
        $channels = Channel::where('active', true)->orderBy('brand')->orderBy('name')->get();

        return view('bulk', [
            'videos' => Video::where('status', 'ready')->whereNotNull('path')->withCount('posts')
                ->orderBy('posts_count')->orderBy('id')->limit(100)->get(),
            'channels' => $channels,
            'slots' => $channels->mapWithKeys(fn (Channel $channel) => [$channel->id => $slots->next($channel)[0] ?? null]),
        ]);
    }

    public function store(Request $request, SlotFinder $slots, PostComposer $composer)
    {
        $data = $request->validate([
            'videos' => 'required|array|min:1|max:100',
            'videos.*' => ['integer', 'distinct', Rule::exists('videos', 'id')->where('status', 'ready')],
            'channels' => 'required|array|min:1',
            'channels.*' => ['integer', 'distinct', Rule::exists('channels', 'id')->where('active', true)],
            'first_comment' => 'nullable|string|max:5000',
        ], ['videos.required' => 'অন্তত একটি ভিডিও বেছে নিন।', 'channels.required' => 'অন্তত একটি চ্যানেল বেছে নিন।']);

        $videos = Video::with('posts')->findMany($data['videos'])->filter->fileExists()->sortBy('id');
        $count = DB::transaction(function () use ($request, $data, $videos, $slots, $composer) {
            $count = 0;
            foreach (Channel::findMany($data['channels']) as $channel) {
                $todo = $videos->reject(fn (Video $video) => $video->posts->contains('channel_id', $channel->id))->values();
                $times = $slots->next($channel, max(1, $todo->count()));
                if (count($times) < $todo->count()) {
                    throw ValidationException::withMessages(['channels' => $times
                        ? "\"{$channel->name}\"-এ এতগুলো ভিডিওর জন্য খালি সময় নেই।"
                        : "\"{$channel->name}\"-এর পোস্টের সময় ঠিক করা নেই। চ্যানেল পেজে সময় দিন।"]);
                }
                foreach ($todo as $i => $video) {
                    $facebook = $channel->platform === Channel::FACEBOOK;
                    Post::create($composer->compose($channel, $video->description, $data['first_comment'] ?? '', $request->boolean('move_links')) + [
                        'video_id' => $video->id,
                        'channel_id' => $channel->id,
                        'type' => $facebook && $video->fitsReel() ? 'reel' : 'video',
                        'title' => $video->title,
                        'tags' => $video->tags,
                        'privacy' => 'public',
                        'playlist_id' => $facebook ? null : $channel->default_playlist,
                        'is_ai' => $video->is_ai,
                        'scheduled_at' => $times[$i],
                        'status' => $request->input('action') === 'approve' ? Post::SCHEDULED : Post::DRAFT,
                    ]);
                    $count++;
                }
            }

            return $count;
        });

        return redirect()->route('posts.index')->with('ok', $count
            ? "$count টি পোস্ট খালি সময়গুলোতে বসানো হয়েছে।"
            : 'বেছে নেওয়া ভিডিওগুলো ওই চ্যানেলে আগেই আছে।');
    }
}
