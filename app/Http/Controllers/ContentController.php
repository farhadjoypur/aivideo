<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Post;
use App\Services\PostComposer;
use App\Services\SlotFinder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Text, photo and link posts. Facebook only: YouTube's API publishes nothing but videos. */
class ContentController extends Controller
{
    public function create(SlotFinder $slots)
    {
        $channels = Channel::where('active', true)->where('platform', Channel::FACEBOOK)->orderBy('brand')->orderBy('name')->get();

        return view('compose', [
            'channels' => $channels,
            'slots' => $channels->mapWithKeys(fn (Channel $channel) => [$channel->id => $slots->next($channel)[0] ?? null]),
        ]);
    }

    public function store(Request $request, PostComposer $composer)
    {
        $data = $request->validate([
            'channels' => 'required|array|min:1',
            'channels.*' => ['integer', 'distinct', Rule::exists('channels', 'id')->where('active', true)->where('platform', Channel::FACEBOOK)],
            'time' => 'array',
            'description' => 'nullable|string|max:20000',
            'tags' => 'nullable|string|max:450',
            'link' => 'nullable|url:http,https|max:1000',
            'images' => 'array|max:10',
            'images.*' => 'image|mimes:jpg,jpeg,png,gif|max:10240',
            'first_comment' => 'nullable|string|max:5000',
        ], [
            'channels.required' => 'অন্তত একটি Page বেছে নিন।', 'link.*' => 'সঠিক লিংক দিন, যেমন https://example.com',
            'images.max' => 'একসাথে সর্বোচ্চ ১০টি ছবি দেওয়া যাবে।', 'images.*.*' => 'ছবি JPG, PNG বা GIF এবং ১০ MB-এর মধ্যে হতে হবে।',
        ]);
        $images = $request->file('images', []);
        $text = trim($data['description'] ?? '');
        $link = $data['link'] ?? null;
        if ($images && $link) {
            throw ValidationException::withMessages(['link' => 'ছবি ও লিংক কার্ড একসাথে যায় না। লিংকটি প্রথম কমেন্টে দিন।']);
        }
        if ($text === '' && ! $images && ! $link) {
            throw ValidationException::withMessages(['description' => 'লেখা, ছবি বা লিংক দিন।']);
        }

        $now = $request->input('action') === 'now';
        $posts = Channel::findMany($data['channels'])->map(fn (Channel $channel) => $composer->compose($channel, $text, $data['first_comment'] ?? '', $request->boolean('move_links')) + [
            'channel_id' => $channel->id,
            'type' => $images ? 'photo' : ($link ? 'link' : 'text'),
            'title' => self::titleFor($text, $link),
            'tags' => $data['tags'] ?? null,
            'link' => $link,
            'is_ai' => false,
            'scheduled_at' => $now ? now() : PostController::time($data['time'][$channel->id] ?? null, $channel->name),
            'status' => $now || $request->input('action') === 'approve' ? Post::SCHEDULED : Post::DRAFT,
        ]);

        DB::transaction(fn () => $posts->each(fn (array $post) => Post::create($post + [
            // Each post owns its copy, so deleting one leaves the others intact.
            'images' => array_map(fn ($image) => $image->store('images', 'local'), $images) ?: null,
        ])));

        return redirect()->route('posts.index')->with('ok', match (true) {
            $now => $posts->count().'টি পোস্ট এক মিনিটের মধ্যে যাবে।',
            $request->input('action') === 'approve' => $posts->count().'টি পোস্ট শিডিউল হয়েছে।',
            default => $posts->count().'টি পোস্ট ড্রাফট হিসেবে রাখা হয়েছে।',
        });
    }

    /** Only for our own lists; Facebook shows no title on these posts. */
    public static function titleFor(string $text, ?string $link): string
    {
        return Str::limit(strtok($text, "\n") ?: ($link ?: 'ছবি পোস্ট'), 90);
    }

    public function image(Post $post, int $index)
    {
        $path = $post->images[$index] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }
}
