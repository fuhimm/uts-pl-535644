<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Monolog\Formatter\JsonFormatter;
use Tests\TestCase;

class HealthAndLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_200_when_database_and_cache_are_healthy(): void
    {
        $response = $this->getJson('/health');

        $response->assertStatus(200)
            ->assertExactJson([
                'status' => 'healthy',
                'checks' => [
                    'database' => 'ok',
                    'cache' => 'ok',
                ],
            ]);
    }

    public function test_health_endpoint_returns_503_when_database_fails(): void
    {
        Log::spy();

        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(new \RuntimeException('SQLSTATE[08006] Connection refused'));
        DB::shouldReceive('purge')->once();

        $response = $this->getJson('/health');

        $response->assertStatus(503)
            ->assertExactJson([
                'status' => 'unhealthy',
                'checks' => [
                    'database' => 'fail',
                    'cache' => 'ok',
                ],
            ]);

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                return $context['event'] === 'health.database_connection_failed'
                    && $context['component'] === 'database'
                    && str_contains($context['reason'], 'Connection refused');
            });
    }

    public function test_health_endpoint_returns_503_when_cache_fails(): void
    {
        Log::spy();

        Cache::shouldReceive('put')
            ->once()
            ->andThrow(new \RuntimeException('Cache store unavailable'));

        $response = $this->getJson('/health');

        $response->assertStatus(503)
            ->assertExactJson([
                'status' => 'unhealthy',
                'checks' => [
                    'database' => 'ok',
                    'cache' => 'fail',
                ],
            ]);

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                return $context['event'] === 'health.cache_check_failed'
                    && $context['component'] === 'cache'
                    && str_contains($context['reason'], 'Cache store unavailable');
            });
    }

    public function test_creating_internship_writes_structured_info_log_without_pii(): void
    {
        Log::spy();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/internships', [
            'student_name' => 'Ahmad Fahim',
            'company_name' => 'PT Telkom Indonesia',
            'position' => 'DevOps Intern',
            'start_date' => '2026-11-01',
            'status' => 'Pending',
        ]);

        $response->assertStatus(201);

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(function (string $message, array $context) use ($user): bool {
                $serialized = json_encode($context);

                return $context['event'] === 'internship.created'
                    && $context['actor_user_id'] === $user->id
                    && $context['action'] === 'create_internship'
                    && ! str_contains($serialized, 'Ahmad Fahim')
                    && ! str_contains($serialized, $user->email);
            });
    }

    public function test_validation_failure_writes_structured_warning_log_without_raw_input(): void
    {
        Log::spy();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/internships', [
            'student_name' => '',
            'company_name' => 'Rahasia Pribadi',
            'position' => '',
            'start_date' => 'bukan-tanggal',
            'status' => 'TidakValid',
        ]);

        $response->assertStatus(422);

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context) use ($user): bool {
                $serialized = json_encode($context);

                return $context['event'] === 'internship.validation_failed'
                    && $context['actor_user_id'] === $user->id
                    && $context['action'] === 'create_internship'
                    && in_array('student_name', $context['invalid_fields'], true)
                    && ! str_contains($serialized, 'Rahasia Pribadi');
            });
    }

    public function test_stderr_logging_channel_uses_json_formatter(): void
    {
        $stderrConfig = config('logging.channels.stderr');

        $this->assertSame('php://stderr', $stderrConfig['handler_with']['stream']);
        $this->assertSame(JsonFormatter::class, $stderrConfig['formatter']);
    }
}
