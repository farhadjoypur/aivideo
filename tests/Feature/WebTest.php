<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
    }

    private function signIn(): void
    {
        $this->actingAs(User::create(['name' => 'a', 'email' => 'a@example.com', 'password' => 'long-password']));
    }

    private function video(array $extra = []): Video
    {
        Storage::disk('local')->put('videos/a.mp4', 'x');

        return Video::create($extra + ['title' => 'v', 'path' => 'videos/a.mp4', 'size' => 1, 'duration' => 30, 'width' => 1080, 'height' => 1920, 'status' => 'ready']);
    }

    private function channel(string $platform = 'youtube'): Channel
    {
        return Channel::create(['platform' => $platform, 'external_id' => uniqid(), 'name' => "c-$platform", 'credentials' => ['page_token' => 'secret-token']]);
    }

    public function test_pages_need_login(): void
    {
        foreach (['/', '/videos', '/posts', '/channels', '/settings', '/videos/1/file'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->get('/privacy')->assertOk();
        $this->postJson('/api/studio/upload')->assertUnauthorized();
    }

    public function test_setup_needs_the_key_and_works_once(): void
    {
        config(['autocaster.setup_key' => 'a-long-setup-key']);
        $form = ['name' => 'a', 'email' => 'a@example.com', 'password' => 'long-password', 'password_confirmation' => 'long-password'];
        $this->post('/setup', $form + ['key' => 'wrong'])->assertSessionHasErrors('key');
        $this->assertSame(0, User::count());
        $this->post('/setup', $form + ['key' => 'a-long-setup-key'])->assertRedirect('/settings');
        $this->post('/setup', $form + ['key' => 'a-long-setup-key'])->assertNotFound();
        $this->get('/setup')->assertNotFound();
    }

    public function test_all_pages_open_with_data(): void
    {
        $this->signIn();
        $post = Post::create(['video_id' => $this->video()->id, 'channel_id' => $this->channel('facebook')->id, 'title' => '<b>x</b>', 'scheduled_at' => now(), 'status' => 'failed', 'error' => 'কারণ']);
        foreach (['/', '/videos', '/videos/'.$post->video_id, '/posts', '/posts/'.$post->id, '/channels', '/settings'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('<b>x</b>', false)->assertDontSee('secret-token');
        }
    }

    public function test_chunked_upload(): void
    {
        $this->signIn();
        $data = "\0\0\0\x18ftypmp42".str_repeat('d', 3000);
        $this->postJson('/upload', ['name' => 'a.php', 'size' => 3000])->assertUnprocessable();
        $id = $this->postJson('/upload', ['name' => 'a.mp4', 'size' => strlen($data)])->assertOk()->json('id');
        $send = fn (int $offset, string $body) => $this->call('POST', "/upload/$id/chunk?offset=$offset", content: $body)->json('offset');

        $this->assertSame(2000, $send(0, substr($data, 0, 2000)));
        $this->assertSame(2000, $send(0, substr($data, 0, 2000)), 'a repeated chunk is ignored');
        $this->postJson("/upload/$id/finish")->assertUnprocessable();
        $this->assertSame(strlen($data), $send(2000, substr($data, 2000)));
        $this->postJson("/upload/$id/finish")->assertOk();
        $this->assertSame($data, file_get_contents(Video::find($id)->absolutePath()));
    }

    public function test_file_that_is_not_mp4_is_rejected(): void
    {
        $this->signIn();
        $body = str_repeat('<?php ', 300);
        $id = $this->postJson('/upload', ['name' => 'a.mp4', 'size' => strlen($body)])->json('id');
        $this->call('POST', "/upload/$id/chunk?offset=0", content: $body);
        $this->postJson("/upload/$id/finish")->assertUnprocessable();
        $this->assertNull(Video::find($id));
    }

    public function test_schedule_to_several_channels_with_own_times(): void
    {
        $this->signIn();
        $video = $this->video();
        [$yt, $fb] = [$this->channel(), $this->channel('facebook')];
        $form = [
            'channels' => [$yt->id, $fb->id], 'title' => 't', 'privacy' => 'private', 'is_ai' => 1, 'action' => 'approve',
            'time' => [$yt->id => now()->addDay()->format('Y-m-d\T10:00'), $fb->id => now()->addDay()->format('Y-m-d\T20:30')],
            'type' => [$fb->id => 'reel'],
        ];
        $this->post("/videos/$video->id/posts", $form)->assertSessionHasNoErrors();
        $posts = Post::orderBy('id')->get();
        $this->assertSame(['10:00', '20:30'], $posts->map(fn ($p) => $p->scheduled_at->format('H:i'))->all());
        $this->assertSame(['video', 'reel'], $posts->pluck('type')->all());
        $this->assertSame(['private', 'public'], $posts->pluck('privacy')->all());
        $this->assertSame(['scheduled', 'scheduled'], $posts->pluck('status')->all());

        $this->post("/videos/$video->id/posts", $form)->assertSessionHasErrors('channels');
        $this->assertSame(2, Post::count());
    }

    public function test_bad_schedules_are_refused(): void
    {
        $this->signIn();
        $video = $this->video(['duration' => 200]);
        $fb = $this->channel('facebook');
        $form = ['channels' => [$fb->id], 'title' => 't', 'privacy' => 'public', 'time' => [$fb->id => now()->addDay()->format('Y-m-d\TH:i')]];
        $url = "/videos/$video->id/posts";
        $this->post($url, ['type' => [$fb->id => 'reel']] + $form)->assertSessionHasErrors('type');
        $this->post($url, ['time' => [$fb->id => '2020-01-01T10:00']] + $form)->assertSessionHasErrors('time');
        $this->post($url, ['title' => str_repeat('x', 101)] + $form)->assertSessionHasErrors('title');
        $this->post($url, ['description' => str_repeat('ক', 1700)] + $form)->assertSessionHasErrors('description');
        $this->assertSame(0, Post::count());
        $this->post($url, $form)->assertSessionHasNoErrors();
        $this->assertSame('draft', Post::first()->status);
    }

    public function test_approve_retry_and_edit_rules(): void
    {
        $this->signIn();
        $post = Post::create(['video_id' => $this->video()->id, 'channel_id' => $this->channel()->id, 'title' => 't', 'scheduled_at' => now()->subHour(),
            'status' => 'failed', 'attempts' => 5, 'error' => 'e', 'upload_state' => ['session' => 's']]);
        $this->post("/posts/$post->id/approve");
        $post->refresh();
        $this->assertSame(['scheduled', 0, 's'], [$post->status, $post->attempts, $post->state('session')]);

        $this->put("/posts/$post->id", ['title' => 'new', 'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
        $this->assertNull($post->refresh()->upload_state, 'a new title needs a new upload');

        $post->update(['status' => 'uploading']);
        $this->put("/posts/$post->id", ['title' => 'x', 'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertStatus(409);
        $this->delete("/posts/$post->id")->assertStatus(409);
    }

    public function test_secrets_are_encrypted_and_never_shown(): void
    {
        $this->signIn();
        $this->put('/settings', ['google_client_id' => 'id', 'google_client_secret' => 'top-secret'])->assertSessionHasNoErrors();
        $this->get('/settings')->assertOk()->assertDontSee('top-secret');
        $this->put('/settings', ['google_client_id' => 'id2'])->assertSessionHasNoErrors();
        $this->assertSame('top-secret', Setting::get('google_client_secret'));
        $this->assertStringNotContainsString('top-secret', DB::table('settings')->pluck('value')->implode(' '));
    }

    public function test_oauth_checks_state_and_stores_channel(): void
    {
        $this->signIn();
        Setting::put('google_client_id', 'id');
        Setting::put('google_client_secret', 's');
        $this->get('/connect/google/callback?code=x&state=forged')->assertSessionHasErrors();
        $this->assertSame(0, Channel::count());

        $location = $this->post('/connect/google')->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'a', 'refresh_token' => 'r', 'expires_in' => 3600]),
            'www.googleapis.com/*' => Http::response(['items' => [['id' => 'UC1', 'snippet' => ['title' => 'আমার চ্যানেল']]]]),
        ]);
        $this->get('/connect/google/callback?code=x&state='.$query['state'])->assertSessionHasNoErrors();
        $this->assertSame('আমার চ্যানেল', Channel::first()->name);
    }

    public function test_facebook_connect_adds_every_page(): void
    {
        $this->signIn();
        Setting::put('facebook_app_id', '1');
        Setting::put('facebook_app_secret', 's');
        parse_str(parse_url($this->post('/connect/facebook')->headers->get('Location'), PHP_URL_QUERY), $query);
        Http::fake([
            '*/oauth/access_token*' => Http::response(['access_token' => 'long', 'expires_in' => 5184000]),
            '*/me/accounts*' => Http::response(['data' => [['id' => '1', 'name' => 'A', 'access_token' => 'p1'], ['id' => '2', 'name' => 'B', 'access_token' => 'p2']]]),
        ]);
        $this->get('/connect/facebook/callback?code=x&state='.$query['state'])->assertSessionHasNoErrors();
        $this->assertSame(['p1', 'p2'], Channel::orderBy('external_id')->get()->map(fn ($c) => $c->credentials['page_token'])->all());
    }

    public function test_cron_link_and_studio_token(): void
    {
        Setting::put('cron_key', 'right-key');
        $this->get('/cron/wrong')->assertNotFound();
        $this->get('/cron/right-key')->assertOk();
        $this->assertNotNull(Setting::get('cron_last_run'));

        $this->signIn();
        $token = $this->post('/settings/studio-token')->getSession()->get('token');
        auth()->logout();
        $this->withToken('nope')->postJson('/api/studio/upload', [])->assertUnauthorized();
        $this->withToken($token)->postJson('/api/studio/upload', ['name' => 'a.mp4', 'size' => 5000])->assertOk();
    }
}
