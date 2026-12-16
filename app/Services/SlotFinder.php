<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Post;
use Illuminate\Support\Carbon;

/** Finds the next free posting times of a channel, e.g. every day at 10:00 and 20:00. */
class SlotFinder
{
    /** A post this close to a slot already fills it. */
    private const GAP_MINUTES = 30;

    private const HORIZON_DAYS = 366;

    /** @return list<Carbon> fewer than $count only when the coming year is full */
    public function next(Channel $channel, int $count = 1): array
    {
        $times = $channel->slotTimes();
        $days = $channel->slotDays();
        if (! $times || ! $days) {
            return [];
        }
        $taken = Post::where('channel_id', $channel->id)->where('status', '!=', Post::FAILED)
            ->where('scheduled_at', '>', now()->subDay())->get(['id', 'scheduled_at'])
            ->map(fn (Post $post) => $post->scheduled_at->getTimestamp())->all();

        $slots = [];
        for ($day = now()->startOfDay(), $i = 0; $i < self::HORIZON_DAYS; $i++, $day->addDay()) {
            if (! in_array($day->dayOfWeek, $days, true)) {
                continue;
            }
            foreach ($times as $time) {
                $slot = $day->copy()->setTimeFromTimeString($time);
                if ($slot->lt(now()->addMinutes(5)) || $this->near($slot->getTimestamp(), $taken)) {
                    continue;
                }
                $slots[] = $slot;
                if (count($slots) === $count) {
                    return $slots;
                }
            }
        }

        return $slots;
    }

    private function near(int $slot, array $taken): bool
    {
        foreach ($taken as $time) {
            if (abs($time - $slot) < self::GAP_MINUTES * 60) {
                return true;
            }
        }

        return false;
    }
}
