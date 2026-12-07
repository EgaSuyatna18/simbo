<?php

namespace App\Http\Controllers;

use App\Models\Mbo;
use App\Models\Overtime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MboController extends Controller
{
    public function index(): View
    {
        return view('index', [
            'mbo' => Mbo::get()->keyBy('tanggal'),
            'default' => config('mbo'),
            'karyawan' => config('karyawan'),
            'lembur' => Overtime::get()->keyBy('tanggal'),
        ]);
    }

    // Tanggal diaktifkan: simpan ke tabel mbo
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:2026-11-01'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'nilai' => ['nullable', 'integer', 'between:0,2147483647'],
        ]);

        // Nilai yang dikosongkan memakai nilai bawaan
        $data['nilai'] ??= config('mbo.nilai');

        $mbo = Mbo::updateOrCreate(['tanggal' => $data['tanggal']], $data);

        return response()->json($mbo, 201);
    }

    // Tanggal dinonaktifkan: hapus dari tabel mbo
    public function destroy(string $tanggal): Response
    {
        Mbo::where('tanggal', $tanggal)->delete();

        return response()->noContent();
    }
}
