<?php

use App\Services\PostRunner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('posts:run', function (PostRunner $runner) {
    $this->info($runner->run().' post(s) handled');
})->purpose('Publish the posts that are due');

// A closure runs inside this process: many shared hosts disable proc_open.
Schedule::call(fn () => app(PostRunner::class)->run())->everyMinute()->name('publish-posts');
