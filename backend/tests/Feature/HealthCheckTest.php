<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDOException;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_reports_database_readiness(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database', 'ok');
    }

    public function test_health_reports_database_failure_without_exposing_details(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(new PDOException('database password should not leak'));
        Log::shouldReceive('error')
            ->once()
            ->with('health.database_unavailable', [
                'exception_class' => PDOException::class,
            ]);

        $this->getJson('/api/health')
            ->assertServiceUnavailable()
            ->assertJsonPath('status', 'degraded')
            ->assertJsonPath('checks.database', 'unavailable')
            ->assertDontSee('password should not leak');
    }
}
