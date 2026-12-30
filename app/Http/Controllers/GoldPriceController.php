<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GoldPriceController extends Controller
{
    private const BINANCE_TICKER_URL = 'https://api.binance.com/api/v3/ticker/price';

    private const BINANCE_KLINES_URL = 'https://api.binance.com/api/v3/klines';

    private const FX_URL = 'https://open.er-api.com/v6/latest/USD';

    private const TROY_OUNCE_GRAMS = 31.1034768;

    /**
     * Meneruskan harga emas per gram (IDR) dari Binance (PAXGUSDT) yang dikonversi ke IDR.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $price = Cache::remember('gold.price.fresh', 1, fn (): ?float => $this->fetchPrice());

        if ($price !== null) {
            Cache::forever('gold.price.last', $price);
        }

        $price ??= Cache::get('gold.price.last');

        abort_if($price === null, 503);

        $payload = ['price' => $price];

        if ($request->boolean('history')) {
            $history = Cache::get('gold.price.history.fresh');
            if (! is_array($history) || $history === []) {
                $history = $this->fetchHistory();
                if ($history !== []) {
                    Cache::put('gold.price.history.fresh', $history, 30);
                    Cache::forever('gold.price.history.last', $history);
                } else {
                    $history = Cache::get('gold.price.history.last', []);
                }
            }

            $payload['history'] = $history;
        }

        return response()->json($payload);
    }

    private function fetchPrice(): ?float
    {
        $usdToIdr = $this->fetchUsdToIdr();
        if ($usdToIdr === null) {
            return null;
        }

        try {
            $paxgPrice = Http::timeout(5)
                ->get(self::BINANCE_TICKER_URL, ['symbol' => 'PAXGUSDT'])
                ->throw()
                ->json('price');
        } catch (Throwable) {
            return null;
        }

        if (! is_numeric($paxgPrice)) {
            return null;
        }

        return ((float) $paxgPrice * $usdToIdr) / self::TROY_OUNCE_GRAMS;
    }

    /**
     * @return list<array{time: int, value: float}>
     */
    private function fetchHistory(): array
    {
        $usdToIdr = $this->fetchUsdToIdr();
        if ($usdToIdr === null) {
            return [];
        }

        try {
            $klines = Http::timeout(5)
                ->get(self::BINANCE_KLINES_URL, [
                    'symbol' => 'PAXGUSDT',
                    'interval' => '1m',
                    'limit' => 120,
                ])
                ->throw()
                ->json();
        } catch (Throwable) {
            return [];
        }

        if (! is_array($klines)) {
            return [];
        }

        $history = [];
        foreach ($klines as $kline) {
            if (! is_array($kline) || ! isset($kline[0], $kline[4]) || ! is_numeric($kline[4])) {
                continue;
            }

            $history[] = [
                'time' => intdiv((int) $kline[0], 1000),
                'value' => ((float) $kline[4] * $usdToIdr) / self::TROY_OUNCE_GRAMS,
            ];
        }

        return $history;
    }

    private function fetchUsdToIdr(): ?float
    {
        $rate = Cache::remember('gold.usd_idr.fresh', 3600, function (): ?float {
            try {
                $value = Http::timeout(5)
                    ->get(self::FX_URL)
                    ->throw()
                    ->json('rates.IDR');
            } catch (Throwable) {
                return null;
            }

            return is_numeric($value) && (float) $value > 0 ? (float) $value : null;
        });

        if ($rate !== null) {
            Cache::forever('gold.usd_idr.last', $rate);

            return $rate;
        }

        return Cache::get('gold.usd_idr.last');
    }
}
