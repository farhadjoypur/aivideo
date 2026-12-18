<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BulkController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

Route::get('/setup', [SetupController::class, 'show'])->name('setup');
Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:10,1');
Route::get('/login', [AuthController::class, 'show'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1');
Route::view('/privacy', 'privacy')->name('privacy');
Route::get('/cron/{key}', [SettingController::class, 'cron'])->middleware('throttle:6,1')->name('cron');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
    Route::get('/videos/{video}', [VideoController::class, 'show'])->name('videos.show');
    Route::put('/videos/{video}', [VideoController::class, 'update'])->name('videos.update');
    Route::delete('/videos/{video}', [VideoController::class, 'destroy'])->name('videos.destroy');
    Route::get('/videos/{video}/file', [VideoController::class, 'file'])->name('videos.file');

    Route::post('/upload', [UploadController::class, 'start'])->name('upload.start');
    Route::post('/upload/{video}/chunk', [UploadController::class, 'chunk'])->name('upload.chunk');
    Route::post('/upload/{video}/finish', [UploadController::class, 'finish'])->name('upload.finish');

    Route::post('/videos/{video}/thumbnail', [VideoController::class, 'thumbnail'])->name('videos.thumbnail');
    Route::get('/videos/{video}/cover', [VideoController::class, 'cover'])->name('videos.cover');

    Route::get('/bulk', [BulkController::class, 'show'])->name('bulk');
    Route::post('/bulk', [BulkController::class, 'store']);
    Route::get('/compose', [ContentController::class, 'create'])->name('compose');
    Route::post('/compose', [ContentController::class, 'store']);
    Route::get('/posts/{post}/image/{index}', [ContentController::class, 'image'])->whereNumber('index')->name('posts.image');

    Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
    Route::post('/videos/{video}/posts', [PostController::class, 'store'])->name('posts.store');
    Route::get('/posts/{post}', [PostController::class, 'edit'])->name('posts.edit');
    Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::post('/posts/{post}/approve', [PostController::class, 'approve'])->name('posts.approve');
    Route::post('/posts/{post}/now', [PostController::class, 'now'])->name('posts.now');
    Route::post('/posts/{post}/followup', [PostController::class, 'followup'])->name('posts.followup');
    Route::post('/posts/{post}/hold', [PostController::class, 'hold'])->name('posts.hold');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

    Route::get('/channels', [ChannelController::class, 'index'])->name('channels.index');
    Route::post('/channels/stats', [ChannelController::class, 'stats'])->name('channels.stats');
    Route::put('/channels/{channel}', [ChannelController::class, 'update'])->name('channels.update');
    Route::post('/channels/{channel}/playlists', [ChannelController::class, 'playlists'])->name('channels.playlists');
    Route::delete('/channels/{channel}', [ChannelController::class, 'destroy'])->name('channels.destroy');
    Route::post('/connect/{provider}', [ChannelController::class, 'connect'])->whereIn('provider', ['google', 'facebook'])->name('oauth.connect');
    Route::get('/connect/{provider}/callback', [ChannelController::class, 'callback'])->whereIn('provider', ['google', 'facebook'])->name('oauth.callback');

    Route::get('/settings', [SettingController::class, 'edit'])->name('settings');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/upgrade', [SettingController::class, 'upgrade'])->name('settings.upgrade');
    Route::post('/settings/studio-token', [SettingController::class, 'studioToken'])->name('settings.token');

    if (config('autocaster.studio.enabled')) {
        Route::get('/studio', [StudioController::class, 'index'])->name('studio.index');
        Route::post('/studio', [StudioController::class, 'store'])->name('studio.store');
        Route::get('/studio/{project}', [StudioController::class, 'show'])->name('studio.show');
        Route::put('/studio/{project}', [StudioController::class, 'update'])->name('studio.update');
        Route::delete('/studio/{project}', [StudioController::class, 'destroy'])->name('studio.destroy');
        Route::post('/studio/{project}/scene/{scene}', [StudioController::class, 'scene'])->whereNumber('scene')->name('studio.scene');
        Route::post('/studio/{project}/finish', [StudioController::class, 'finish'])->name('studio.finish');
        Route::post('/videos/{video}/send', [StudioController::class, 'send'])->name('studio.send');
    }
});
