<?php

namespace App\Http\Controllers;

use App\Models\Overtime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OvertimeController extends Controller
{
    // Simpan lembur baru atau perbarui lembur pada tanggal yang sama
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:2026-11-01'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'ijin' => ['required', 'boolean'],
            'hari_libur' => ['required', 'boolean'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            // Boleh lebih kecil dari jam mulai (lembur melewati tengah malam)
            'jam_selesai' => ['required', 'date_format:H:i', 'different:jam_mulai'],
        ], [
            'jam_selesai.different' => 'Jam selesai tidak boleh sama dengan jam mulai.',
        ]);

        $overtime = Overtime::updateOrCreate(['tanggal' => $data['tanggal']], $data);

        return response()->json($overtime);
    }

    public function destroy(string $tanggal): Response
    {
        Overtime::where('tanggal', $tanggal)->delete();

        return response()->noContent();
    }
}
