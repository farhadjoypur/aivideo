<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Channel extends Model
{
    public const YOUTUBE = 'youtube';

    public const FACEBOOK = 'facebook';

    protected $fillable = [
        'platform', 'external_id', 'name', 'brand', 'credentials',
        'token_expires_at', 'active', 'last_error',
        'slot_times', 'slot_days', 'footer', 'default_comment', 'playlists', 'default_playlist',
    ];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'token_expires_at' => 'datetime',
            'active' => 'boolean',
            'playlists' => 'array',
        ];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /** @return list<string> sorted "HH:MM" times */
    public function slotTimes(): array
    {
        $times = array_filter(explode(',', (string) $this->slot_times));
        sort($times);

        return array_values(array_unique($times));
    }

    /** @return list<int> 0 is Sunday */
    public function slotDays(): array
    {
        return array_map('intval', array_filter(explode(',', (string) $this->slot_days), 'strlen'));
    }

    public function platformName(): string
    {
        return $this->platform === self::YOUTUBE ? 'YouTube' : 'Facebook';
    }

    /** Facebook user tokens last about 60 days; only normal (non-Reel) videos need one. */
    public function needsReconnectSoon(): bool
    {
        return $this->token_expires_at && $this->token_expires_at->lt(now()->addDays(10));
    }
}
