<?php

namespace App\Publishing;

use App\Models\Channel;
use App\Models\Post;
use App\Services\FacebookClient;
use App\Services\GoogleClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The first comment, cover picture and playlist. They run after the upload and on their own:
 * trouble here never makes a live post look failed, and never publishes it again.
 */
class Followups
{
    private const YOUTUBE = 'https://www.googleapis.com/youtube/v3/';

    public function __construct(private GoogleClient $google, private FacebookClient $facebook) {}

    public function run(Post $post): void
    {
        $errors = [];
        $retry = null;
        foreach (array_keys(Post::FOLLOWUPS) as $step) {
            $status = $post->followups[$step] ?? null;
            if ($status === null || $status === 'done' || $status === 'failed') {
                continue;
            }
            // A comment needs a live post; before that only the cover and playlist can be set.
            if ($step === 'comment' && $post->status !== Post::PUBLISHED) {
                continue;
            }
            try {
                // "sending" left over from a killed run: it may have arrived, so do not repeat it.
                if ($status === 'sending') {
                    throw PublishException::fail('কমেন্টের উত্তর আসেনি। পোস্টে গিয়ে দেখুন কমেন্টটি আছে কি না।');
                }
                $this->$step($post);
                $this->mark($post, $step, 'done');
            } catch (PublishException $e) {
                $last = $post->followup_attempts + 1 >= config('autocaster.followup_attempts');
                if ($e->retryable && ! $last) {
                    $this->mark($post, $step, 'pending');
                    $retry = max($retry ?? 0, $e->retryAfterMinutes ?? min(30, 2 * ($post->followup_attempts + 1)));
                } else {
                    $this->mark($post, $step, 'failed');
                    $errors[] = Post::FOLLOWUPS[$step].': '.$e->getMessage();
                }
            } catch (ConnectionException) {
                $this->mark($post, $step, 'pending');
                $retry = max($retry ?? 0, 5);
            } catch (Throwable $e) {
                Log::error('Follow-up failed', ['post' => $post->id, 'step' => $step, 'exception' => $e]);
                $this->mark($post, $step, 'failed');
                $errors[] = Post::FOLLOWUPS[$step].': অপ্রত্যাশিত সমস্যা।';
            }
        }

        $post->followup_attempts = $retry ? $post->followup_attempts + 1 : $post->followup_attempts;
        $post->followup_at = $retry ? now()->addMinutes($retry) : null;
        if ($errors) {
            $post->followup_error = trim($post->followup_error."\n".implode("\n", $errors));
        }
    }

    private function mark(Post $post, string $step, string $status): void
    {
        $post->update(['followups' => array_merge($post->followups, [$step => $status])]);
    }

    private function comment(Post $post): void
    {
        $youtube = $post->channel->platform === Channel::YOUTUBE;
        if (! $youtube && $post->isVideo() && $post->published_at->gt(now()->subMinute())) {
            throw PublishException::retry('Facebook ভিডিওটি তৈরি করছে।', 1);
        }
        $this->mark($post, 'comment', 'sending');
        try {
            $youtube ? $this->youtubeComment($post) : $this->facebookComment($post);
        } catch (ConnectionException) {
            throw PublishException::fail('উত্তর আসেনি। পোস্টে গিয়ে দেখুন কমেন্টটি আছে কি না।');
        }
    }

    private function youtubeComment(Post $post): void
    {
        $this->youtubeCheck($this->youtube($post)->post(self::YOUTUBE.'commentThreads?part=snippet', [
            'snippet' => [
                'videoId' => $post->external_id,
                'topLevelComment' => ['snippet' => ['textOriginal' => $post->first_comment]],
            ],
        ]), repeatable: false);
    }

    private function facebookComment(Post $post): void
    {
        $token = $post->channel->credentials['page_token'];
        $send = fn (string $id) => Http::asForm()->timeout(60)->post($this->facebook->graph("$id/comments"), [
            'access_token' => $token,
            'message' => $post->first_comment,
        ]);

        $response = $send($post->external_id);
        // Some videos take comments only on the Page post that carries them.
        if ($post->isVideo() && (int) $response->json('error.code') === 100) {
            $postId = Http::timeout(30)->get($this->facebook->graph($post->external_id), [
                'fields' => 'post_id', 'access_token' => $token,
            ])->json('post_id');
            if ($postId) {
                $response = $send(str_contains($postId, '_') ? $postId : $post->channel->external_id.'_'.$postId);
            } elseif ($post->published_at->gt(now()->subHour())) {
                throw PublishException::retry('Facebook ভিডিওটি এখনো কমেন্টের জন্য তৈরি নয়।', 5);
            }
        }

        $code = (int) $response->json('error.code');
        if (FacebookClient::unclear($response)) {
            throw PublishException::fail('Facebook সমস্যা করেছে। পোস্টে গিয়ে দেখুন কমেন্টটি আছে কি না।');
        }
        if ($code === 10 || ($code >= 200 && $code < 300)) {
            throw PublishException::fail('কমেন্ট করার অনুমতি নেই। চ্যানেল পেজ থেকে Page আবার কানেক্ট করুন।');
        }
        if ($code === 368) {
            throw PublishException::fail('Facebook কমেন্টটি আটকে দিয়েছে। লিংক বা লেখা বদলে দেখুন।');
        }
        $this->facebook->check($response);
    }

