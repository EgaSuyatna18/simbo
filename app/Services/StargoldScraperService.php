<?php

namespace App\Services;

use App\Models\ChartSetting;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class StargoldScraperService
{
    private const SOURCE_URL = 'https://stargold.id/price/';

    private const ALLOWED_BRANDS = ['STARGOLD', 'ANTAM'];

    public function syncIfNeeded(bool $force = false): void
    {
        if (! $force && Cache::has('stargold.buyback.scraped_at') && ChartSetting::where('source', 'stargold')->exists()) {
            return;
        }

        $items = $this->scrape();
        if ($items === []) {
            return;
        }

        ChartSetting::where('source', 'stargold')
            ->whereNotIn('merek', self::ALLOWED_BRANDS)
            ->delete();

        foreach ($items as $item) {
            $gramKey = rtrim(rtrim(number_format($item['gram'], 4, '.', ''), '0'), '.');
            $key = sprintf('stargold:%s:%s', $item['merek'], $gramKey);

            $setting = ChartSetting::firstOrNew(['key' => $key]);
            $setting->source = 'stargold';
            $setting->merek = $item['merek'];
            $setting->gram = $item['gram'];
            $setting->price_per_gram = $item['price_per_gram'];
            if (! $setting->exists) {
                $setting->enabled = false;
            }
            $setting->save();
        }

        Cache::put('stargold.buyback.scraped_at', now()->toIso8601String(), 900);
    }

    /**
     * @return list<array{merek: string, gram: float, price_per_gram: int}>
     */
    public function scrape(): array
    {
        try {
            $html = Http::timeout(10)->get(self::SOURCE_URL)->throw()->body();
        } catch (Throwable) {
            return [];
        }

        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new DOMXPath($dom);
        $tables = $xpath->query('//*[contains(@class,"compare-page-content-wrap")]//table');
        $headings = $xpath->query('//*[contains(@class,"compare-page-content-wrap")]//h2');

        if (! $tables || $tables->length === 0) {
            return [];
        }

        $results = [];
        for ($i = 0; $i < $tables->length; $i++) {
            $brandNode = $headings && $i < $headings->length ? $headings->item($i) : null;
            $brand = $brandNode ? strtoupper(trim(preg_replace('/\s+/', ' ', $brandNode->textContent))) : '';
            if (! in_array($brand, self::ALLOWED_BRANDS, true)) {
                continue;
            }

            $rows = $xpath->query('.//tr', $tables->item($i));
            if (! $rows) {
                continue;
            }

            foreach ($rows as $row) {
                $cells = $xpath->query('./td', $row);
                if (! $cells || $cells->length < 3) {
                    continue;
                }

                $gramText = trim($cells->item(0)->textContent);
                $buybackText = trim($cells->item(2)->textContent);

                $gram = (float) str_replace(',', '.', preg_replace('/[^0-9.,]/', '', $gramText));
                $buyback = (int) preg_replace('/[^0-9]/', '', $buybackText);

                if ($gram <= 0 || $buyback <= 0) {
                    continue;
                }

                $results[] = [
                    'merek' => $brand,
                    'gram' => $gram,
                    'price_per_gram' => (int) round($buyback / $gram),
                ];
            }
        }

        return $results;
    }
}
