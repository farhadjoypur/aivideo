<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('name', 60)->primary();
            $table->text('value')->nullable();
        });

        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 20);
            $table->string('external_id', 100);
            $table->string('name');
            $table->string('brand', 80)->nullable();
            $table->text('credentials');
            $table->dateTime('token_expires_at')->nullable();
            $table->boolean('active')->default(true);
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(['platform', 'external_id']);
        });

        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('tags', 500)->nullable();
            $table->string('path')->nullable();
            $table->string('original_name')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->unsignedInteger('duration')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->boolean('is_ai')->default(true);
            $table->string('status', 20)->default('uploading');
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10)->default('video');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('tags', 500)->nullable();
            $table->string('privacy', 20)->default('public');
            $table->boolean('made_for_kids')->default(false);
            $table->boolean('is_ai')->default(true);
            $table->dateTime('scheduled_at');
            $table->string('status', 20)->default('draft');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('next_attempt_at')->nullable();
            $table->dateTime('locked_until')->nullable();
            $table->text('upload_state')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('external_id', 100)->nullable();
            $table->string('external_url')->nullable();
            $table->text('error')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('studio_projects', function (Blueprint $table) {
            $table->id();
            $table->string('topic', 1000);
            $table->string('format', 10)->default('portrait');
            $table->json('script');
            $table->string('status', 20)->default('script');
            $table->foreignId('video_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['studio_projects', 'posts', 'videos', 'channels', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
