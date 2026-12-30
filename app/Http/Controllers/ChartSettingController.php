<?php

namespace App\Http\Controllers;

use App\Models\ChartSetting;
use App\Services\StargoldScraperService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChartSettingController extends Controller
{
    public function __construct(public StargoldScraperService $scraper) {}

    public function index(Request $request): JsonResponse
    {
        $binance = ChartSetting::firstOrCreate(
            ['key' => 'binance:PAXGUSDT'],
            ['source' => 'binance', 'enabled' => true],
        );

        $this->scraper->syncIfNeeded($request->boolean('refresh'));

        $stargold = ChartSetting::query()
            ->where('source', 'stargold')
            ->orderBy('merek')
            ->orderBy('gram')
            ->get(['key', 'merek', 'gram', 'price_per_gram', 'enabled'])
            ->groupBy('merek')
            ->map(fn ($items, $merek): array => [
                'merek' => $merek,
                'items' => $items->values()->all(),
            ])
            ->values()
            ->all();

        return response()->json([
            'binance' => [
                'key' => $binance->key,
                'enabled' => $binance->enabled,
            ],
            'stargold' => $stargold,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'exists:chart_settings,key'],
            'enabled' => ['required', 'boolean'],
        ]);

        $setting = ChartSetting::where('key', $validated['key'])->firstOrFail();
        $setting->update(['enabled' => $validated['enabled']]);

        return response()->json([
            'data' => $setting->only(['key', 'source', 'merek', 'gram', 'price_per_gram', 'enabled']),
        ]);
    }
}
