<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * Report whether the app is up and can reach its database.
     *
     * Returns 200 when the database answers and 503 when it does not,
     * so uptime monitors (Phase 11) can alert on the status code alone.
     */
    public function __invoke(): JsonResponse
    {
        $db = $this->databaseIsReachable();

        return response()
            ->json([
                'status' => $db ? 'ok' : 'error',
                'db' => $db,
            ], $db ? 200 : 503)
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function databaseIsReachable(): bool
    {
        try {
            DB::connection()->select('select 1');

            return true;
        } catch (Throwable) {
            // Never expose connection details in a public endpoint.
            return false;
        }
    }
}
