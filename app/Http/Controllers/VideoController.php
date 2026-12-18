<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Video;
use App\Services\SlotFinder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    public function index(Request $request)
    {
        $channels = Channel::orderBy('platform')->orderBy('name')->get();
        $pick = (string) $request->query('channel', '');
        $ids = match (true) {
            $pick === '' || $pick === 'none' => null,
            str_starts_with($pick, 'c:') => $channels->filter(fn (Channel $channel) => $channel->clientName() === substr($pick, 2))->pluck('id'),
            default => $channels->where('id', (int) $pick)->pluck('id'),
        };

        return view('videos.index', [
            'videos' => Video::where('status', 'ready')->with('posts.channel')
                ->when($pick === 'none', fn ($q) => $q->doesntHave('posts'))
                ->when($ids !== null, fn ($q) => $q->whereHas('posts', fn ($p) => $p->whereIn('channel_id', $ids)))
                ->latest()->paginate(24)->withQueryString(),
            'channels' => $channels->groupBy(fn (Channel $channel) => $channel->clientName())->sortBy(fn ($list, $name) => [$name === Channel::NO_CLIENT ? 1 : 0, $name]),
            'pick' => $pick,
        ]);
    }

    public function show(Video $video, SlotFinder $slots)
    {
        abort_unless($video->status === 'ready', 404);

        $channels = Channel::where('active', true)->orderBy('brand')->orderBy('platform')->orderBy('name')->get();

        return view('videos.show', [
            'video' => $video,
            'posts' => $video->posts()->with('channel')->orderBy('scheduled_at')->get(),
            'channels' => $channels,
            'slots' => $channels->mapWithKeys(fn (Channel $channel) => [$channel->id => $slots->next($channel)[0] ?? null]),
        ]);
    }

    public function update(Request $request, Video $video)
    {
        $video->update(PostController::validateText($request) + ['is_ai' => $request->boolean('is_ai')]);

        return back()->with('ok', 'ভিডিওর তথ্য সেভ হয়েছে।');
    }

    /** The YouTube cover; an empty request removes it. */
    public function thumbnail(Request $request, Video $video)
    {
        $request->validate(['thumbnail' => 'nullable|image|mimes:jpg,jpeg,png|max:20480'], ['thumbnail.*' => 'JPG বা PNG ছবি দিন।']);
        if ($video->thumbnail) {
            Storage::disk('local')->delete($video->thumbnail);
        }
        $path = $request->file('thumbnail')?->store('thumbnails', 'local');
        $video->update(['thumbnail' => $path ?: null]);

        return back()->with('ok', $path ? 'থাম্বনেইল সেভ হয়েছে। এরপরের পোস্টগুলোতে যাবে।' : 'থাম্বনেইল বাদ দেওয়া হয়েছে।');
    }

    public function cover(Video $video)
    {
        abort_unless($video->thumbnail && Storage::disk('local')->exists($video->thumbnail), 404);

        return response()->file(Storage::disk('local')->path($video->thumbnail));
    }

    public function destroy(Video $video)
    {
        if ($video->posts()->whereIn('status', Post::BUSY)->exists()) {
            return back()->withErrors('ভিডিওটি এখন পোস্ট হচ্ছে, শেষ হলে মুছুন।');
        }
        $video->delete();

        return redirect()->route('videos.index')->with('ok', 'ভিডিও ও তার শিডিউল মুছে ফেলা হয়েছে।');
    }

    public function file(Video $video)
    {
        abort_unless($video->fileExists(), 404);

        return response()->file($video->absolutePath(), ['Content-Type' => 'video/mp4']);
    }
}
