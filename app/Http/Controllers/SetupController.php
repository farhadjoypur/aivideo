<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** First run without shell access: creates the tables and the only account. */
class SetupController extends Controller
{
    public function show()
    {
        $this->onlyOnce();

        return view('setup');
    }

    public function store(Request $request)
    {
        $this->onlyOnce();
        $data = $request->validate([
            'key' => 'required|string',
            'name' => 'required|string|max:80',
            'email' => 'required|email|max:190',
            'password' => 'required|string|min:10|confirmed',
        ]);
        if (! hash_equals((string) config('autocaster.setup_key'), $data['key'])) {
            throw ValidationException::withMessages(['key' => '.env ফাইলের SETUP_KEY-এর সাথে মিলছে না।']);
        }

        Artisan::call('migrate', ['--force' => true]);
        Auth::login(User::create($request->only('name', 'email', 'password')));
        $request->session()->regenerate();

        return redirect()->route('settings')->with('ok', 'সেটআপ হয়েছে। এবার Google ও Facebook অ্যাপের তথ্য দিন।');
    }

    private function onlyOnce(): void
    {
        abort_if(Schema::hasTable('users') && User::exists(), 404);
        abort_if(strlen((string) config('autocaster.setup_key')) < 12, 503, '.env ফাইলে অন্তত ১২ অক্ষরের SETUP_KEY দিন।');
    }
}
