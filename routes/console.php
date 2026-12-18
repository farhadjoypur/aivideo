<?php

use App\Services\ChannelStats;
use App\Services\PostRunner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('posts:run', function (PostRunner $runner) {
    $this->info($runner->run().' post(s) handled');
})->purpose('Publish the posts that are due');

// A closure runs inside this process: many shared hosts disable proc_open.
Schedule::call(fn () => app(PostRunner::class)->run())->everyMinute()->name('publish-posts');

// Followers and views on the channel list: a few channels every five minutes, each about once an hour.
Schedule::call(fn () => app(ChannelStats::class)->refreshDue())->everyFiveMinutes()->name('channel-stats');
