<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

/**
 * Starts the daily search alerts from outside, for hosts where the site sleeps
 * and can't run its own schedule. GitHub calls this every morning, see
 * .github/workflows/daily-alerts.yml.
 */
class DailyTaskController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $token = config('app.daily_task_token');

        // "Not found" rather than "forbidden", so it can't be discovered.
        // hash_equals takes equally long for every wrong guess.
        abort_unless($token && hash_equals($token, (string) $request->bearerToken()), 404);

        // The queue worker runs it, so the caller doesn't wait. Calling twice
        // is harmless: each listing is only reported once.
        Artisan::queue('searches:notify');

        return response('Started.', 202);
    }
}
