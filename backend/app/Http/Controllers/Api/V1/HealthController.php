<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('select 1');
        } catch (\Throwable) {
            return response()->json(['status' => 'error', 'database' => 'unreachable'], 503);
        }

        return response()->json([
            'status' => 'ok',
            'database' => 'connected',
            'time' => now()->toIso8601String(),
        ]);
    }
}
