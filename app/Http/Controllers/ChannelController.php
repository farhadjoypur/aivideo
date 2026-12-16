<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Post;
use App\Services\FacebookClient;
use App\Services\GoogleClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class ChannelController extends Controller
{
    public function index(GoogleClient $google, FacebookClient $facebook)
    {
        return view('channels', [
            'channels' => Channel::withCount('posts')->orderBy('brand')->orderBy('platform')->orderBy('name')->get(),
            'google' => $google->configured(),
            'facebook' => $facebook->configured(),
        ]);
    }

    public function connect(Request $request, string $provider)
    {
        $client = $this->client($provider);
        if (! $client->configured()) {
            return redirect()->route('settings')->withErrors('আগে অ্যাপের আইডি ও সিক্রেট দিন।');
        }
        $request->session()->put("oauth_$provider", $state = Str::random(40));

        return redirect()->away($client->authUrl($state));
    }

    public function callback(Request $request, string $provider)
    {
        $state = $request->session()->pull("oauth_$provider");
        if (! $state || ! hash_equals($state, (string) $request->query('state'))) {
            return redirect()->route('channels.index')->withErrors('সংযোগের অনুরোধটি মেলেনি। আবার চেষ্টা করুন।');
        }
        if (! $request->query('code')) {
            return redirect()->route('channels.index')->withErrors('অনুমতি দেওয়া হয়নি।');
        }

        try {
            $channels = $this->client($provider)->connect((string) $request->query('code'));
        } catch (ConnectionException) {
            return redirect()->route('channels.index')->withErrors('সার্ভার থেকে সংযোগ করা যায়নি। একটু পরে চেষ্টা করুন।');
        } catch (RuntimeException $e) {
            return redirect()->route('channels.index')->withErrors($e->getMessage());
        }

        return redirect()->route('channels.index')
            ->with('ok', 'কানেক্ট হয়েছে: '.collect($channels)->pluck('name')->implode(', '));
    }

    public function update(Request $request, Channel $channel)
    {
        $data = $request->validate([
            'brand' => 'nullable|string|max:80',
            'footer' => ['nullable', 'string', 'max:1500', 'not_regex:/[<>]/'],
            'default_comment' => 'nullable|string|max:2000',
            'default_playlist' => 'nullable|string|max:100',
            'slot_times' => ['nullable', 'string', 'max:200', 'regex:/^\s*([01]?\d|2[0-3]):[0-5]\d(\s*,\s*([01]?\d|2[0-3]):[0-5]\d)*\s*$/'],
            'slot_days' => 'array',
            'slot_days.*' => 'integer|between:0,6',
        ], ['slot_times.regex' => 'সময় ২৪ ঘণ্টার হিসাবে কমা দিয়ে লিখুন, যেমন 10:00, 20:30', 'footer.not_regex' => '< বা > চিহ্ন YouTube নেয় না।']);
        $data['slot_times'] = collect(explode(',', (string) ($data['slot_times'] ?? '')))->map(fn ($time) => trim($time))->filter()
            ->map(fn ($time) => str_pad($time, 5, '0', STR_PAD_LEFT))->unique()->sort()->implode(',') ?: null;
        $data['slot_days'] = implode(',', $data['slot_days'] ?? []);
        $channel->update($data + ['active' => $request->boolean('active')]);

        return back()->with('ok', 'চ্যানেল সেভ হয়েছে।');
    }

    public function playlists(Channel $channel, GoogleClient $google)
    {
        try {
            $count = $google->loadPlaylists($channel);
        } catch (RuntimeException|ConnectionException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('ok', "$count টি প্লেলিস্ট পাওয়া গেছে।");
    }

    public function destroy(Channel $channel)
    {
        if ($channel->posts()->whereIn('status', Post::BUSY)->exists()) {
            return back()->withErrors('এই চ্যানেলে এখন পোস্ট চলছে, শেষ হলে মুছুন।');
        }
        $channel->posts->each->delete();
        $channel->delete();

        return back()->with('ok', 'চ্যানেল ও তার পোস্টের তালিকা মুছে ফেলা হয়েছে। প্ল্যাটফর্মের ভিডিও আগের মতোই আছে।');
    }

    private function client(string $provider): GoogleClient|FacebookClient
    {
        return app($provider === 'google' ? GoogleClient::class : FacebookClient::class);
    }
}
