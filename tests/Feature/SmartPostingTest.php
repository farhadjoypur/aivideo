<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Models\Video;
use App\Services\PostComposer;
use App\Services\PostRunner;
use App\Services\SlotFinder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmartPostingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
        $this->travelTo('2026-12-14 12:00:00');
        Setting::put('facebook_app_id', '123');
        $this->actingAs(User::create(['name' => 'a', 'email' => 'a@example.com', 'password' => 'long-password']));
    }

    private function channel(string $platform, array $extra = []): Channel
    {
        return Channel::create($extra + ['platform' => $platform, 'external_id' => '77', 'name' => $platform, 'credentials' => [
            'access_token' => 'at', 'access_expires' => time() + 999999999, 'page_token' => 'pt', 'user_token' => 'ut',
        ]]);
    }

    private function video(array $extra = []): Video
    {
        $path = 'videos/'.uniqid().'.mp4';
        Storage::disk('local')->put($path, str_repeat('x', 1000));

        return Video::create($extra + ['title' => 'v', 'path' => $path, 'size' => 1000, 'duration' => 30, 'width' => 1080, 'height' => 1920, 'status' => 'ready']);
    }

    private function makePost(Channel $channel, array $extra = []): Post
    {
        return Post::create($extra + ['channel_id' => $channel->id, 'type' => 'text', 'title' => 't', 'description' => 'লেখা', 'privacy' => 'public', 'scheduled_at' => now(), 'status' => Post::SCHEDULED]);
    }

    private function tick(): void
    {
        app(PostRunner::class)->run();
    }

    public function test_links_move_to_the_comment_only_on_facebook(): void
    {
        $composer = new PostComposer;
        $text = 'বিস্তারিত: https://example.com/a?b=1। আরও https://example.org/x.';
        $fb = $composer->compose($this->channel('facebook', ['footer' => 'ফোন ০১৭']), $text, '', true);
        $this->assertSame("বিস্তারিত: [লিংক প্রথম কমেন্টে]। আরও [লিংক প্রথম কমেন্টে].\n\nফোন ০১৭", $fb['description']);
        $this->assertSame("https://example.com/a?b=1\nhttps://example.org/x", $fb['first_comment']);

        $yt = $composer->compose($this->channel('youtube', ['default_comment' => 'সাবস্ক্রাইব করুন']), $text, '', true);
        $this->assertSame([$text, 'সাবস্ক্রাইব করুন'], [$yt['description'], $yt['first_comment']]);
    }

    public function test_text_post_then_first_comment_once(): void
    {
        $post = $this->makePost($this->channel('facebook'), ['first_comment' => 'https://example.com']);
        Http::fake(['*/77/feed' => Http::response(['id' => '77_5']), '*/77_5/comments' => Http::response(['id' => 'c1'])]);
        $this->tick();
        $this->tick();
        $post->refresh();
        $this->assertSame([Post::PUBLISHED, '77_5', ['comment' => 'done'], null], [$post->status, $post->external_id, $post->followups, $post->followup_at]);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'comments') && $r['message'] === 'https://example.com');
    }

    public function test_comment_with_a_lost_answer_is_not_repeated_until_asked(): void
    {
        $post = $this->makePost($this->channel('facebook'), ['first_comment' => 'c', 'status' => Post::PUBLISHED, 'external_id' => '77_5',
            'published_at' => now(), 'followups' => ['comment' => 'pending'], 'followup_at' => now()]);
        $sent = 0;
        Http::fake(function () use (&$sent) {
            $sent++;

            return $sent === 1 ? throw new ConnectionException('cut') : Http::response(['id' => 'c']);
        });
        $this->tick();
        $this->travel(1)->hours();
        $this->tick();
        $this->assertSame(1, $sent);
        $this->assertNotNull($post->refresh()->followup_error);
        $this->assertSame(Post::PUBLISHED, $post->status);
        $this->get('/')->assertSee($post->followup_error);
        $this->get("/posts/$post->id")->assertOk();

        $this->post("/posts/$post->id/followup", ['action' => 'retry', 'first_comment' => 'new'])->assertSessionHasNoErrors();
        $this->tick();
        $this->assertSame([['comment' => 'done'], null, 'new'], [$post->refresh()->followups, $post->followup_error, $post->first_comment]);
    }

    public function test_lost_answer_on_a_feed_post_never_posts_twice(): void
    {
        $post = $this->makePost($this->channel('facebook'));
        $sent = 0;
        Http::fake(function () use (&$sent) {
            $sent++;
            throw new ConnectionException('cut');
        });
        $this->tick();
        $this->travel(3)->hours();
        $this->tick();
        $this->assertSame([1, Post::FAILED], [$sent, $post->refresh()->status]);
    }

    public function test_photo_posts(): void
    {
        $channel = $this->channel('facebook');
        foreach (['a', 'b'] as $name) {
            Storage::disk('local')->put("images/$name.jpg", $name);
        }
        $one = $this->makePost($channel, ['type' => 'photo', 'images' => ['images/a.jpg']]);
        $two = $this->makePost($channel, ['type' => 'photo', 'images' => ['images/a.jpg', 'images/b.jpg'], 'image_captions' => ['', 'B https://x.test/b']]);
        Http::fake([
            '*/77/photos' => Http::sequence()->push(['id' => '1', 'post_id' => '77_1'])->push(['id' => '2'])->push(['id' => '3']),
            '*/77/feed' => Http::response(['id' => '77_2']),
        ]);
        $this->tick();
        $this->assertSame(['77_1', '77_2'], [$one->refresh()->external_id, $two->refresh()->external_id]);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'feed') && $r['attached_media[1]'] === '{"media_fbid":"3"}');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'photos') && $r->hasFile('caption', 'B https://x.test/b'));
        Http::assertSentCount(4);

        $two->delete();
        Storage::disk('local')->assertMissing('images/b.jpg');
    }

    public function test_youtube_goes_up_early_with_publish_time_then_comments_when_live(): void
    {
        Storage::disk('local')->put('thumbnails/t.jpg', 'img');
        $channel = $this->channel('youtube');
        $video = $this->video(['thumbnail' => 'thumbnails/t.jpg', 'width' => 1920, 'height' => 1080]);
        $post = $this->makePost($channel, ['type' => 'video', 'video_id' => $video->id, 'first_comment' => 'c', 'playlist_id' => 'PL1', 'scheduled_at' => now()->addMinutes(20)]);
        $privacy = 'private';
        Http::fake([
            '*/upload/youtube/v3/videos*' => Http::response('', 200, ['Location' => 'https://upload.example/s']),
            'upload.example/*' => Http::response(['id' => 'abc'], 201),
            '*/thumbnails/set*' => Http::response([]),
            '*/playlistItems*' => Http::response([]),
            '*/commentThreads*' => Http::response([]),
            '*/youtube/v3/videos*' => function () use (&$privacy) {
                return Http::response(['items' => [['status' => ['privacyStatus' => $privacy, 'uploadStatus' => 'processed']]]]);
            },
        ]);

        $this->tick();
        $post->refresh();
        $this->assertSame(Post::WAITING, $post->status);
        $this->assertSame(['thumbnail' => 'done', 'playlist' => 'done', 'comment' => 'pending'], $post->followups);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'upload/youtube/v3/videos')
            && $r['status']['privacyStatus'] === 'private' && $r['status']['publishAt'] === '2026-12-14T12:20:00+06:00');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'commentThreads'));
        $this->get("/posts/$post->id")->assertOk();

        $this->travelTo('2026-12-14 12:21:30');
        $this->tick();
        $this->assertSame(Post::WAITING, $post->refresh()->status);
        $privacy = 'public';
        $this->travelTo('2026-12-14 12:24:00');
        $this->tick();
        $this->assertSame([Post::PUBLISHED, 'done'], [$post->refresh()->status, $post->followups['comment']]);
        $this->assertCount(1, Http::recorded(fn (Request $r) => str_contains($r->url(), 'thumbnails')));
    }

    public function test_unlisted_youtube_video_is_not_sent_early(): void
    {
        Http::fake();
        $this->makePost($this->channel('youtube'), ['type' => 'video', 'video_id' => $this->video()->id, 'privacy' => 'unlisted', 'scheduled_at' => now()->addMinutes(20)]);
        $this->tick();
        Http::assertNothingSent();
    }

    public function test_facebook_reel_uploads_early_but_goes_public_on_time(): void
    {
        $channel = $this->channel('facebook');
        $reel = $this->makePost($channel, ['type' => 'reel', 'video_id' => $this->video()->id, 'scheduled_at' => now()->addMinutes(20), 'first_comment' => 'c']);
        $finished = false;
        Http::fake(function (Request $r) use (&$finished) {
            if (str_ends_with($r->url(), '/77/video_reels')) {
                if ($r['upload_phase'] === 'start') {
                    return Http::response(['video_id' => '900', 'upload_url' => 'https://rupload.facebook.com/x/900']);
                }
                $finished = true;

                return Http::response(['success' => true]);
            }
            if (str_contains($r->url(), '/900/comments')) {
                return Http::response(['id' => 'c']);
            }
            if (str_contains($r->url(), 'rupload.facebook.com')) {
                return Http::response(['success' => true]);
            }

            return Http::response(['status' => $finished ? ['video_status' => 'ready', 'publishing_phase' => ['status' => 'complete', 'publish_status' => 'published']] : []]);
        });
        $this->tick();
        $this->assertTrue($reel->refresh()->canHold());
        $this->travel(10)->minutes();
        $this->tick();
        $this->assertFalse($finished);

        $this->travelTo('2026-12-14 12:20:05');
        $this->tick();
        $this->assertTrue($finished);
        $this->travel(2)->minutes();
        $this->tick();
        $this->assertSame(Post::PUBLISHED, $reel->refresh()->status);
        $this->travel(5)->minutes();
        $this->tick();
        $this->assertSame(['comment' => 'done'], $reel->refresh()->followups);
    }

    public function test_hold_stops_an_early_upload(): void
    {
        $post = $this->makePost($this->channel('facebook'), ['type' => 'reel', 'video_id' => $this->video()->id, 'status' => Post::UPLOADING,
            'scheduled_at' => now()->addMinutes(20), 'upload_state' => ['video_id' => '1', 'uploaded' => true]]);
        $this->post("/posts/$post->id/hold")->assertSessionHasNoErrors();
        $this->assertSame([Post::DRAFT, null], [$post->refresh()->status, $post->upload_state]);
        $post->update(['status' => Post::WAITING]);
        $this->post("/posts/$post->id/hold")->assertStatus(409);
    }

    public function test_slots_skip_taken_times_and_days_off(): void
    {
        $channel = $this->channel('facebook', ['slot_times' => '10:00,20:00', 'slot_days' => '1,3']); // Mon, Wed
        $this->makePost($channel, ['scheduled_at' => '2026-12-16 10:10:00', 'status' => Post::DRAFT]);
        $slots = array_map(fn ($slot) => $slot->format('m-d H:i'), app(SlotFinder::class)->next($channel, 3));
        $this->assertSame(['12-14 20:00', '12-16 20:00', '12-21 10:00'], $slots);
    }

    public function test_bulk_schedule_fills_slots_and_skips_repeats(): void
    {
        $fb = $this->channel('facebook', ['slot_times' => '20:00', 'slot_days' => '0,1,2,3,4,5,6']);
        $yt = $this->channel('youtube');
        $videos = [$this->video(['description' => 'দেখুন https://example.com']), $this->video(['duration' => 300])];
        $form = ['videos' => array_column($videos, 'id'), 'channels' => [$fb->id], 'move_links' => 1, 'action' => 'approve'];

        $this->post('/bulk', ['channels' => [$fb->id, $yt->id]] + $form)->assertSessionHasErrors('channels');
        $this->assertSame(0, Post::count(), 'nothing is saved when one channel has no times');
        $this->post('/bulk', $form)->assertSessionHasNoErrors();
        $this->post('/bulk', $form)->assertSessionHasNoErrors();
        $posts = Post::orderBy('scheduled_at')->get();
        $this->assertSame(['12-14 20:00', '12-15 20:00'], $posts->map(fn ($p) => $p->scheduled_at->format('m-d H:i'))->all());
        $this->assertSame(['reel', 'video'], $posts->pluck('type')->all());
        $this->assertSame('https://example.com', $posts[0]->first_comment);
    }

    public function test_compose_edit_and_every_page(): void
    {
        $fb = $this->channel('facebook');
        $yt = $this->channel('youtube', ['playlists' => [['id' => 'PL1', 'title' => 'তালিকা']]]);
        $form = ['channels' => [$fb->id], 'action' => 'approve', 'move_links' => 1, 'time' => [$fb->id => '2026-12-15T10:00']];
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $image = fn () => UploadedFile::fake()->createWithContent('a.png', $png);

        $this->post('/compose', $form)->assertSessionHasErrors('description');
        $this->post('/compose', ['channels' => [$yt->id], 'description' => 'x'] + $form)->assertSessionHasErrors();
        $this->post('/compose', ['description' => 'x', 'images' => [$image()], 'link' => 'https://a.com'] + $form)->assertSessionHasErrors('link');
        $this->post('/compose', ['description' => "প্রথম লাইন\nhttps://a.com", 'images' => [$image()]] + $form)->assertSessionHasNoErrors();
        $post = Post::first();
        $this->assertSame(['photo', 'প্রথম লাইন', 'https://a.com'], [$post->type, $post->title, $post->first_comment]);
        $this->get("/posts/$post->id/image/0")->assertOk();
        $this->get("/posts/$post->id/image/5")->assertNotFound();

        $this->put("/posts/$post->id", ['description' => str_repeat('ক', 4000), 'scheduled_at' => '2026-12-16T10:00'])->assertSessionHasNoErrors();
        $this->post("/posts/$post->id/now");
        $this->assertFalse($post->refresh()->scheduled_at->isFuture());

        $video = $this->video();
        $this->post("/videos/$video->id/thumbnail", ['thumbnail' => $image()])->assertSessionHasNoErrors();
        $this->get("/videos/$video->id/cover")->assertOk();
        $this->get("/videos/$video->id")->assertOk()->assertSee('PL1');
        $this->post("/videos/$video->id/posts", ['title' => 't', 'channels' => [$yt->id], 'playlist' => [$yt->id => 'PL1'], 'privacy' => 'public', 'action' => 'now', 'first_comment' => 'c'])->assertSessionHasNoErrors();
        $this->assertSame('PL1', Post::latest('id')->first()->playlist_id);

        foreach (['/', '/compose', '/bulk', '/posts', '/channels', '/settings', "/videos/$video->id", '/posts/'.Post::latest('id')->first()->id, "/posts/$post->id"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->delete("/posts/$post->id")->assertRedirect('/posts');
        $this->assertSame([], Storage::disk('local')->files('images'));
    }

    public function test_channel_settings_are_checked_and_normalised(): void
    {
        $channel = $this->channel('facebook');
        $this->put("/channels/$channel->id", ['slot_times' => '25:00'])->assertSessionHasErrors('slot_times');
        $this->put("/channels/$channel->id", ['slot_times' => '20:30, 9:00,20:30', 'slot_days' => [1, 5], 'active' => 1])->assertSessionHasNoErrors();
        $this->assertSame([['09:00', '20:30'], [1, 5]], [$channel->refresh()->slotTimes(), $channel->slotDays()]);
    }

    public function test_kids_videos_skip_the_comment(): void
    {
        $post = $this->makePost($this->channel('youtube'), ['type' => 'video', 'video_id' => $this->video()->id, 'first_comment' => 'c', 'made_for_kids' => true]);
        $post->markPublished('abc', 'https://x');
        $this->assertSame([], $post->followups);
        $this->assertNull($post->followup_at);
    }
}
