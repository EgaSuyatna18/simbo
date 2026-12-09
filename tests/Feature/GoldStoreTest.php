<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoldStoreTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'price' => 2230891,
            'weight' => 5,
            'unit' => 'gram',
            'merek' => 'Antam',
            'keterangan' => 'Batangan',
            'tanggal_beli' => '2026-12-09 19:30:45',
        ];
    }

    public function test_gold_routes_are_closed_when_locked(): void
    {
        $this->postJson('/gold', $this->validPayload())->assertUnauthorized();
        $this->get('/gold')->assertRedirect('/');
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidFields')]
    public function test_invalid_data_is_rejected(string $field, array $override): void
    {
        $this->withSession(['unlocked' => true])
            ->postJson('/gold', array_merge($this->validPayload(), $override))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function invalidFields(): array
    {
        return [
            'price must be an integer' => ['price', ['price' => 'abc']],
            'price cannot be negative' => ['price', ['price' => -1]],
            'weight must be at least 1' => ['weight', ['weight' => 0]],
            'unit must be listed' => ['unit', ['unit' => 'pound']],
            'merek is required' => ['merek', ['merek' => '']],
            'merek is limited to 255 characters' => ['merek', ['merek' => str_repeat('a', 256)]],
            'keterangan is required' => ['keterangan', ['keterangan' => '']],
            'tanggal_beli must be a date' => ['tanggal_beli', ['tanggal_beli' => 'kemarin sore']],
            'tanggal_beli is required' => ['tanggal_beli', ['tanggal_beli' => '']],
        ];
    }
}
