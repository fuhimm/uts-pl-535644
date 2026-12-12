<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Internship;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InternshipController extends Controller
{
    private const MAX_ACTIVE_INTERNSHIPS = 3;

    /** @var list<string> */
    private const ACTIVE_STATUSES = ['Pending', 'Diterima'];

    public function index(): JsonResponse
    {
        $internships = Internship::orderByDesc('id')->get();

        return response()->json([
            'message' => 'Daftar data magang berhasil diambil.',
            'data' => $internships,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'student_name' => ['required', 'string', 'max:255'],
                'company_name' => ['required', 'string', 'max:255'],
                'position' => ['required', 'string', 'max:255'],
                'start_date' => ['required', 'date'],
                'status' => ['required', Rule::in(['Pending', 'Diterima', 'Selesai'])],
            ]);
        } catch (ValidationException $e) {
            Log::warning('Validasi pembuatan data magang gagal', [
                'event' => 'internship.validation_failed',
                'actor_user_id' => $request->user()?->id,
                'action' => 'create_internship',
                'invalid_fields' => array_keys($e->errors()),
                'reason' => 'Payload permintaan tidak memenuhi aturan validasi',
            ]);

            throw $e;
        }

        $validated['student_name'] = trim($validated['student_name']);
        $validated['company_name'] = trim($validated['company_name']);
        $validated['position'] = trim($validated['position']);

        $this->ensureBusinessRules(
            $validated['student_name'],
            $validated['company_name'],
            $validated['position'],
            $validated['status']
        );

        $internship = Internship::create($validated);

        Log::info('Data magang baru berhasil disimpan', [
            'event' => 'internship.created',
            'actor_user_id' => $request->user()?->id,
            'action' => 'create_internship',
            'internship_id' => $internship->id,
            'status' => $internship->status,
            'reason' => 'Permintaan valid dan data magang tersimpan ke basis data',
        ]);

        return response()->json([
            'message' => 'Data magang berhasil ditambahkan.',
            'data' => $internship,
        ], 201);
    }

    public function show(Internship $internship): JsonResponse
    {
        return response()->json([
            'message' => 'Detail data magang berhasil diambil.',
            'data' => $internship,
        ], 200);
    }

    public function update(Request $request, Internship $internship): JsonResponse
    {
        try {
            $validated = $request->validate([
                'student_name' => ['sometimes', 'required', 'string', 'max:255'],
                'company_name' => ['sometimes', 'required', 'string', 'max:255'],
                'position' => ['sometimes', 'required', 'string', 'max:255'],
                'start_date' => ['sometimes', 'required', 'date'],
                'status' => ['sometimes', 'required', Rule::in(['Pending', 'Diterima', 'Selesai'])],
            ]);
        } catch (ValidationException $e) {
            Log::warning('Validasi pembaruan data magang gagal', [
                'event' => 'internship.validation_failed',
                'actor_user_id' => $request->user()?->id,
                'action' => 'update_internship',
                'internship_id' => $internship->id,
                'invalid_fields' => array_keys($e->errors()),
                'reason' => 'Payload pembaruan tidak memenuhi aturan validasi',
            ]);

            throw $e;
        }

        foreach (['student_name', 'company_name', 'position'] as $field) {
            if (array_key_exists($field, $validated)) {
                $validated[$field] = trim($validated[$field]);
            }
        }

        $targetStudent = $validated['student_name'] ?? $internship->student_name;
        $targetCompany = $validated['company_name'] ?? $internship->company_name;
        $targetPosition = $validated['position'] ?? $internship->position;
        $targetStatus = $validated['status'] ?? $internship->status;

        $this->ensureBusinessRules(
            $targetStudent,
            $targetCompany,
            $targetPosition,
            $targetStatus,
            $internship->id
        );

        $internship->update($validated);
        $updated = $internship->fresh();

        Log::info('Data magang berhasil diperbarui', [
            'event' => 'internship.updated',
            'actor_user_id' => $request->user()?->id,
            'action' => 'update_internship',
            'internship_id' => $updated->id,
            'status' => $updated->status,
            'reason' => 'Perubahan data magang valid dan tersimpan ke basis data',
        ]);

        return response()->json([
            'message' => 'Data magang berhasil diperbarui.',
            'data' => $updated,
        ], 200);
    }

    public function destroy(Request $request, Internship $internship): JsonResponse
    {
        $internshipId = $internship->id;
        $internship->delete();

        Log::info('Data magang berhasil dihapus', [
            'event' => 'internship.deleted',
            'actor_user_id' => $request->user()?->id,
            'action' => 'delete_internship',
            'internship_id' => $internshipId,
            'reason' => 'Permintaan penghapusan data magang oleh pengguna terautentikasi',
        ]);

        return response()->json([
            'message' => 'Data magang berhasil dihapus.',
        ], 200);
    }

    private function ensureBusinessRules(
        string $studentName,
        string $companyName,
        string $position,
        string $status,
        ?int $ignoreId = null
    ): void {
        $normalizedStudent = mb_strtolower(trim($studentName));
        $normalizedCompany = mb_strtolower(trim($companyName));
        $normalizedPosition = mb_strtolower(trim($position));

        $duplicateQuery = Internship::query()
            ->whereRaw('LOWER(TRIM(student_name)) = ?', [$normalizedStudent])
            ->whereRaw('LOWER(TRIM(company_name)) = ?', [$normalizedCompany])
            ->whereRaw('LOWER(TRIM(position)) = ?', [$normalizedPosition]);

        if ($ignoreId !== null) {
            $duplicateQuery->where('id', '!=', $ignoreId);
        }

        if ($duplicateQuery->exists()) {
            throw ValidationException::withMessages([
                'company_name' => [
                    'Pengajuan magang untuk mahasiswa, perusahaan, dan posisi tersebut sudah terdaftar.',
                ],
            ]);
        }

        if (! in_array($status, self::ACTIVE_STATUSES, true)) {
            return;
        }

        $activeQuery = Internship::query()
            ->whereRaw('LOWER(TRIM(student_name)) = ?', [$normalizedStudent])
            ->whereIn('status', self::ACTIVE_STATUSES);

        if ($ignoreId !== null) {
            $activeQuery->where('id', '!=', $ignoreId);
        }

        if ($activeQuery->count() >= self::MAX_ACTIVE_INTERNSHIPS) {
            throw ValidationException::withMessages([
                'student_name' => [
                    'Mahasiswa sudah mencapai batas maksimal 3 pengajuan magang aktif (Pending/Diterima).',
                ],
            ]);
        }
    }
}
