<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Video;
use App\Publishing\FacebookPublisher;
use App\Publishing\Followups;
use App\Publishing\Publisher;
use App\Publishing\PublishException;
use App\Publishing\YouTubePublisher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** What cron runs every minute. Needs no queue worker, shell access or child process. */
class PostRunner
{
    private const BACKOFF_MINUTES = [2, 10, 30, 60];

    public function run(): int
    {
        Setting::put('cron_last_run', now()->toIso8601String());
        $this->failMissed();

        $deadline = microtime(true) + config('autocaster.publish_seconds');
        $done = [];
        // Comments first: they take a second, while a big upload can use up the whole run.
        $this->followUps($deadline);
        while (microtime(true) < $deadline && $post = $this->claim($done)) {
            $done[] = $post->id;
            $this->process($post, $deadline);
        }
        $this->followUps($deadline);
        $this->cleanOldFiles();

        return count($done);
    }

    private function followUps(float $deadline): void
    {
        while (microtime(true) < $deadline && $post = $this->claimFollowup()) {
            $this->followUp($post);
        }
    }

    /** Two overlapping cron runs can never hold the same post: only one UPDATE matches. */
    private function claim(array $skip): ?Post
    {
        $due = fn () => Post::query()
            ->whereIn('status', Post::RUNNING)
            // Videos start uploading early; everything else goes out exactly on time.
            ->where(fn ($q) => $q->where('scheduled_at', '<=', now())->orWhere(
                fn ($q) => $q->where('scheduled_at', '<=', now()->addMinutes(config('autocaster.early_minutes')))
                    ->whereIn('type', ['video', 'reel'])->where('privacy', 'public')
            ))
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('locked_until')->orWhere('locked_until', '<', now()));

        // Text, photos and videos that only need the publish call must not wait behind a long upload.
        $uploadsLast = "case when type in ('video', 'reel') and progress < 90 then 1 else 0 end";
        foreach ($due()->whereNotIn('id', $skip)->orderByRaw($uploadsLast)->orderBy('scheduled_at')->limit(20)->pluck('id') as $id) {
            if ($due()->whereKey($id)->update(['locked_until' => now()->addMinutes(10)])) {
                return Post::with(['video', 'channel'])->find($id);
            }
        }

