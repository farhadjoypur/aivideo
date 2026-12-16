<?php

namespace App\Http\Controllers;

use App\Models\StudioProject;
use App\Models\Video;
use App\Studio\Renderer;
use App\Studio\ScriptWriter;
use App\Studio\ServerUploader;
use App\Studio\VoiceMaker;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Runs only on the owner's PC (STUDIO_ENABLED=true). */
class StudioController extends Controller
{
    public function index(Renderer $renderer)
    {
        return view('studio.index', [
            'projects' => StudioProject::latest()->paginate(20),
            'ffmpeg' => $renderer->available(),
            'claude' => (bool) config('autocaster.studio.anthropic_key'),
            'voice' => config('autocaster.studio.elevenlabs_key') && config('autocaster.studio.elevenlabs_voice'),
        ]);
    }

    public function store(Request $request, ScriptWriter $writer)
    {
        $data = $request->validate([
            'topic' => 'required|string|max:1000',
            'format' => 'required|in:portrait,landscape',
            'language' => 'required|in:bn,en',
            'seconds' => 'required|in:30,60,85,180',
            'notes' => 'nullable|string|max:2000',
            'own' => 'nullable|string|max:20000',
        ]);
        set_time_limit(0);

        if (trim($data['own'] ?? '') !== '') {
            $script = ['title' => Str::limit($data['topic'], 90), 'description' => '', 'tags' => [], 'scenes' => array_map(
                fn ($text) => ['heading' => '', 'narration' => trim($text)],
                preg_split('/\R\s*\R/u', trim($data['own'])),
            )];
        } else {
            try {
                $script = $writer->write($data['topic'], $data['language'], (int) $data['seconds'], $data['notes'] ?? null);
            } catch (RuntimeException|ConnectionException $e) {
                return back()->withInput()->withErrors($e->getMessage());
            }
        }
        $project = StudioProject::create([
            'topic' => $data['topic'],
            'format' => $data['format'],
            'script' => $script + ['language' => $data['language']],
        ]);

        return redirect()->route('studio.show', $project);
    }

    public function show(StudioProject $project)
    {
        return view('studio.show', ['project' => $project, 'script' => $project->script]);
    }

    public function update(Request $request, StudioProject $project)
    {
        $text = PostController::validateText($request);
        $request->validate([
            'scenes' => 'required|array|max:40',
            'scenes.*.heading' => 'nullable|string|max:80',
            'scenes.*.narration' => 'nullable|string|max:3000',
            'scenes.*.file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:15360',
        ]);

        File::ensureDirectoryExists($project->dir());
        $scenes = [];
        foreach ($request->input('scenes') as $key => $scene) {
            // Emptying the narration removes the scene.
            if (trim($scene['narration'] ?? '') === '') {
                continue;
            }
            $image = $project->script['scenes'][$key]['image'] ?? null;
            if (! empty($scene['drop'])) {
                $image = null;
            }
            if ($file = $request->file("scenes.$key.file")) {
                $image = 'image-'.Str::random(12).'.'.$file->guessExtension();
                $file->move($project->dir(), $image);
            }
            $scenes[] = ['heading' => trim($scene['heading'] ?? ''), 'narration' => trim($scene['narration']), 'image' => $image];
        }
        if (! $scenes) {
            return back()->withErrors('অন্তত একটি দৃশ্যে কথা থাকতে হবে।');
        }

        // Old renders no longer match the text.
        File::delete(File::glob($project->dir().'/scene-*'));
        $project->update(['status' => 'script', 'script' => [
            'title' => $text['title'],
            'description' => (string) ($text['description'] ?? ''),
            'tags' => array_values(array_filter(array_map('trim', explode(',', (string) ($text['tags'] ?? ''))))),
            'language' => $project->script['language'],
            'scenes' => $scenes,
        ]]);

        return redirect()->to(route('studio.show', $project).($request->input('action') === 'render' ? '#render' : ''))
            ->with('ok', 'স্ক্রিপ্ট সেভ হয়েছে।');
    }

    public function scene(StudioProject $project, int $scene, VoiceMaker $voice, Renderer $renderer)
    {
        $data = $project->script['scenes'][$scene] ?? abort(404);
        set_time_limit(0);

        return $this->answer(function () use ($project, $scene, $data, $voice, $renderer) {
            File::ensureDirectoryExists($project->dir());
            $audio = $voice->make($data['narration'], $project->script['language'], $project->dir());
            $renderer->scene($project->dir(), $scene, $data, $audio, $project->format);

            return ['ok' => true];
        });
    }

    public function finish(StudioProject $project, Renderer $renderer)
    {
        set_time_limit(0);

        return $this->answer(function () use ($project, $renderer) {
            $script = $project->script;
            $seconds = $renderer->join($project->dir(), count($script['scenes']), 'final.mp4');
            $path = 'videos/'.Str::uuid().'.mp4';
            Storage::disk('local')->makeDirectory('videos');
            File::move($project->dir().'/final.mp4', Storage::disk('local')->path($path));
            [$width, $height] = Renderer::size($project->format);
            $video = Video::create([
                'title' => Str::limit($script['title'], 97),
                'description' => $script['description'],
                'tags' => Str::limit(implode(', ', $script['tags']), 450, ''),
                'path' => $path,
                'original_name' => Str::limit(Str::slug($script['title'], '-', null) ?: 'video', 60, '').'.mp4',
                'size' => Storage::disk('local')->size($path),
                'duration' => (int) ceil($seconds),
                'width' => $width,
                'height' => $height,
                'is_ai' => true,
                'status' => 'ready',
            ]);
            $project->update(['status' => 'done', 'video_id' => $video->id]);

            return ['url' => route('videos.show', $video)];
        });
    }

    public function send(Video $video, ServerUploader $uploader)
    {
        set_time_limit(0);
        try {
            $url = $uploader->send($video);
        } catch (RuntimeException|ConnectionException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('ok', "অনলাইন সার্ভারে পৌঁছেছে। সেখানে শিডিউল দিন: $url");
    }

    public function destroy(StudioProject $project)
    {
        File::deleteDirectory($project->dir());
        $project->delete();

        return redirect()->route('studio.index')->with('ok', 'প্রজেক্ট মুছে ফেলা হয়েছে। তৈরি ভিডিও থাকলে সেটি লাইব্রেরিতে আছে।');
    }

    private function answer(callable $work)
    {
        try {
            return response()->json($work());
        } catch (RuntimeException|ConnectionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
