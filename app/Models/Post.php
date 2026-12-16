<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    /** Waiting for approval; the cron never touches these. */
    public const DRAFT = 'draft';

    public const SCHEDULED = 'scheduled';

    public const UPLOADING = 'uploading';

    /** Handed over, the platform is still preparing it. */
    public const PROCESSING = 'processing';

    /** Uploaded to YouTube with a publish time; YouTube itself makes it public. */
    public const WAITING = 'waiting';

    public const PUBLISHED = 'published';

    public const FAILED = 'failed';

    public const RUNNING = [self::SCHEDULED, self::UPLOADING, self::PROCESSING, self::WAITING];

    /** Already (partly) with the platform, so it cannot simply be removed here. */
    public const BUSY = [self::UPLOADING, self::PROCESSING, self::WAITING];

    public const LABELS = [
        self::DRAFT => 'অনুমোদন বাকি',
        self::SCHEDULED => 'শিডিউল করা',
        self::UPLOADING => 'আপলোড হচ্ছে',
        self::PROCESSING => 'প্রসেস হচ্ছে',
        self::WAITING => 'আপলোড শেষ, সময়ের অপেক্ষা',
        self::PUBLISHED => 'পোস্ট হয়েছে',
        self::FAILED => 'ফেল করেছে',
    ];

    public const TYPES = ['video' => 'ভিডিও', 'reel' => 'Reel', 'text' => 'লেখা', 'photo' => 'ছবি', 'link' => 'লিংক'];

    /** The steps after publishing, in the order they run. */
    public const FOLLOWUPS = ['thumbnail' => 'থাম্বনেইল', 'playlist' => 'প্লেলিস্ট', 'comment' => 'প্রথম কমেন্ট'];

    protected $fillable = [
        'video_id', 'channel_id', 'type', 'title', 'description', 'tags', 'privacy',
        'made_for_kids', 'is_ai', 'scheduled_at', 'status', 'attempts', 'next_attempt_at',
        'locked_until', 'upload_state', 'progress', 'external_id', 'external_url', 'error', 'published_at',
        'images', 'image_captions', 'link', 'first_comment', 'playlist_id', 'followups', 'followup_at', 'followup_attempts', 'followup_error',
    ];

    protected $hidden = ['upload_state'];

    protected function casts(): array
    {
        return [
            'made_for_kids' => 'boolean',
            'is_ai' => 'boolean',
            'scheduled_at' => 'datetime',
            'next_attempt_at' => 'datetime',
            'locked_until' => 'datetime',
            'published_at' => 'datetime',
            'followup_at' => 'datetime',
            'upload_state' => 'encrypted:array',
            'images' => 'array',
            'image_captions' => 'array',
            'followups' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Post $post) => Storage::disk('local')->delete($post->images ?? []));
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function scopeNeedsAttention(Builder $query): void
    {
        $query->where(fn ($q) => $q->whereIn('status', [self::FAILED, self::DRAFT])->orWhereNotNull('followup_error'));
    }

    public function label(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function isVideo(): bool
    {
        return in_array($this->type, ['video', 'reel'], true);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** Only posts that have not started uploading may be changed. */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::DRAFT, self::SCHEDULED, self::FAILED], true);
    }

    /** An early upload can still be stopped until the platform has something to publish. */
    public function canHold(): bool
    {
        return ! $this->isLocked() && ($this->status === self::SCHEDULED
            || ($this->status === self::UPLOADING && $this->scheduled_at->isFuture() && ! $this->external_id
                && ! $this->state('finishing') && ! $this->state('publishing')));
    }

    public function state(string $key, mixed $default = null): mixed
    {
        return $this->upload_state[$key] ?? $default;
    }

    public function putState(array $values): void
    {
        $this->update(['upload_state' => array_merge($this->upload_state ?? [], $values)]);
    }

    /** Uploaded to YouTube ahead of time: the cover and playlist can be set before it goes live. */
    public function markWaiting(string $id, string $url): void
    {
        $this->update([
            'status' => self::WAITING,
            'progress' => 100,
            'external_id' => $id,
            'external_url' => $url,
            'error' => null,
            'next_attempt_at' => ($this->scheduled_at->isFuture() ? $this->scheduled_at : now())->copy()->addMinute(),
        ] + $this->planFollowups());
    }

    public function markPublished(string $id, string $url): void
    {
        $this->update([
            'status' => self::PUBLISHED,
            'progress' => 100,
            'external_id' => $id,
            'external_url' => $url,
            'published_at' => now(),
            'error' => null,
            'next_attempt_at' => null,
        ] + ($this->followups === null ? $this->planFollowups() : ['followup_at' => now(), 'followup_attempts' => 0]));
    }

    private function planFollowups(): array
    {
        $youtube = $this->channel->platform === Channel::YOUTUBE;
        $steps = array_filter([
            'thumbnail' => $this->isVideo() && $this->video?->thumbnail,
            'playlist' => $youtube && $this->playlist_id,
            'comment' => trim((string) $this->first_comment) !== '' && $this->commentProblem() === null,
        ]);

        return [
            'followups' => array_map(fn () => 'pending', $steps),
            'followup_at' => $steps ? now() : null,
            'followup_attempts' => 0,
            'followup_error' => null,
        ];
    }

    /** YouTube has no comments on these, so the step is left out and the owner is told why. */
    public function commentProblem(): ?string
    {
        if ($this->channel->platform !== Channel::YOUTUBE) {
            return null;
        }

        return match (true) {
            $this->made_for_kids => 'শিশুদের ভিডিওতে YouTube কমেন্ট বন্ধ রাখে, তাই প্রথম কমেন্ট যাবে না।',
            $this->privacy === 'private' => '"শুধু আমি" ভিডিওতে প্রথম কমেন্ট যাবে না।',
            default => null,
        };
    }
}
