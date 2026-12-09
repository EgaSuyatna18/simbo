<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoldPriceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_price_is_closed_when_locked(): void
    {
        $this->getJson('/harga-emas')->assertRedirect('/');
    }

    public function test_returns_price_from_source(): void
    {
        Http::fake(['xaus.com/*' => Http::response(['xau' => ['price' => 2230891.455]])]);

        $this->withSession(['unlocked' => true])
            ->getJson('/harga-emas')
            ->assertOk()
            ->assertExactJson(['price' => 2230891.455]);
    }

    public function test_falls_back_to_last_known_price_when_source_fails(): void
    {
        Cache::forever('gold.price.last', 2200000.0);
        Http::fake(['xaus.com/*' => Http::response('', 500)]);

        $this->withSession(['unlocked' => true])
            ->getJson('/harga-emas')
            ->assertOk()
            ->assertExactJson(['price' => 2200000]);
    }

    public function test_unavailable_when_source_fails_and_nothing_cached(): void
    {
        Http::fake(['xaus.com/*' => Http::response('', 500)]);

        $this->withSession(['unlocked' => true])->getJson('/harga-emas')->assertServiceUnavailable();
    }
}
