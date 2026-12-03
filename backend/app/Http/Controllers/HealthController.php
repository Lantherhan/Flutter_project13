<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDOException;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1');
        } catch (PDOException $exception) {
            Log::error('health.database_unavailable', [
                'exception_class' => get_class($exception),
            ]);

            return response()->json([
                'status' => 'degraded',
                'checks' => ['database' => 'unavailable'],
            ], 503);
        }

        return response()->json([
            'status' => 'ok',
            'checks' => ['database' => 'ok'],
        ]);
    }
}
