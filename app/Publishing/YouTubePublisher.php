<?php

namespace App\Publishing;

use App\Models\Post;
use App\Services\GoogleClient;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Resumable upload: one short PUT per chunk, so a killed cron run loses at most one chunk. */
class YouTubePublisher implements Publisher
{
    /** Google requires a multiple of 256 KB. */
    public const CHUNK = 8 * 1024 * 1024;

    public function __construct(private GoogleClient $google) {}

    public function advance(Post $post, float $deadline): void
    {
        if ($post->status === Post::WAITING) {
            $this->confirm($post);

            return;
        }

        $path = $post->video->absolutePath();
        $size = filesize($path);

        if (! $post->state('session')) {
            $this->start($post, $size);
            $offset = 0;
        } else {
            // Ask Google how much arrived instead of trusting our own count. If the last answer
            // was lost after the final chunk, this returns the finished video, not a duplicate.
            $status = $this->put($post, '', "bytes */$size");
            if ($this->finished($post, $status)) {
                return;
            }
            $offset = $this->received($status);
        }

        $file = fopen($path, 'rb');
        try {
            while (true) {
                $post->update([
                    'progress' => min(99, (int) floor($offset * 100 / $size)),
                    'locked_until' => now()->addMinutes(10),
                ]);
                if (microtime(true) >= $deadline) {
                    return;
                }
                fseek($file, $offset);
                $chunk = fread($file, self::CHUNK);
                $last = $offset + strlen($chunk) - 1;
                $response = $this->put($post, $chunk, "bytes $offset-$last/$size");
                if ($this->finished($post, $response)) {
                    return;
                }
                $next = $this->received($response);
                if ($next <= $offset) {
                    throw PublishException::retry('YouTube আপলোড এগোচ্ছে না।');
                }
                $offset = $next;
                $post->attempts = 0;
            }
        } finally {
            fclose($file);
        }
    }

    /** The publish time given at upload has passed: check that YouTube really made it public. */
    private function confirm(Post $post): void
    {
        $response = Http::withToken($this->google->accessToken($post->channel))->timeout(30)
            ->get('https://www.googleapis.com/youtube/v3/videos', ['part' => 'status', 'id' => $post->external_id]);
        if (! $response->successful()) {
            throw $this->error($response);
        }
        $status = $response->json('items.0.status');
        if (! $status || in_array($status['uploadStatus'] ?? '', ['rejected', 'failed', 'deleted'], true)) {
            $reason = $status['rejectionReason'] ?? $status['failureReason'] ?? 'ভিডিওটি পাওয়া যায়নি';
            throw PublishException::fail("YouTube ভিডিওটি রাখেনি ($reason)।", discardUpload: true);
        }
        if ($status['privacyStatus'] === 'public') {
            $post->markPublished($post->external_id, $post->external_url);
        } elseif ($post->scheduled_at->lt(now()->subHour())) {
            throw PublishException::fail('নির্ধারিত সময়ে ভিডিওটি সবার জন্য খোলেনি। YouTube Studio-তে গিয়ে দেখুন।');
        } else {
            $post->next_attempt_at = now()->addMinutes(2);
        }
    }

    private function start(Post $post, int $size): void
    {
        // A video sent early stays private until YouTube itself opens it at the exact time.
        $ahead = $post->privacy === 'public' && $post->scheduled_at->gt(now()->addMinutes(2));
        $response = Http::withToken($this->google->accessToken($post->channel))
            ->timeout(60)
            ->withHeaders([
                'X-Upload-Content-Length' => (string) $size,
                'X-Upload-Content-Type' => 'video/*',
            ])
            ->post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', [
                'snippet' => array_filter([
                    'title' => $post->title,
                    'description' => (string) $post->description,
                    'tags' => array_values(array_filter(array_map('trim', explode(',', (string) $post->tags)))),
                    'categoryId' => '22',
                ]),
                'status' => ($ahead ? ['publishAt' => $post->scheduled_at->toIso8601String()] : []) + [
                    'privacyStatus' => $ahead ? 'private' : $post->privacy,
                    'selfDeclaredMadeForKids' => $post->made_for_kids,
                    'containsSyntheticMedia' => $post->is_ai,
                ],
            ]);

        if (! $response->successful() || ! $response->header('Location')) {
            throw $this->error($response);
        }
        $post->putState(['session' => $response->header('Location'), 'ahead' => $ahead]);
    }

    private function put(Post $post, string $body, string $range): Response
    {
        return Http::withToken($this->google->accessToken($post->channel))
            ->timeout(300)
            ->withOptions(['allow_redirects' => false])
            ->withHeaders(['Content-Range' => $range, 'Content-Length' => (string) strlen($body)])
            ->withBody($body, 'video/*')
            ->put($post->state('session'));
    }

    private function finished(Post $post, Response $response): bool
    {
        if ($response->status() === 308) {
            return false;
        }
        if ($response->successful() && $response->json('id')) {
            $url = 'https://www.youtube.com/watch?v='.$response->json('id');
            $post->state('ahead')
                ? $post->markWaiting($response->json('id'), $url)
                : $post->markPublished($response->json('id'), $url);

            return true;
        }
        if (in_array($response->status(), [404, 410], true)) {
            throw PublishException::restart('YouTube আপলোড সেশনের মেয়াদ শেষ, নতুন করে শুরু হবে।');
        }

        throw $this->error($response);
    }

    /** "Range: bytes=0-999" means 1000 bytes are stored; no header means none. */
    private function received(Response $response): int
    {
        return preg_match('/-(\d+)$/', $response->header('Range'), $m) ? (int) $m[1] + 1 : 0;
    }

    private function error(Response $response): PublishException
    {
        $reason = $response->json('error.errors.0.reason');
        $message = strip_tags((string) ($response->json('error.message') ?? 'HTTP '.$response->status()));

        return match (true) {
            in_array($reason, ['quotaExceeded', 'dailyLimitExceeded', 'uploadLimitExceeded'], true) => PublishException::retry("YouTube-এর দৈনিক সীমা শেষ: $message", 360),
            $response->status() === 401 => PublishException::reconnect('YouTube অনুমতি কাজ করছে না। চ্যানেলটি আবার কানেক্ট করুন।'),
            $response->serverError(),
            $response->status() === 429,
            $reason === 'rateLimitExceeded' => PublishException::retry("YouTube সাময়িক সমস্যা: $message"),
            default => PublishException::fail("YouTube: $message"),
        };
    }
}
