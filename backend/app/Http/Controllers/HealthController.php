<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    /** Reports whether the database is reachable and typo-tolerant search is available. */
    public function __invoke(): JsonResponse
    {
        try {
            $similarity = (float) DB::scalar('SELECT similarity(?, ?)', ['minecraft', 'minecarft']);
        } catch (QueryException $e) {
            report($e);

            return response()->json(['status' => 'unavailable'], 503);
        }

        return response()->json([
            'status' => 'ok',
            'search' => $similarity > 0.3 ? 'ok' : 'degraded',
        ]);
    }
}
