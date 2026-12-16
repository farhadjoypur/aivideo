<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudioProject extends Model
{
    protected $fillable = ['topic', 'format', 'script', 'status', 'video_id'];

    protected function casts(): array
    {
        return ['script' => 'array'];
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function dir(): string
    {
        return storage_path('app/private/studio/'.$this->id);
    }
}
