<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('channels', function (Blueprint $table) {
            $table->string('slot_times', 200)->nullable();
            $table->string('slot_days', 20)->default('0,1,2,3,4,5,6');
            $table->text('footer')->nullable();
            $table->text('default_comment')->nullable();
            $table->json('playlists')->nullable();
            $table->string('default_playlist', 100)->nullable();
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->string('thumbnail')->nullable();
        });

        Schema::table('posts', function (Blueprint $table) {
            // Facebook text, photo and link posts have no video.
            $table->unsignedBigInteger('video_id')->nullable()->change();
            $table->json('images')->nullable();
            $table->string('link', 1000)->nullable();
            $table->text('first_comment')->nullable();
            $table->string('playlist_id', 100)->nullable();
            // What still has to happen after publishing: {"comment": "pending", ...}
            $table->json('followups')->nullable();
            $table->dateTime('followup_at')->nullable()->index();
            $table->unsignedTinyInteger('followup_attempts')->default(0);
            $table->text('followup_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn([
            'images', 'link', 'first_comment', 'playlist_id', 'followups', 'followup_at', 'followup_attempts', 'followup_error',
        ]));
        Schema::table('videos', fn (Blueprint $table) => $table->dropColumn('thumbnail'));
        Schema::table('channels', fn (Blueprint $table) => $table->dropColumn([
            'slot_times', 'slot_days', 'footer', 'default_comment', 'playlists', 'default_playlist',
        ]));
    }
};
