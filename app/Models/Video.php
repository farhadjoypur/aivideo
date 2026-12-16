<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Video extends Model
{
    protected $fillable = [
        'title', 'description', 'tags', 'path', 'original_name', 'size',
        'duration', 'width', 'height', 'is_ai', 'status', 'thumbnail',
    ];

    protected static function booted(): void
    {
        // Through the model, so each post also removes its own files.
        static::deleting(fn (Video $video) => $video->posts->each->delete());
        static::deleted(function (Video $video) {
            $video->deleteFile();
            if ($video->thumbnail) {
                Storage::disk('local')->delete($video->thumbnail);
            }
        });
    }

    protected function casts(): array
    {
        return ['is_ai' => 'boolean', 'size' => 'integer'];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function absolutePath(): string
    {
        return Storage::disk('local')->path((string) $this->path);
    }

    public function fileExists(): bool
    {
        return $this->path && Storage::disk('local')->exists($this->path);
    }

    public function isPortrait(): bool
    {
        return $this->width && $this->height && $this->height > $this->width;
    }

    /** Facebook Reels: 3-90 seconds, portrait. */
    public function fitsReel(): bool
    {
        return $this->isPortrait() && $this->duration >= 3 && $this->duration <= 90;
    }

    public function sizeLabel(): string
    {
        return number_format($this->size / 1048576, 1).' MB';
    }

    public function durationLabel(): string
    {
        return $this->duration ? sprintf('%d:%02d', intdiv($this->duration, 60), $this->duration % 60) : '–';
    }

    public function deleteFile(): void
    {
        if ($this->path) {
            Storage::disk('local')->delete($this->path);
        }
    }
}
