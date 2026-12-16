<?php

namespace Tests\Feature;

use App\Models\StudioProject;
use App\Models\User;
use App\Models\Video;
use App\Studio\Captions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (! config('autocaster.studio.enabled')) {
            $this->markTestSkipped('The studio runs only where STUDIO_ENABLED=true.');
        }
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['autocaster.studio.anthropic_key' => 'k']);
        $this->actingAs(User::create(['name' => 'a', 'email' => 'a@example.com', 'password' => 'long-password']));
    }

    private array $form = ['topic' => 'পানি', 'format' => 'portrait', 'language' => 'bn', 'seconds' => 30];

    public function test_claude_script_becomes_a_project(): void
    {
        $script = ['title' => 'T', 'description' => 'D', 'tags' => ['a'], 'scenes' => [['heading' => 'H', 'narration' => 'N']]];
        Http::fake(['api.anthropic.com/*' => Http::response(['stop_reason' => 'end_turn', 'content' => [
            ['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => json_encode($script)],
        ]])]);
        $this->post('/studio', $this->form)->assertSessionHasNoErrors();
        $this->assertSame('N', StudioProject::first()->script['scenes'][0]['narration']);
        Http::assertSent(fn (Request $r) => $r->hasHeader('x-api-key', 'k') && $r['output_config']['format']['type'] === 'json_schema');
        $this->get('/studio/'.StudioProject::first()->id)->assertOk();
    }

    public function test_refused_or_cut_off_answers_are_reported(): void
    {
        Http::fakeSequence()->push(['stop_reason' => 'refusal', 'content' => []])->push(['stop_reason' => 'max_tokens', 'content' => [['type' => 'text', 'text' => '{"sce']]]);
        $this->post('/studio', $this->form)->assertSessionHasErrors();
        $this->post('/studio', $this->form)->assertSessionHasErrors();
        $this->assertSame(0, StudioProject::count());
    }

    public function test_own_script_needs_no_ai_and_empty_scene_is_dropped(): void
    {
        Http::fake();
        $this->post('/studio', $this->form + ['own' => "প্রথম অংশ।\n\nদ্বিতীয় অংশ।"])->assertSessionHasNoErrors();
        Http::assertNothingSent();
        $project = StudioProject::first();
        $this->assertCount(2, $project->script['scenes']);
        $this->put("/studio/$project->id", ['title' => 't', 'scenes' => [['narration' => ''], ['narration' => 'থাকবে']]])->assertSessionHasNoErrors();
        $this->assertSame(['থাকবে'], array_column($project->refresh()->script['scenes'], 'narration'));
    }

    public function test_sends_video_to_the_server_in_chunks(): void
    {
        config(['autocaster.studio.server_url' => 'https://live.example', 'autocaster.studio.server_token' => 'tok']);
        Storage::disk('local')->put('videos/send.mp4', str_repeat('z', 1500));
        $video = Video::create(['title' => 'v', 'path' => 'videos/send.mp4', 'size' => 1500, 'status' => 'ready']);
        Http::fake([
            'live.example/api/studio/upload' => Http::response(['id' => 9, 'chunk' => 1000]),
            'live.example/api/studio/upload/9/chunk?offset=0' => Http::response(['offset' => 1000]),
            'live.example/api/studio/upload/9/chunk?offset=1000' => Http::response(['offset' => 1500]),
            'live.example/api/studio/upload/9/finish' => Http::response(['url' => 'https://live.example/videos/9']),
        ]);
        $this->post("/videos/$video->id/send")->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'offset=1000') && $r->body() === str_repeat('z', 500) && $r->hasHeader('Authorization', 'Bearer tok'));
    }

    public function test_captions_cover_the_whole_narration(): void
    {
        $text = 'সকালে খালি পেটে এক গ্লাস পানি খেলে শরীর সতেজ থাকে। হজমও ভালো হয় {x}।';
        $captions = new Captions;
        $this->assertSame($text, implode(' ', $captions->phrases($text)));
        $ass = $captions->build('শিরোনাম', $text, 61.5, 1080, 1920);
        $this->assertStringContainsString(',0:01:01.50,Cap', $ass);
        $this->assertStringNotContainsString('{x}', $ass);
    }
}
