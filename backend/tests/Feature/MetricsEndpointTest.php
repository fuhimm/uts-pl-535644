<?php

namespace Tests\Feature;

use App\Models\Internship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MetricsEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_metrics_endpoint_exposes_counter_and_histogram_with_route_pattern(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $internship = Internship::create([
            'student_name' => 'Ahmad Fahim',
            'company_name' => 'PT Telkom Indonesia',
            'position' => 'DevOps Intern',
            'start_date' => '2026-11-01',
            'status' => 'Diterima',
        ]);

        // Kirim 2 request ke detail item dengan ID dinamis
        $this->getJson("/api/internships/{$internship->id}")->assertStatus(200);
        $this->getJson("/api/internships/{$internship->id}")->assertStatus(200);

        $response = $this->get('/metrics');

        $response->assertStatus(200);
        $body = $response->getContent();

        $this->assertStringContainsString('http_requests_total', $body);
        $this->assertStringContainsString('http_request_duration_seconds_bucket', $body);
        $this->assertStringContainsString(
            'http_requests_total{method="GET",route="/api/internships/{internship}",status="200"} 2',
            $body
        );
        // Pastikan path mentah berisi ID tidak pernah menjadi label (cegah kardinalitas tak terbatas)
        $this->assertStringNotContainsString("/api/internships/{$internship->id}", $body);
    }
}
