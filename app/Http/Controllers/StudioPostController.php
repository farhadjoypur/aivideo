<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Video;
use App\Services\PostComposer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Lets the PC schedule posts on the live site with the studio token: a content plan of
 * Facebook photo/text posts and videos at set times. Posts are created already approved.
 * Repeating a call changes nothing, so a plan can be sent again after a broken connection.
 */
class StudioPostController extends Controller
{
    public function channels()
    {
        return Channel::where('active', true)->orderBy('platform')->orderBy('name')
            ->get(['id', 'platform', 'name'])->toArray();
    }

    /** A Facebook text or photo post. Links in the text go to the first comment. */
    public function content(Request $request, PostComposer $composer)
    {
        $data = $request->validate([
            'channels' => 'required|array|min:1',
            'channels.*' => ['integer', 'distinct', Rule::exists('channels', 'id')->where('active', true)->where('platform', Channel::FACEBOOK)],
            'time' => 'required|date_format:Y-m-d\TH:i',
            'description' => 'required|string|max:20000',
            'images' => 'array|max:10',
            'images.*' => 'image|mimes:jpg,jpeg,png|max:10240',
            'image_captions' => 'array|max:10',
            'image_captions.*' => 'nullable|string|max:2000',
            'first_comment' => 'nullable|string|max:5000',
            'replace' => 'boolean',
        ]);
        $time = PostController::time($data['time'], 'API');
        $images = $request->file('images', []);
        $title = ContentController::titleFor(trim($data['description']), null);

        $ids = DB::transaction(fn () => Channel::findMany($data['channels'])->map(function (Channel $channel) use ($data, $time, $images, $title, $composer) {
            $existing = Post::where('channel_id', $channel->id)->whereNull('video_id')
                ->where('scheduled_at', $time)->where('title', $title)->first();
            // replace: a corrected version of a post that has not gone out yet.
            if ($existing && ($data['replace'] ?? false) && $existing->status === Post::SCHEDULED) {
                $existing->delete();
                $existing = null;
            }

            return ($existing ?? Post::create($composer->compose($channel, $data['description'], $data['first_comment'] ?? '', true) + [
                'channel_id' => $channel->id,
                'type' => $images ? 'photo' : 'text',
                'title' => $title,
                'is_ai' => false,
                'scheduled_at' => $time,
                'status' => Post::SCHEDULED,
                'images' => array_map(fn ($image) => $image->store('images', 'local'), $images) ?: null,
                'image_captions' => $images ? (array_slice($data['image_captions'] ?? [], 0, count($images)) ?: null) : null,
            ]))->id;
        })->all());

        return response()->json(['posts' => $ids]);
    }

    /** The cover picture, set on YouTube and Facebook after each later post of this video. */
    public function thumbnail(Request $request, Video $video)
    {
        $request->validate(['thumbnail' => 'required|image|mimes:jpg,jpeg,png|max:10240']);
        if ($video->thumbnail) {
            Storage::disk('local')->delete($video->thumbnail);
        }
        $video->update(['thumbnail' => $request->file('thumbnail')->store('thumbnails', 'local')]);

        return response()->json(['ok' => true]);
    }

    /** One video on the chosen channels; on Facebook a short portrait video becomes a Reel. */
    public function video(Request $request, Video $video, PostComposer $composer)
    {
        $data = $request->validate([
            'channels' => 'required|array|min:1',
            'channels.*' => ['integer', 'distinct', Rule::exists('channels', 'id')->where('active', true)],
            'time' => 'required|date_format:Y-m-d\TH:i',
            'description' => 'nullable|string|max:5000',
            'first_comment' => 'nullable|string|max:5000',
        ]);
        if ($video->status !== 'ready' || ! $video->fileExists()) {
            throw ValidationException::withMessages(['video' => 'ভিডিওটি প্রস্তুত নেই।']);
        }
        $time = PostController::time($data['time'], 'API');

        $ids = DB::transaction(fn () => Channel::findMany($data['channels'])->map(function (Channel $channel) use ($video, $data, $time, $composer) {
            if ($existing = $video->posts()->where('channel_id', $channel->id)->first()) {
                return $existing->id;
            }
            $facebook = $channel->platform === Channel::FACEBOOK;

            return Post::create($composer->compose($channel, $data['description'] ?? $video->description, $data['first_comment'] ?? '', true) + [
                'video_id' => $video->id,
                'channel_id' => $channel->id,
                'type' => $facebook && $video->fitsReel() ? 'reel' : 'video',
                'title' => $video->title,
                'tags' => $video->tags,
                'privacy' => 'public',
                'playlist_id' => $facebook ? null : $channel->default_playlist,
                'is_ai' => $video->is_ai,
                'scheduled_at' => $time,
                'status' => Post::SCHEDULED,
            ])->id;
        })->all());

        return response()->json(['posts' => $ids]);
    }
}