    private function thumbnail(Post $post): void
    {
        $path = $post->video->thumbnail;
        if (! Storage::disk('local')->exists($path)) {
            throw PublishException::fail('ছবির ফাইলটি নেই।');
        }
        if ($post->channel->platform === Channel::FACEBOOK) {
            // Setting the same cover twice does no harm, so a retry after trouble is safe.
            $this->facebook->check(Http::timeout(120)
                ->attach('source', Storage::disk('local')->get($path), basename($path))
                ->post($this->facebook->graph($post->external_id.'/thumbnails'), [
                    'access_token' => $post->channel->credentials['page_token'],
                    'is_preferred' => 'true',
                ]));

            return;
        }
        // For Shorts YouTube asks to wait until processing is over.
        if ($post->video->isPortrait()) {
            $status = $this->youtubeCheck($this->youtube($post)->get(self::YOUTUBE.'videos', [
                'part' => 'processingDetails', 'id' => $post->external_id,
            ]))['items'][0]['processingDetails']['processingStatus'] ?? 'processing';
            if ($status === 'processing') {
                throw PublishException::retry('YouTube ভিডিওটি প্রসেস করছে।', 5);
            }
        }
        $this->youtubeCheck($this->youtube($post)
            ->withBody(Storage::disk('local')->get($path), Storage::disk('local')->mimeType($path))
            ->post('https://www.googleapis.com/upload/youtube/v3/thumbnails/set?uploadType=media&videoId='.urlencode($post->external_id)));
    }

    private function playlist(Post $post): void
    {
        $response = $this->youtube($post)->post(self::YOUTUBE.'playlistItems?part=snippet', [
            'snippet' => [
                'playlistId' => $post->playlist_id,
                'resourceId' => ['kind' => 'youtube#video', 'videoId' => $post->external_id],
            ],
        ]);
        if ($response->json('error.errors.0.reason') !== 'videoAlreadyInPlaylist') {
            $this->youtubeCheck($response);
        }
    }

    private function youtube(Post $post): PendingRequest
    {
        return Http::withToken($this->google->accessToken($post->channel))->timeout(60);
    }

    /** $repeatable is false for a comment: after an unclear answer, sending again could post it twice. */
    private function youtubeCheck(Response $response, bool $repeatable = true): array
    {
        if ($response->successful()) {
            return $response->json() ?? [];
        }
        $reason = $response->json('error.errors.0.reason');
        $message = strip_tags((string) ($response->json('error.message') ?? 'HTTP '.$response->status()));

        throw match (true) {
            $reason === 'quotaExceeded' => PublishException::retry("YouTube-এর দৈনিক সীমা শেষ: $message", 360),
            $reason === 'commentsDisabled' => PublishException::fail('এই ভিডিওতে কমেন্ট বন্ধ আছে।'),
            $reason === 'insufficientPermissions' || str_contains($message, 'insufficient authentication scopes') => PublishException::fail('অনুমতি কম আছে। চ্যানেল পেজ থেকে আবার কানেক্ট করুন।'),
            // Right after an upload YouTube may not know the video yet. These were rejected, so a repeat is safe.
            $response->status() === 404, $response->status() === 429, $reason === 'processingFailure' => PublishException::retry("YouTube: $message", 5),
            $response->serverError() && $repeatable => PublishException::retry("YouTube সাময়িক সমস্যা: $message", 5),
            $response->serverError() => PublishException::fail('YouTube সমস্যা করেছে। ভিডিওতে গিয়ে দেখুন কাজটি হয়েছে কি না।'),
            $response->status() === 403 => PublishException::fail("YouTube অনুমতি দেয়নি: $message (থাম্বনেইলের জন্য চ্যানেলের ফোন নম্বর যাচাই করা থাকতে হয়।)"),
            default => PublishException::fail("YouTube: $message"),
        };
    }
}
