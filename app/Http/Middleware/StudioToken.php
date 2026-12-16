<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StudioToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = Setting::get('studio_token_hash');
        $given = hash('sha256', (string) $request->bearerToken());
        abort_unless($expected && hash_equals($expected, $given), 401, 'টোকেন ঠিক নেই।');

        return $next($request);
    }
}