        return null;
    }

    private function claimFollowup(): ?Post
    {
        $due = fn () => Post::query()
            ->whereIn('status', [Post::WAITING, Post::PUBLISHED])
            ->where('followup_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('locked_until')->orWhere('locked_until', '<', now()));

        foreach ($due()->orderBy('followup_at')->limit(20)->pluck('id') as $id) {
            if ($due()->whereKey($id)->update(['locked_until' => now()->addMinutes(10)])) {
                return Post::with(['video', 'channel'])->find($id);
            }
        }

        return null;
    }

    private function followUp(Post $post): void
    {
        $before = $post->followup_error;
        try {
            app(Followups::class)->run($post);
        } finally {
            $post->locked_until = null;
            $post->save();
        }
        if ($post->followup_error && $post->followup_error !== $before) {
            $this->notify($post, 'পোস্ট হয়েছে, কিন্তু একটি কাজ বাকি', $post->followup_error);
        }
    }

    private function process(Post $post, float $deadline): void
    {
        try {
            // A waiting video is already with YouTube and goes live whatever is set here.
            if (! $post->channel->active && $post->status !== Post::WAITING) {
                throw PublishException::fail('চ্যানেলটি বন্ধ করা আছে।');
            }
            if ($post->isVideo() && $post->status !== Post::WAITING && ! $post->video?->fileExists()) {
                throw PublishException::fail('ভিডিও ফাইলটি সার্ভারে নেই।');
            }
            if ($post->status === Post::SCHEDULED) {
                $post->update(['status' => Post::UPLOADING]);
            }
            $post->next_attempt_at = null;
            app($post->channel->platform === Channel::YOUTUBE ? YouTubePublisher::class : FacebookPublisher::class)
                ->advance($post, $deadline);

            if ($post->status === Post::PROCESSING) {
                if ($post->scheduled_at->lt(now()->subHours(config('autocaster.missed_after_hours')))) {
                    throw PublishException::fail('প্ল্যাটফর্ম অনেকক্ষণ ধরে ভিডিওটি প্রসেস করছে। Page-এ গিয়ে দেখে নিন।');
                }
                $post->next_attempt_at = now()->addMinute();
            }
        } catch (PublishException $e) {
            $this->handle($post, $e);
        } catch (ConnectionException) {
            $this->handle($post, PublishException::retry('সংযোগ বিচ্ছিন্ন হয়েছে।'));
        } catch (Throwable $e) {
            Log::error('Post failed unexpectedly', ['post' => $post->id, 'exception' => $e]);
            $this->handle($post, PublishException::retry('অপ্রত্যাশিত সমস্যা: '.class_basename($e)));
        } finally {
            $post->locked_until = null;
            $post->save();
        }
    }

    private function handle(Post $post, PublishException $e): void
    {
        $post->error = $e->getMessage();
        $post->attempts++;
        if ($e->channelBroken) {
            $post->channel->update(['last_error' => $e->getMessage()]);
        }
        if ($e->restartUpload) {
            $post->fill(['upload_state' => null, 'progress' => 0, 'external_id' => null, 'external_url' => null,
                'followups' => null, 'followup_at' => null]);
        }

        if ($e->retryable && $post->attempts < config('autocaster.max_attempts')) {
            $post->next_attempt_at = now()->addMinutes(
                $e->retryAfterMinutes ?? self::BACKOFF_MINUTES[min($post->attempts, count(self::BACKOFF_MINUTES)) - 1]
            );

            return;
        }
        $this->fail($post);
    }

    private function fail(Post $post): void
    {
        $post->status = Post::FAILED;
        $post->next_attempt_at = null;
        $post->save();

        $this->notify($post, 'পোস্ট ফেল করেছে', $post->error);
    }

    private function notify(Post $post, string $subject, string $reason): void
    {
        if (! $to = Setting::get('notify_email')) {
            return;
        }
        try {
            Mail::raw(
                "$subject: \"{$post->title}\"\nচ্যানেল: {$post->channel->name} ({$post->channel->platformName()})\nকারণ: $reason\n\n".route('posts.edit', $post),
                fn ($mail) => $mail->to($to)->subject("AI ভিডিও: $subject"),
            );
        } catch (Throwable $e) {
            Log::warning('Mail not sent', ['exception' => $e->getMessage()]);
        }
    }

    /** After a long outage, old posts should not all go out at once at the wrong time. */
    private function failMissed(): void
    {
        Post::with('channel')->where('status', Post::SCHEDULED)->whereNull('next_attempt_at')
            ->where('scheduled_at', '<', now()->subHours(config('autocaster.missed_after_hours')))
            ->get()->each(function (Post $post) {
                $post->error = 'নির্ধারিত সময়ে ক্রন চলেনি, তাই পোস্ট হয়নি। নতুন সময় দিন।';
                $this->fail($post);
            });
    }

    /** Frees hosting disk space once every post of a video has been live for the chosen number of days. */
    private function cleanOldFiles(): void
    {
        // Uploads the browser never finished.
        Video::where('status', 'uploading')->where('updated_at', '<', now()->subDays(2))
            ->limit(20)->get()->each(function (Video $video) {
                $video->deleteFile();
                $video->delete();
            });

        $days = (int) Setting::get('keep_days', '0');
        if ($days < 1) {
            return;
        }
        Post::where('status', Post::PUBLISHED)->whereNotNull('images')->where('published_at', '<', now()->subDays($days))
            ->limit(20)->get()->each(function (Post $post) {
                Storage::disk('local')->delete($post->images);
                $post->update(['images' => null]);
            });
        Video::whereNotNull('path')->where('status', 'ready')
            ->whereHas('posts')
            ->whereDoesntHave('posts', fn ($q) => $q->where(
                fn ($q) => $q->where('status', '!=', Post::PUBLISHED)->orWhere('published_at', '>', now()->subDays($days))
            ))
            ->limit(20)->get()->each(function (Video $video) {
                $video->deleteFile();
                $video->update(['path' => null]);
            });
    }
}
