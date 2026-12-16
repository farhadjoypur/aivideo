<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Video;
use App\Services\PostRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudioPostApiTest extends TestCase
{
    use RefreshDatabase;

    private Channel $page;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2026-12-16 12:00:00');
        Setting::put('studio_token_hash', hash('sha256', 'tok'));
        $this->page = Channel::create(['platform' => Channel::FACEBOOK, 'external_id' => '77', 'name' => 'Page', 'credentials' => ['page_token' => 'pt']]);
    }

    private function api(): static
    {
        return $this->withToken('tok')->withHeader('Accept', 'application/json');
    }

    public function test_needs_the_token(): void
    {
        $this->getJson('/api/studio/channels')->assertUnauthorized();
        $this->api()->getJson('/api/studio/channels')->assertOk()->assertJsonFragment(['name' => 'Page']);
    }

    public function test_photo_post_is_scheduled_once_with_link_in_comment(): void
    {
        $form = [
            'channels' => [$this->page->id], 'time' => '2026-12-17T20:00',
            'description' => "প্রথম লাইন\nদেখুন https://www.dodobazar.com",
            'images' => [UploadedFile::fake()->image('a.png', 1080, 1350)],
        ];
        $this->api()->post('/api/studio/posts', $form)->assertOk();
        $this->api()->post('/api/studio/posts', $form)->assertOk();

        $post = Post::sole();
        $this->assertSame(['photo', Post::SCHEDULED, 'প্রথম লাইন'], [$post->type, $post->status, $post->title]);
        $this->assertStringNotContainsString('https://', $post->description);
        $this->assertSame('https://www.dodobazar.com', $post->first_comment);
        Storage::disk('local')->assertExists($post->images[0]);
    }

    public function test_replace_swaps_a_scheduled_post_and_keeps_picture_captions(): void
    {
        $form = [
            'channels' => [$this->page->id], 'time' => '2026-12-17T13:00', 'description' => 'স্লাইডার',
            'images' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')],
        ];
        $this->api()->post('/api/studio/posts', $form)->assertOk();
        $old = Post::sole();
        $this->api()->post('/api/studio/posts', ['images' => [UploadedFile::fake()->image('c.png'), UploadedFile::fake()->image('d.png')]] + $form + ['image_captions' => ['', '১. ফোন https://x.test/1'], 'replace' => 1])->assertOk();

        $post = Post::sole();
        $this->assertNotSame($old->id, $post->id);
        $this->assertSame([null, '১. ফোন https://x.test/1'], $post->image_captions);
        Storage::disk('local')->assertMissing($old->images[0]);
    }

    public function test_past_time_is_refused(): void
    {
        $this->api()->post('/api/studio/posts', ['channels' => [$this->page->id], 'time' => '2026-12-15T20:00', 'description' => 'x'])
            ->assertUnprocessable();
    }

    public function test_thumbnail_is_stored_and_set_on_the_facebook_reel(): void
    {
        Storage::disk('local')->put('videos/t.mp4', 'x');
        $video = Video::create(['title' => 'v', 'path' => 'videos/t.mp4', 'size' => 1, 'width' => 1080, 'height' => 1920, 'duration' => 30, 'status' => 'ready']);
        $this->api()->post("/api/studio/videos/$video->id/thumbnail", ['thumbnail' => UploadedFile::fake()->image('c.png', 1080, 1920)])->assertOk();
        Storage::disk('local')->assertExists($video->refresh()->thumbnail);

        Http::preventStrayRequests();
        Http::fake(['*/v9/thumbnails' => Http::response(['success' => true])]);
        $post = Post::create(['video_id' => $video->id, 'channel_id' => $this->page->id, 'type' => 'reel', 'title' => 'v',
            'scheduled_at' => now(), 'status' => Post::PROCESSING]);
        $post->markPublished('v9', 'https://www.facebook.com/reel/v9');
        $this->assertSame(['thumbnail' => 'pending'], $post->refresh()->followups);

        app(PostRunner::class)->run();
        $this->assertSame(['thumbnail' => 'done'], $post->refresh()->followups);
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/v9/thumbnails') && $r->isMultipart()
            && collect($r->data())->contains(fn ($part) => $part['name'] === 'is_preferred' && $part['contents'] === 'true'));
    }

    public function test_portrait_video_becomes_a_reel_once(): void
    {
        Storage::disk('local')->put('videos/v.mp4', 'x');
        $video = Video::create(['title' => 'ভিডিও', 'description' => 'বর্ণনা', 'path' => 'videos/v.mp4', 'size' => 1,
            'width' => 1080, 'height' => 1920, 'duration' => 40, 'status' => 'ready']);
        $form = ['channels' => [$this->page->id], 'time' => '2026-12-18T20:00'];
        $this->api()->post("/api/studio/videos/$video->id/posts", $form)->assertOk();
        $this->api()->post("/api/studio/videos/$video->id/posts", $form)->assertOk();

        $post = Post::sole();
        $this->assertSame(['reel', 'ভিডিও', Post::SCHEDULED], [$post->type, $post->title, $post->status]);
        $this->assertSame('2026-12-18 20:00', $post->scheduled_at->format('Y-m-d H:i'));
    }
}
