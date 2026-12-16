<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Video;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $cron = Setting::get('cron_last_run');
        $posts = fn () => Post::with(['channel', 'video']);

        return view('dashboard', [
            'cron' => $cron ? Carbon::parse($cron) : null,
            'channels' => Channel::orderBy('platform')->orderBy('name')->get(),
            'attention' => $posts()->needsAttention()->orderBy('scheduled_at')->limit(20)->get(),
            'upcoming' => $posts()->whereIn('status', Post::RUNNING)->orderBy('scheduled_at')->limit(15)->get(),
            'recent' => $posts()->where('status', Post::PUBLISHED)->latest('published_at')->limit(8)->get(),
            'unused' => Video::where('status', 'ready')->whereNotNull('path')->doesntHave('posts')->latest()->limit(6)->get(),
        ]);
    }
}
