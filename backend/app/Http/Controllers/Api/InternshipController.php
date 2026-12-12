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
}
