<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GoldPriceController extends Controller
{
    private const SOURCE_URL = 'https://xaus.com/api/v1/spot';

    /**
     * Meneruskan harga emas per gram (IDR) dari xaus.com, agar browser hanya berhubungan dengan server ini.
     */
    public function __invoke(): JsonResponse
    {
        $price = Cache::remember('gold.price.fresh', 1, fn (): ?float => $this->fetchPrice());

        if ($price !== null) {
            Cache::forever('gold.price.last', $price);
        }

        $price ??= Cache::get('gold.price.last');

        abort_if($price === null, 503);

        return response()->json(['price' => $price]);
    }

    private function fetchPrice(): ?float
    {
        try {
            $price = Http::timeout(5)
                ->get(self::SOURCE_URL, ['currency' => 'IDR', 'unit' => 'gram'])
                ->throw()
                ->json('xau.price');
        } catch (Throwable) {
            return null;
        }

        return is_numeric($price) ? (float) $price : null;
    }
}
