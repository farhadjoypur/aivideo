<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Setting;
use App\Publishing\PublishException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FacebookClient
{
    private const SCOPES = 'pages_show_list,pages_read_engagement,pages_manage_posts,pages_manage_engagement,publish_video';

    public function configured(): bool
    {
        return Setting::get('facebook_app_id') && Setting::get('facebook_app_secret');
    }

    public function graph(string $path): string
    {
        return 'https://graph.facebook.com/'.config('autocaster.graph_version').'/'.ltrim($path, '/');
    }

    public function authUrl(string $state): string
    {
        $query = [
            'client_id' => Setting::get('facebook_app_id'),
            'redirect_uri' => route('oauth.callback', 'facebook'),
            'response_type' => 'code',
            'state' => $state,
            // Shows the Page picker again, so a newly added Page can be ticked.
            'auth_type' => 'rerequest',
        ];
        // Business-type apps use a login configuration instead of a scope list.
        if ($config = Setting::get('facebook_config_id')) {
            $query['config_id'] = $config;
        } else {
            $query['scope'] = self::SCOPES;
        }

        return 'https://www.facebook.com/'.config('autocaster.graph_version').'/dialog/oauth?'.http_build_query($query);
    }

    /**
     * Stores every Page the user allowed.
     *
     * @return list<Channel>
     */
    public function connect(string $code): array
    {
        $app = [
            'client_id' => Setting::get('facebook_app_id'),
            'client_secret' => Setting::get('facebook_app_secret'),
        ];
        $short = $this->read('oauth/access_token', $app + [
            'redirect_uri' => route('oauth.callback', 'facebook'),
            'code' => $code,
        ]);
        $long = $this->read('oauth/access_token', $app + [
            'grant_type' => 'fb_exchange_token',
            'fb_exchange_token' => $short['access_token'],
        ]);

        $channels = [];
        $query = ['access_token' => $long['access_token'], 'fields' => 'id,name,access_token', 'limit' => 100];
        do {
            $page = $this->read('me/accounts', $query);
            foreach ($page['data'] ?? [] as $item) {
                if (empty($item['access_token'])) {
                    continue;
                }
                $channels[] = Channel::updateOrCreate(
                    ['platform' => Channel::FACEBOOK, 'external_id' => $item['id']],
                    [
                        'name' => $item['name'],
                        'credentials' => ['page_token' => $item['access_token'], 'user_token' => $long['access_token']],
                        'token_expires_at' => now()->addSeconds((int) ($long['expires_in'] ?? 5184000)),
                        'active' => true,
                        'last_error' => null,
                    ],
                );
            }
            $query['after'] = $page['paging']['cursors']['after'] ?? null;
        } while (isset($page['paging']['next']) && $query['after']);

        if (! $channels) {
            throw new RuntimeException('কোনো Facebook Page পাওয়া যায়নি। অনুমতি দেওয়ার সময় Page বেছে নিয়েছেন কি না দেখুন।');
        }

        return $channels;
    }

    private function read(string $path, array $query): array
    {
        $response = Http::timeout(30)->get($this->graph($path), $query);
        if (! $response->successful()) {
            throw new RuntimeException('Facebook: '.($response->json('error.message') ?? 'HTTP '.$response->status()));
        }

        return $response->json();
    }

    /** Errors after which a post or comment may still exist, so repeating the call could double it. */
    public static function unclear(Response $response): bool
    {
        return $response->serverError()
            || $response->json('error.is_transient') === true
            || in_array((int) $response->json('error.code'), [1, 2], true);
    }

    /** Returns the decoded body, or turns a Graph error into the right kind of PublishException. */
    public function check(Response $response): array
    {
        if ($response->successful() && ! $response->json('error')) {
            return $response->json() ?? [];
        }

        $code = (int) $response->json('error.code');
        $message = $response->json('error.error_user_msg')
            ?? $response->json('error.message')
            ?? $response->json('debug_info.message')
            ?? 'HTTP '.$response->status();

        throw match (true) {
            in_array($code, [102, 190], true) => PublishException::reconnect("Facebook অনুমতি বাতিল বা শেষ হয়েছে। Page আবার কানেক্ট করুন। ($message)"),
            in_array($code, [4, 17, 32, 613], true) => PublishException::retry("Facebook-এর সীমা পার হয়েছে: $message", 60),
            $code === 10 || ($code >= 200 && $code < 300) => PublishException::fail("Facebook অনুমতি দেয়নি: $message"),
            $response->serverError(),
            $response->json('error.is_transient') === true,
            $response->json('debug_info.retriable') === true,
            in_array($code, [1, 2], true) => PublishException::retry("Facebook সাময়িক সমস্যা: $message"),
            default => PublishException::fail("Facebook: $message"),
        };
    }
}
