<?php

namespace App\Http\Controllers;

use App\Models\Merek;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class MerekController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Merek::query()->orderBy('id')->get(['id', 'nama_merek']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_merek' => ['required', 'string', 'max:255', Rule::unique('merek', 'nama_merek')],
        ]);

        $merek = Merek::create([
            'nama_merek' => trim($validated['nama_merek']),
        ]);

        return response()->json([
            'data' => $merek->only(['id', 'nama_merek']),
        ], 201);
    }

    public function update(Request $request, Merek $merek): JsonResponse
    {
        $validated = $request->validate([
            'nama_merek' => [
                'required',
                'string',
                'max:255',
                Rule::unique('merek', 'nama_merek')->ignore($merek->id),
            ],
        ]);

        $merek->update([
            'nama_merek' => trim($validated['nama_merek']),
        ]);

        return response()->json([
            'data' => $merek->only(['id', 'nama_merek']),
        ]);
    }

    public function destroy(Merek $merek): Response
    {
        $merek->delete();

        return response()->noContent();
    }
}
