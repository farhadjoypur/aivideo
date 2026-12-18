<?php

namespace App\Services;

use App\Models\Channel;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Followers, number of videos and photos, and the views of the latest video, read from YouTube or
 * Facebook and kept in the cache, so the channel list never waits for either of them.
 */
class ChannelStats
{
    private const YOUTUBE = 'https://www.googleapis.com/youtube/v3/';

    /** Facebook gives no totals, so videos and photos are counted page by page up to this many. */
    private const COUNT_LIMIT = 500;

    public function __construct(private GoogleClient $google, private FacebookClient $facebook) {}

    public static function get(Channel $channel): ?array
    {
        return Cache::get(self::key($channel));
    }

    public function refreshAll(): int
    {
        $done = 0;
        foreach (Channel::where('active', true)->get() as $channel) {
            $done += $this->refresh($channel) ? 1 : 0;
        }

        return $done;
    }

    /** A few channels at a time whose numbers are over an hour old, so publishing is never held up. */
    public function refreshDue(int $limit = 4): int
    {
        $done = 0;
        foreach (Channel::where('active', true)->orderBy('id')->get() as $channel) {
            $stats = self::get($channel);
            if (max($stats['at'] ?? 0, $stats['tried'] ?? 0) > now()->subHour()->timestamp) {
                continue;
            }
            $this->refresh($channel);
            if (++$done >= $limit) {
                break;
            }
        }

        return $done;
    }

    /** Reads the numbers again. On trouble the last good numbers stay, with the reason beside them. */
    public function refresh(Channel $channel): bool
    {
        $old = self::get($channel) ?? [];
        try {
            $stats = $channel->platform === Channel::YOUTUBE ? $this->youtube($channel) : $this->facebook($channel);
            Cache::forever(self::key($channel), $stats + ['at' => now()->timestamp, 'error' => null]);

            return true;
        } catch (Throwable $e) {
            Log::warning('Channel stats failed', ['channel' => $channel->id, 'message' => $e->getMessage()]);
            Cache::forever(self::key($channel), ['error' => 'সংখ্যা আনা যায়নি, পরে আবার চেষ্টা হবে।', 'tried' => now()->timestamp] + $old);

            return false;
        }
    }

    private function youtube(Channel $channel): array
    {
        $http = Http::withToken($this->google->accessToken($channel))->timeout(30);
        $item = $this->json($http->get(self::YOUTUBE.'channels', ['part' => 'statistics,contentDetails', 'id' => $channel->external_id]))['items'][0] ?? null;
        if (! $item) {
            throw new \RuntimeException('channel not found');
        }
        $s = $item['statistics'];
        $stats = [
            'followers' => ($s['hiddenSubscriberCount'] ?? false) ? null : (int) ($s['subscriberCount'] ?? 0),
            'videos' => (int) ($s['videoCount'] ?? 0),
            'views' => (int) ($s['viewCount'] ?? 0),
            'last' => null,
        ];

        // The uploads list holds private and scheduled videos too; the latest public one is shown.
        $uploads = $item['contentDetails']['relatedPlaylists']['uploads'] ?? null;
        if ($uploads) {
            $ids = collect($this->json($http->get(self::YOUTUBE.'playlistItems', [
                'part' => 'contentDetails', 'playlistId' => $uploads, 'maxResults' => 15,
            ]))['items'] ?? [])->pluck('contentDetails.videoId')->filter()->all();
            if ($ids) {
                $videos = collect($this->json($http->get(self::YOUTUBE.'videos', [
                    'part' => 'snippet,statistics,status', 'id' => implode(',', $ids),
                ]))['items'] ?? [])
                    ->filter(fn ($v) => ($v['status']['privacyStatus'] ?? '') === 'public')
                    ->sortByDesc(fn ($v) => $v['snippet']['publishedAt'] ?? '');
                if ($v = $videos->first()) {
                    $stats['last'] = [
                        'title' => $v['snippet']['title'] ?? '',
                        'url' => 'https://www.youtube.com/watch?v='.$v['id'],
                        'views' => (int) ($v['statistics']['viewCount'] ?? 0),
                        'likes' => isset($v['statistics']['likeCount']) ? (int) $v['statistics']['likeCount'] : null,
                        'comments' => isset($v['statistics']['commentCount']) ? (int) $v['statistics']['commentCount'] : null,
                        'date' => $v['snippet']['publishedAt'] ?? null,
                    ];
                }
            }
        }

        return $stats;
    }

