<?php

namespace App\Publishing;

use App\Models\Post;
use App\Models\Setting;
use App\Services\FacebookClient;
use GuzzleHttp\Psr7\LimitStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class FacebookPublisher implements Publisher
{
    private const REELS_PER_DAY = 30;

    private const CHECK_PAGE = 'পোস্টটি Page-এ গেছে কি না আগে দেখে নিন; না গেলে আবার চেষ্টা করুন।';

    public function __construct(private FacebookClient $facebook) {}

    public function advance(Post $post, float $deadline): void
    {
        match ($post->type) {
            'reel' => $this->reel($post),
            'video' => $this->video($post),
            'photo' => $this->photos($post),
            default => $this->publishOnce($post, $this->facebook->graph($post->channel->external_id.'/feed'), array_filter([
                'message' => $this->caption($post),
                'link' => $post->link,
            ])),
        };
    }

    /** The file is up early; the public step waits for the exact time. */
    private function tooEarly(Post $post): bool
    {
        if (! $post->scheduled_at->isFuture()) {
            return false;
        }
        $post->next_attempt_at = $post->scheduled_at;

        return true;
    }

    private function reel(Post $post): void
    {
        $page = $post->channel->external_id;
        $token = $post->channel->credentials['page_token'];
        $size = filesize($post->video->absolutePath());
        $status = [];

        if (! $post->state('video_id')) {
            $this->guardReelLimit($post);
            $start = $this->facebook->check(Http::timeout(60)->post($this->facebook->graph("$page/video_reels"), [
                'upload_phase' => 'start',
                'access_token' => $token,
            ]));
            $post->putState(['video_id' => $start['video_id']]);
        } else {
            $status = $this->status($post, $token);
        }

        // "finishing" is stored before the call, so a lost answer is settled by asking for the
        // status, never by publishing a second time.
        if ($post->state('finishing') && ($status['publishing_phase']['status'] ?? 'not_started') !== 'not_started') {
            $this->settle($post, $status);

            return;
        }
        // Facebook accepted the publish call earlier but has not begun; keep waiting.
        if ($post->status === Post::PROCESSING) {
            $this->settle($post, $status);

            return;
        }

        if (! $post->state('uploaded')) {
            // The documentation spells this field "bytes_transfered".
            $phase = $status['uploading_phase'] ?? [];
            $offset = (int) ($phase['bytes_transfered'] ?? $phase['bytes_transferred'] ?? 0);
            if ($offset < $size) {
                $this->facebook->check($this->send(
                    $post,
                    'https://rupload.facebook.com/video-upload/'.config('autocaster.graph_version').'/'.$post->state('video_id'),
                    ['Authorization' => "OAuth $token", 'offset' => (string) $offset, 'file_size' => (string) $size],
                    $offset,
                ));
            }
            $post->putState(['uploaded' => true]);
            $post->update(['progress' => 90]);
        }

        if ($this->tooEarly($post)) {
            return;
        }
        $post->putState(['finishing' => true]);
        $this->facebook->check(Http::asForm()->timeout(60)->post($this->facebook->graph("$page/video_reels"), [
            'access_token' => $token,
            'video_id' => $post->state('video_id'),
            'upload_phase' => 'finish',
            'video_state' => 'PUBLISHED',
            'title' => $post->title,
            'description' => $this->caption($post),
            'is_ai_generated' => $post->is_ai ? 'true' : 'false',
        ]));
        $post->update(['status' => Post::PROCESSING]);
    }

    private function settle(Post $post, array $status): void
    {
        foreach (['uploading_phase', 'processing_phase', 'publishing_phase'] as $phase) {
            if (($status[$phase]['status'] ?? null) === 'error') {
                $error = $status[$phase]['error']['message'] ?? $status[$phase]['errors'][0]['message'] ?? 'কারণ জানায়নি';
                throw PublishException::fail("Facebook Reel প্রসেস করতে পারেনি: $error", discardUpload: true);
            }
        }
        if (in_array($status['video_status'] ?? null, ['error', 'expired', 'upload_failed'], true)) {
            throw PublishException::fail('Facebook Reel প্রসেস করতে পারেনি ('.$status['video_status'].')।', discardUpload: true);
        }

        $publishing = $status['publishing_phase'] ?? [];
        $live = ($publishing['publish_status'] ?? null) === 'published'
            || in_array($publishing['status'] ?? null, ['complete', 'completed'], true);
        if ($live) {
            $post->markPublished($post->state('video_id'), 'https://www.facebook.com/reel/'.$post->state('video_id'));
        } else {
            $post->update(['status' => Post::PROCESSING]);
        }
    }

    private function status(Post $post, string $token): array
    {
        return $this->facebook->check(Http::timeout(30)->get($this->facebook->graph($post->state('video_id')), [
            'fields' => 'status',
            'access_token' => $token,
        ]))['status'] ?? [];
    }

    /** Normal video: upload to the app with the user token, then publish to the Page by handle. */
    private function video(Post $post): void
    {
        $this->guardUnclear($post);
        if (! $post->state('handle')) {
            $post->putState(['handle' => $this->uploadFile($post, $post->channel->credentials['user_token'])]);
            $post->update(['progress' => 90]);
        }
        if ($this->tooEarly($post)) {
            return;
        }
        $this->publishOnce(
            $post,
            'https://graph-video.facebook.com/'.config('autocaster.graph_version').'/'.$post->channel->external_id.'/videos',
            ['title' => $post->title, 'description' => $this->caption($post), 'fbuploader_video_file_chunk' => $post->state('handle')],
        );
    }

    /** One picture is a photo post; several are uploaded hidden and joined in one feed post. */
    private function photos(Post $post): void
    {
        $this->guardUnclear($post);
        $edge = $this->facebook->graph($post->channel->external_id.'/photos');
        $disk = Storage::disk('local');
        foreach ($post->images as $image) {
            if (! $disk->exists($image)) {
                throw PublishException::fail('ছবির ফাইল সার্ভারে নেই।');
            }
        }
        if (count($post->images) === 1) {
            $this->publishOnce($post, $edge, ['caption' => $this->caption($post)], $post->images[0]);

            return;
        }

        $ids = $post->state('photos', []);
        foreach ($post->images as $i => $image) {
            if (isset($ids[$image])) {
                continue;
            }
            // Each picture may carry its own text (with a link), shown when someone opens that picture.
            $caption = trim((string) ($post->image_captions[$i] ?? ''));
            $ids[$image] = $this->facebook->check(
                Http::timeout(120)->attach('source', $disk->get($image), basename($image))
                    ->post($edge, ['access_token' => $post->channel->credentials['page_token'], 'published' => 'false']
                        + ($caption !== '' ? ['caption' => $caption] : []))
            )['id'];
            $post->putState(['photos' => $ids]);
        }
        $params = ['message' => $this->caption($post)];
        foreach (array_values($ids) as $i => $id) {
            $params["attached_media[$i]"] = json_encode(['media_fbid' => $id]);
        }
        $this->publishOnce($post, $this->facebook->graph($post->channel->external_id.'/feed'), $params);
    }

    /**
     * The one call that makes a post public. Unlike a Reel there is no id to ask about afterwards,
     * so an unclear answer is left to the owner instead of risking a second post.
     */
    private function publishOnce(Post $post, string $url, array $params, ?string $image = null): void
    {
        $this->guardUnclear($post);
        $post->putState(['publishing' => true]);
        $request = Http::timeout(120);
        $request = $image
            ? $request->attach('source', Storage::disk('local')->get($image), basename($image))
            : $request->asForm();
        try {
            $response = $request->post($url, $params + ['access_token' => $post->channel->credentials['page_token']]);
        } catch (ConnectionException) {
            throw PublishException::fail('Facebook প্রকাশের উত্তর দেয়নি। '.self::CHECK_PAGE, discardUpload: true);
        }
        if (FacebookClient::unclear($response)) {
            throw PublishException::fail('Facebook প্রকাশের সময় সমস্যা করেছে। '.self::CHECK_PAGE, discardUpload: true);
        }
        $post->putState(['publishing' => false]);
        $data = $this->facebook->check($response);
        $id = $data['post_id'] ?? $data['id'];
        $post->markPublished($id, $post->isVideo() ? "https://www.facebook.com/watch/?v=$id" : "https://www.facebook.com/$id");
    }

    private function guardUnclear(Post $post): void
    {
        if ($post->state('publishing')) {
            throw PublishException::fail('আগেরবার প্রকাশের উত্তর আসেনি। '.self::CHECK_PAGE, discardUpload: true);
        }
    }

    private function uploadFile(Post $post, string $userToken): string
    {
        $path = $post->video->absolutePath();
        $headers = ['Authorization' => "OAuth $userToken"];
        $offset = 0;

        if (! $post->state('session')) {
            $query = http_build_query([
                'file_name' => basename($path),
                'file_length' => filesize($path),
                'file_type' => 'video/mp4',
                'access_token' => $userToken,
            ]);
            $start = $this->facebook->check(
                Http::timeout(60)->post($this->facebook->graph(Setting::get('facebook_app_id')."/uploads?$query"))
            );
            $post->putState(['session' => $start['id']]);
        } else {
            $offset = (int) ($this->facebook->check(
                Http::withHeaders($headers)->timeout(30)->get($this->facebook->graph($post->state('session')))
            )['file_offset'] ?? 0);
        }

        $done = $this->facebook->check($this->send(
            $post,
            $this->facebook->graph($post->state('session')),
            $headers + ['file_offset' => (string) $offset],
            $offset,
        ));

        return $done['h'] ?? throw PublishException::restart('Facebook আপলোড সম্পূর্ণ হয়নি, নতুন করে শুরু হবে।');
    }

    /** Streams the rest of the file from $offset without loading it into memory. */
    private function send(Post $post, string $url, array $headers, int $offset): Response
    {
        $post->update(['locked_until' => now()->addMinutes(20)]);
        $body = new LimitStream(Utils::streamFor(fopen($post->video->absolutePath(), 'rb')), -1, $offset);

        return Http::withHeaders($headers)->timeout(900)->withBody($body, 'application/octet-stream')->post($url);
    }

    private function guardReelLimit(Post $post): void
    {
        $recent = Post::where('channel_id', $post->channel_id)->where('type', 'reel')
            ->where('published_at', '>', now()->subDay())->count();
        if ($recent >= self::REELS_PER_DAY) {
            throw PublishException::retry('২৪ ঘণ্টায় ৩০টি Reel-এর সীমা পূর্ণ, ৬ ঘণ্টা পর আবার চেষ্টা হবে।', 360);
        }
    }

    private function caption(Post $post): string
    {
        $tags = collect(explode(',', (string) $post->tags))
            ->map(fn ($tag) => preg_replace('/[\s#]+/u', '', $tag))
            ->filter()->map(fn ($tag) => "#$tag")->implode(' ');

        return trim($post->description."\n\n".$tags);
    }
}
