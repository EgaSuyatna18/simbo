<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGoldRequest;
use App\Http\Requests\UpdateGoldRequest;
use App\Http\Resources\GoldResource;
use App\Models\Gold;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class GoldController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return GoldResource::collection(Gold::query()->orderBy('id')->get());
    }

    public function store(StoreGoldRequest $request): JsonResponse
    {
        // refresh() agar tanggal_beli yang diisi database ikut terbaca
        $gold = Gold::create($request->validated())->refresh();

        return (new GoldResource($gold))->response()->setStatusCode(201);
    }

    public function update(UpdateGoldRequest $request, Gold $gold): GoldResource
    {
        $gold->update($request->validated());

        return new GoldResource($gold);
    }

    public function destroy(Gold $gold): Response
    {
        $gold->delete();

        return response()->noContent();
    }
}
