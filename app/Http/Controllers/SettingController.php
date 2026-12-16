<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\PostRunner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    private const PLAIN = ['google_client_id', 'facebook_app_id', 'facebook_config_id', 'notify_email', 'keep_days'];

    private const SECRET = ['google_client_secret', 'facebook_app_secret'];

    public function edit()
    {
        if (! Setting::get('cron_key')) {
            Setting::put('cron_key', Str::random(40));
        }

        return view('settings', [
            'values' => collect(self::PLAIN)->mapWithKeys(fn ($name) => [$name => Setting::get($name)]),
            'saved' => collect(self::SECRET)->mapWithKeys(fn ($name) => [$name => (bool) Setting::get($name)]),
            'cronUrl' => route('cron', Setting::get('cron_key')),
            'pending' => $this->pendingMigrations(),
            'hasToken' => (bool) Setting::get('studio_token_hash'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'google_client_id' => 'nullable|string|max:255',
            'google_client_secret' => 'nullable|string|max:255',
            'facebook_app_id' => 'nullable|digits_between:5,30',
            'facebook_app_secret' => 'nullable|string|max:255',
            'facebook_config_id' => 'nullable|digits_between:5,30',
            'notify_email' => 'nullable|email',
            'keep_days' => 'nullable|integer|min:0|max:365',
        ]);
        foreach (self::PLAIN as $name) {
            Setting::put($name, isset($data[$name]) ? trim((string) $data[$name]) : null);
        }
        // Secrets are never shown again, so an empty box means "keep the saved one".
        foreach (self::SECRET as $name) {
            if (! empty($data[$name])) {
                Setting::put($name, trim($data[$name]));
            }
        }

        return back()->with('ok', 'সেটিংস সেভ হয়েছে।');
    }

    public function studioToken()
    {
        $token = Str::random(48);
        Setting::put('studio_token_hash', hash('sha256', $token));

        return back()->with('token', $token);
    }

    /** After uploading a newer version to a host without shell access. */
    public function upgrade()
    {
        Artisan::call('migrate', ['--force' => true]);

        return back()->with('ok', 'ডাটাবেস আপডেট হয়েছে।');
    }

    private function pendingMigrations(): bool
    {
        $migrator = app('migrator');
        $files = $migrator->getMigrationFiles(database_path('migrations'));

        return (bool) array_diff(array_keys($files), $migrator->getRepository()->getRan());
    }

    /** For hosts whose cron can only open a URL. */
    public function cron(string $key, PostRunner $runner)
    {
        $expected = Setting::get('cron_key');
        abort_unless($expected && hash_equals($expected, $key), 404);
        ignore_user_abort(true);
        @set_time_limit(1200);

        return response($runner->run()." ok\n")->header('Content-Type', 'text/plain');
    }
}
