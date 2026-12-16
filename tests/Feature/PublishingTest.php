<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Video;
use App\Publishing\YouTubePublisher;
use App\Services\PostRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublishingTest extends TestCase
{
    use RefreshDatabase;

    private const SESSION = 'https://upload.example/session';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
        foreach (['google_client_id', 'google_client_secret', 'facebook_app_id', 'facebook_app_secret'] as $name) {
            Setting::put($name, '123456');
        }
    }

    private function makePost(string $platform, string $type = 'video', int $bytes = 1000, array $extra = []): Post
    {
        // A unique name: on Windows a recorded request may still hold the previous file open.
        $path = 'videos/'.uniqid().'.mp4';
        Storage::disk('local')->put($path, str_repeat('x', $bytes));
        $video = Video::create(['title' => 'v', 'path' => $path, 'size' => $bytes, 'duration' => 30, 'width' => 1080, 'height' => 1920, 'status' => 'ready']);
        $channel = Channel::create(['platform' => $platform, 'external_id' => '77', 'name' => 'c', 'credentials' => [
            'access_token' => 'at', 'access_expires' => time() + 3600, 'refresh_token' => 'rt', 'page_token' => 'pt', 'user_token' => 'ut',
        ]]);

        return Post::create($extra + [
            'video_id' => $video->id, 'channel_id' => $channel->id, 'type' => $type, 'title' => 'শিরোনাম',
            'description' => 'বর্ণনা', 'tags' => 'এক, দুই তিন', 'scheduled_at' => now()->subMinute(), 'status' => Post::SCHEDULED,
        ]);
    }

    private function tick(): int
    {
        return app(PostRunner::class)->run();
    }

    public function test_youtube_uploads_in_chunks_and_publishes(): void
    {
        $size = YouTubePublisher::CHUNK + 500;
        $post = $this->makePost('youtube', bytes: $size);
        Http::fake([
            'www.googleapis.com/*' => Http::response('', 200, ['Location' => self::SESSION]),
            'upload.example/*' => Http::sequence()
                ->push('', 308, ['Range' => 'bytes=0-'.(YouTubePublisher::CHUNK - 1)])
                ->push(['id' => 'abc'], 201),
        ]);

        $this->tick();

        $post->refresh();
        $this->assertSame([Post::PUBLISHED, 'abc', 100, null], [$post->status, $post->external_id, $post->progress, $post->locked_until]);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['status']['containsSyntheticMedia'] === true
            && $r['status']['privacyStatus'] === 'public' && $r['snippet']['tags'] === ['এক', 'দুই তিন']);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Content-Range', 'bytes '.YouTubePublisher::CHUNK.'-'.($size - 1)."/$size") && strlen($r->body()) === 500);
    }

    public function test_youtube_does_not_upload_twice_when_the_last_answer_was_lost(): void
    {
        $post = $this->makePost('youtube', extra: ['status' => Post::UPLOADING, 'upload_state' => ['session' => self::SESSION]]);
        Http::fake(['upload.example/*' => Http::response(['id' => 'abc'], 200)]);

        $this->tick();

        $this->assertSame(Post::PUBLISHED, $post->refresh()->status);
        Http::assertSentCount(1);
    }

    public function test_youtube_stops_at_the_deadline_and_continues_next_run(): void
    {
        config(['autocaster.publish_seconds' => 0.05]);
        $size = YouTubePublisher::CHUNK * 2;
        $post = $this->makePost('youtube', bytes: $size);
        Http::fake([
            'www.googleapis.com/*' => function () {
                usleep(80000);

                return Http::response('', 200, ['Location' => self::SESSION]);
            },
        ]);
        $this->tick();
        $post->refresh();
        $this->assertSame([Post::UPLOADING, null, 0], [$post->status, $post->locked_until, $post->attempts]);
        $this->assertSame(self::SESSION, $post->state('session'));
    }

    public function test_lost_session_starts_over(): void
    {
        $post = $this->makePost('youtube', extra: ['upload_state' => ['session' => self::SESSION]]);
        Http::fake(['upload.example/*' => Http::response('', 404)]);

        $this->tick();

        $post->refresh();
        $this->assertNull($post->upload_state);
        $this->assertTrue($post->next_attempt_at->isFuture());
        $this->assertNotSame(Post::FAILED, $post->status);
    }

    public function test_revoked_google_access_fails_and_flags_the_channel(): void
    {
        $post = $this->makePost('youtube');
        $post->channel->update(['credentials' => ['refresh_token' => 'rt']]);
        Http::fake(['oauth2.googleapis.com/*' => Http::response(['error' => 'invalid_grant'], 400)]);

        $this->tick();

        $this->assertSame(Post::FAILED, $post->refresh()->status);
        $this->assertNotNull($post->channel->refresh()->last_error);
    }

    public function test_gives_up_after_repeated_connection_errors(): void
    {
        $post = $this->makePost('youtube');
        Http::fake(fn () => throw new ConnectionException('down'));

        for ($i = 0; $i < 5; $i++) {
            $this->tick();
            $this->travel(2)->hours();
        }

        $this->assertSame([Post::FAILED, 5], [$post->refresh()->status, $post->attempts]);
    }

    public function test_reel_goes_through_start_upload_finish_and_status(): void
    {
        $post = $this->makePost('facebook', 'reel');
        Http::fake([
            'graph.facebook.com/*/77/video_reels' => Http::sequence()->push(['video_id' => '900', 'upload_url' => 'x'])->push(['success' => true]),
            'rupload.facebook.com/*' => Http::response(['success' => true]),
            'graph.facebook.com/*/900*' => Http::sequence()
                ->push(['status' => ['video_status' => 'processing', 'publishing_phase' => ['status' => 'not_started']]])
                ->push(['status' => ['video_status' => 'ready', 'publishing_phase' => ['status' => 'complete', 'publish_status' => 'published']]]),
        ]);

        $this->tick();
        $this->assertSame(Post::PROCESSING, $post->refresh()->status);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'rupload') && $r->header('offset') === ['0'] && $r->header('file_size') === ['1000']);
        Http::assertSent(fn (Request $r) => ($r['upload_phase'] ?? '') === 'finish' && $r['is_ai_generated'] === 'true' && str_contains($r['description'], '#দুইতিন'));

        $this->travel(2)->minutes();
        $this->tick();
        $this->assertSame(Post::PROCESSING, $post->refresh()->status);

        $this->travel(2)->minutes();
        $this->tick();
        $this->assertSame([Post::PUBLISHED, 'https://www.facebook.com/reel/900'], [$post->refresh()->status, $post->external_url]);
        $this->assertCount(2, Http::recorded(fn (Request $r) => str_contains($r->url(), 'video_reels')));
    }

    public function test_reel_upload_resumes_from_the_stored_offset(): void
    {
        $this->makePost('facebook', 'reel', extra: ['upload_state' => ['video_id' => '900']]);
        Http::fake([
            'graph.facebook.com/*/900*' => Http::response(['status' => ['uploading_phase' => ['status' => 'in_progress', 'bytes_transfered' => 400]]]),
            'rupload.facebook.com/*' => Http::response(['success' => true]),
            'graph.facebook.com/*/video_reels' => Http::response(['success' => true]),
        ]);

        $this->tick();

        Http::assertSent(fn (Request $r) => $r->header('offset') === ['400'] && strlen($r->body()) === 600);
    }

    public function test_normal_facebook_video(): void
    {
        $post = $this->makePost('facebook');
        Http::fake([
            'graph.facebook.com/*/123456/uploads*' => Http::response(['id' => 'upload:abc']),
            'graph.facebook.com/*/upload:abc' => Http::response(['h' => 'handle']),
            'graph-video.facebook.com/*' => Http::response(['id' => '55']),
        ]);

        $this->tick();

        $this->assertSame([Post::PUBLISHED, '55'], [$post->refresh()->status, $post->external_id]);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'graph-video') && $r['fbuploader_video_file_chunk'] === 'handle' && $r['access_token'] === 'pt');
    }

    public function test_unclear_facebook_answer_is_never_repeated_automatically(): void
    {
        $post = $this->makePost('facebook', extra: ['upload_state' => ['handle' => 'h']]);
        Http::fake(['graph-video.facebook.com/*' => Http::response('', 502)]);

        $this->tick();
        $this->travel(1)->hours();
        $this->tick();

        $this->assertSame(Post::FAILED, $post->refresh()->status);
        Http::assertSentCount(1);
    }

    public function test_drafts_future_and_locked_posts_are_left_alone(): void
    {
        Http::fake();
        $post = $this->makePost('youtube', extra: ['status' => Post::DRAFT]);
        $this->assertSame(0, $this->tick());
        $post->update(['status' => Post::SCHEDULED, 'scheduled_at' => now()->addHour()]);
        $this->assertSame(0, $this->tick());
        $post->update(['scheduled_at' => now()->subMinute(), 'locked_until' => now()->addMinutes(5)]);
        $this->assertSame(0, $this->tick());
        Http::assertNothingSent();
    }

    public function test_posts_missed_by_a_day_are_not_sent_late(): void
    {
        Http::fake();
        $post = $this->makePost('youtube', extra: ['scheduled_at' => now()->subHours(30)]);
        $this->tick();
        $this->assertSame(Post::FAILED, $post->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_old_files_are_removed_only_after_every_post_is_live(): void
    {
        Http::fake();
        Setting::put('keep_days', '3');
        $post = $this->makePost('youtube', extra: ['status' => Post::PUBLISHED, 'published_at' => now()->subDays(5)]);
        $second = $post->replicate()->fill(['status' => Post::DRAFT, 'published_at' => null]);
        $second->save();

        $this->tick();
        $this->assertTrue($post->video->refresh()->fileExists());

        $path = $post->video->path;
        $second->delete();
        $this->tick();
        $this->assertNull($post->video->refresh()->path);
        Storage::disk('local')->assertMissing($path);
    }
}