    private function facebook(Channel $channel): array
    {
        $token = $channel->credentials['page_token'] ?? '';
        $get = fn (string $path, array $query = []) => $this->json(Http::timeout(30)->get($this->facebook->graph($path), $query + ['access_token' => $token]));

        $page = $get($channel->external_id, ['fields' => 'followers_count,fan_count']);
        [$videos, $videosMore, $latest] = $this->count($get, $channel->external_id.'/videos', ['fields' => 'id,title,description,created_time,permalink_url']);
        [$photos, $photosMore] = $this->count($get, $channel->external_id.'/photos', ['type' => 'uploaded', 'fields' => 'id']);

        $last = null;
        if ($latest) {
            $last = [
                'title' => $latest['title'] ?? mb_substr(trim(strtok((string) ($latest['description'] ?? ''), "\n")), 0, 80),
                'url' => isset($latest['permalink_url']) ? 'https://www.facebook.com'.$latest['permalink_url'] : null,
                'views' => $this->facebookViews($get, $latest['id']),
                'date' => $latest['created_time'] ?? null,
            ];
        }

        return [
            'followers' => (int) ($page['followers_count'] ?? $page['fan_count'] ?? 0),
            'likes' => isset($page['fan_count']) ? (int) $page['fan_count'] : null,
            'videos' => $videos,
            'videos_more' => $videosMore,
            'photos' => $photos,
            'photos_more' => $photosMore,
            'last' => $last,
        ];
    }

    /** Views need the read_insights permission; without it null is kept and the page says so. */
    private function facebookViews(callable $get, string $id): ?int
    {
        try {
            $data = $get($id.'/video_insights', ['metric' => 'total_video_views,blue_reels_play_count'])['data'] ?? [];
        } catch (Throwable) {
            return null;
        }
        $values = collect($data)->mapWithKeys(fn ($m) => [$m['name'] => (int) ($m['values'][0]['value'] ?? 0)]);

        return $values->isEmpty() ? null : $values->max();
    }

    /** @return array{0:int,1:bool,2:?array} count, whether there are more than the limit, first item */
    private function count(callable $get, string $path, array $query): array
    {
        $count = 0;
        $first = null;
        $query += ['limit' => 100];
        do {
            $result = $get($path, $query);
            $items = $result['data'] ?? [];
            $first ??= $items[0] ?? null;
            $count += count($items);
            $after = $result['paging']['cursors']['after'] ?? null;
            $more = isset($result['paging']['next']) && $after;
            $query['after'] = $after;
        } while ($more && $count < self::COUNT_LIMIT);

        return [$count, $more, $first];
    }

    private function json(Response $response): array
    {
        if (! $response->successful()) {
            throw new \RuntimeException('HTTP '.$response->status().': '.($response->json('error.message') ?? ''));
        }

        return $response->json() ?? [];
    }

    private static function key(Channel $channel): string
    {
        return 'channel-stats.'.$channel->id;
    }

    /** 1,234 · 12.5K · 1.2M */
    public static function short(?int $n): string
    {
        if ($n === null) {
            return '–';
        }

        return match (true) {
            $n >= 1_000_000 => rtrim(rtrim(number_format($n / 1_000_000, 1), '0'), '.').'M',
            $n >= 10_000 => rtrim(rtrim(number_format($n / 1_000, 1), '0'), '.').'K',
            default => number_format($n),
        };
    }
}
