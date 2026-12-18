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

    public const NO_CLIENT = 'ক্লায়েন্ট ঠিক করা হয়নি';

    public function clientName(): string
    {
        return $this->brand ?: self::NO_CLIENT;
    }

    /** Client names in order, with channels that have none at the end. */
    public static function sortClients(iterable $names): \Illuminate\Support\Collection
    {
        return collect($names)->unique()->sortBy(fn ($name) => [$name === self::NO_CLIENT ? 1 : 0, $name])->values();
    }

    /** @return list<string> */
    public static function brands(): array
    {
        return self::whereNotNull('brand')->where('brand', '!=', '')->distinct()->orderBy('brand')->pluck('brand')->all();
    }

    /** Posting days and times in short words, or null when none are set. */
    public function slotSummary(): ?string
    {
        $times = array_map(fn ($time) => \Illuminate\Support\Carbon::createFromFormat('H:i', $time)->format('h:i A'), $this->slotTimes());
        if (! $times || ! ($days = $this->slotDays())) {
            return null;
        }
        $names = [6 => 'শনি', 0 => 'রবি', 1 => 'সোম', 2 => 'মঙ্গল', 3 => 'বুধ', 4 => 'বৃহঃ', 5 => 'শুক্র'];
        $dayText = count($days) === 7 ? 'প্রতিদিন' : implode(', ', array_values(array_intersect_key($names, array_flip($days))));

        return $dayText.' · '.implode(', ', $times);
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
