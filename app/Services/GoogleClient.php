<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Setting;
use App\Publishing\PublishException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleClient
{
    private const SCOPES = 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.force-ssl';

    public function configured(): bool
    {
        return Setting::get('google_client_id') && Setting::get('google_client_secret');
    }

    public function authUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => Setting::get('google_client_id'),
            'redirect_uri' => route('oauth.callback', 'google'),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'access_type' => 'offline',
            // Without "consent" Google leaves out the refresh token on a second connect.
            'prompt' => 'consent select_account',
            'state' => $state,
        ]);
    }

    /**
     * Stores the channel the user picked on Google's consent screen.
     *
     * @return list<Channel>
     */
    public function connect(string $code): array
    {
        $token = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => Setting::get('google_client_id'),
            'client_secret' => Setting::get('google_client_secret'),
            'redirect_uri' => route('oauth.callback', 'google'),
            'grant_type' => 'authorization_code',
        ]);
        if (! $token->successful() || ! $token->json('refresh_token')) {
            throw new RuntimeException('Google থেকে অনুমতি পাওয়া যায়নি: '.($token->json('error_description') ?? $token->json('error') ?? 'refresh token আসেনি'));
        }

        $list = Http::withToken($token->json('access_token'))->timeout(30)
            ->get('https://www.googleapis.com/youtube/v3/channels', ['part' => 'snippet', 'mine' => 'true']);
        if (! $list->successful()) {
            throw new RuntimeException('YouTube চ্যানেল পড়া যায়নি: '.($list->json('error.message') ?? $list->status()));
        }
        $channel = $list->json('items.0');
        if (! $channel) {
            throw new RuntimeException('এই Google অ্যাকাউন্টে কোনো YouTube চ্যানেল নেই।');
        }

        return [Channel::updateOrCreate(
            ['platform' => Channel::YOUTUBE, 'external_id' => $channel['id']],
            [
                'name' => $channel['snippet']['title'],
                'credentials' => [
                    'refresh_token' => $token->json('refresh_token'),
                    'access_token' => $token->json('access_token'),
                    'access_expires' => time() + (int) $token->json('expires_in', 3600),
                ],
                'active' => true,
                'last_error' => null,
            ],
        )];
    }

    public function loadPlaylists(Channel $channel): int
    {
        $playlists = [];
        $page = null;
        do {
            $response = Http::withToken($this->accessToken($channel))->timeout(30)
                ->get('https://www.googleapis.com/youtube/v3/playlists', array_filter([
                    'part' => 'snippet', 'mine' => 'true', 'maxResults' => 50, 'pageToken' => $page,
                ]));
            if (! $response->successful()) {
                throw new RuntimeException('প্লেলিস্ট আনা যায়নি: '.($response->json('error.message') ?? $response->status()));
            }
            foreach ($response->json('items', []) as $item) {
                $playlists[] = ['id' => $item['id'], 'title' => $item['snippet']['title']];
            }
            $page = $response->json('nextPageToken');
        } while ($page && count($playlists) < 500);
        $channel->update(['playlists' => $playlists]);

        return count($playlists);
    }

    public function accessToken(Channel $channel): string
    {
        $credentials = $channel->credentials;
        if (($credentials['access_expires'] ?? 0) > time() + 300) {
            return $credentials['access_token'];
        }

        $response = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
            'client_id' => Setting::get('google_client_id'),
            'client_secret' => Setting::get('google_client_secret'),
            'refresh_token' => $credentials['refresh_token'] ?? '',
            'grant_type' => 'refresh_token',
        ]);
        if ($response->json('error') === 'invalid_grant') {
            throw PublishException::reconnect('Google অনুমতির মেয়াদ শেষ বা বাতিল হয়েছে। চ্যানেলটি আবার কানেক্ট করুন।');
        }
        if (in_array($response->json('error'), ['invalid_client', 'unauthorized_client'], true)) {
            throw PublishException::fail('Google Client ID বা Secret ঠিক নেই। সেটিংস দেখুন।');
        }
        if (! $response->successful()) {
            throw PublishException::retry('Google টোকেন নবায়ন হয়নি ('.$response->status().')।');
        }

        $channel->update(['credentials' => array_merge($credentials, [
            'access_token' => $response->json('access_token'),
            'access_expires' => time() + (int) $response->json('expires_in', 3600),
        ])]);

        return $response->json('access_token');
    }
}
