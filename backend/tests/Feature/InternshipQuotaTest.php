<?php

namespace Tests\Feature;

use App\Models\Internship;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InternshipQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_fourth_active_internship_for_same_student_is_rejected_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Internship::create([
            'student_name' => 'Budi Kuota',
            'company_name' => 'PT Perusahaan Satu',
            'position' => 'Backend Intern',
            'start_date' => '2026-11-01',
            'status' => 'Pending',
        ]);
        Internship::create([
            'student_name' => 'Budi Kuota',
            'company_name' => 'PT Perusahaan Dua',
            'position' => 'Frontend Intern',
            'start_date' => '2026-11-05',
            'status' => 'Diterima',
        ]);
        Internship::create([
            'student_name' => 'Budi Kuota',
            'company_name' => 'PT Perusahaan Tiga',
            'position' => 'DevOps Intern',
            'start_date' => '2026-11-10',
            'status' => 'Pending',
        ]);

        // Pencocokan case-insensitive & trimmed: pengajuan aktif ke-4 wajib ditolak 422
        $response = $this->postJson('/api/internships', [
            'student_name' => '  budi kuota ',
            'company_name' => 'PT Perusahaan Empat',
            'position' => 'SRE Intern',
            'start_date' => '2026-12-01',
            'status' => 'Pending',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['student_name']);
    }

    public function test_completed_internships_do_not_count_toward_active_quota(): void
    {
        Sanctum::actingAs(User::factory()->create());

        // 2 aktif + 2 selesai = tetap boleh menambah pengajuan aktif ke-3
        Internship::create([
            'student_name' => 'Siti Lulus',
            'company_name' => 'PT Alpha',
            'position' => 'QA Intern',
            'start_date' => '2026-01-10',
            'status' => 'Selesai',
        ]);
        Internship::create([
            'student_name' => 'Siti Lulus',
            'company_name' => 'PT Beta',
            'position' => 'Data Intern',
            'start_date' => '2026-04-10',
            'status' => 'Selesai',
        ]);
        Internship::create([
            'student_name' => 'Siti Lulus',
            'company_name' => 'PT Gamma',
            'position' => 'Backend Intern',
            'start_date' => '2026-10-01',
            'status' => 'Pending',
        ]);
        Internship::create([
            'student_name' => 'Siti Lulus',
            'company_name' => 'PT Delta',
            'position' => 'Cloud Intern',
            'start_date' => '2026-10-15',
            'status' => 'Diterima',
        ]);

        $response = $this->postJson('/api/internships', [
            'student_name' => 'Siti Lulus',
            'company_name' => 'PT Epsilon',
            'position' => 'Security Intern',
            'start_date' => '2026-11-20',
            'status' => 'Pending',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.company_name', 'PT Epsilon');
    }

    public function test_updating_completed_internship_to_active_when_quota_full_is_rejected_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $activeOne = Internship::create([
            'student_name' => 'Andi Reaktivasi',
            'company_name' => 'PT Satu',
            'position' => 'Backend Intern',
            'start_date' => '2026-11-01',
            'status' => 'Pending',
        ]);
        Internship::create([
            'student_name' => 'Andi Reaktivasi',
            'company_name' => 'PT Dua',
            'position' => 'Frontend Intern',
            'start_date' => '2026-11-02',
            'status' => 'Diterima',
        ]);
        Internship::create([
            'student_name' => 'Andi Reaktivasi',
            'company_name' => 'PT Tiga',
            'position' => 'Mobile Intern',
            'start_date' => '2026-11-03',
            'status' => 'Pending',
        ]);
        $completed = Internship::create([
            'student_name' => 'Andi Reaktivasi',
            'company_name' => 'PT Lama',
            'position' => 'Support Intern',
            'start_date' => '2026-01-01',
            'status' => 'Selesai',
        ]);

        // Reaktivasi entri Selesai -> Pending saat 3 aktif sudah terisi wajib ditolak 422
        $this->putJson("/api/internships/{$completed->id}", [
            'status' => 'Pending',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['student_name']);

        // Memperbarui entri aktif yang sama (Pending -> Diterima) tetap diizinkan (200 OK)
        $this->putJson("/api/internships/{$activeOne->id}", [
            'status' => 'Diterima',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'Diterima');
    }

    public function test_duplicate_student_company_position_is_rejected_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Internship::create([
            'student_name' => 'Dina Unik',
            'company_name' => 'PT Telkom Indonesia',
            'position' => 'DevOps Intern',
            'start_date' => '2026-11-01',
            'status' => 'Pending',
        ]);

        $response = $this->postJson('/api/internships', [
            'student_name' => 'Dina Unik',
            'company_name' => 'PT Telkom Indonesia',
            'position' => 'DevOps Intern',
            'start_date' => '2026-12-01',
            'status' => 'Pending',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['company_name']);
    }

    public function test_database_enforces_unique_constraint_on_student_company_position(): void
    {
        Internship::create([
            'student_name' => 'Raka DB',
            'company_name' => 'PT Bank Mandiri',
            'position' => 'Data Engineer Intern',
            'start_date' => '2026-11-01',
            'status' => 'Pending',
        ]);

        $this->expectException(QueryException::class);

        Internship::create([
            'student_name' => 'Raka DB',
            'company_name' => 'PT Bank Mandiri',
            'position' => 'Data Engineer Intern',
            'start_date' => '2026-12-01',
            'status' => 'Diterima',
        ]);
    }
}
