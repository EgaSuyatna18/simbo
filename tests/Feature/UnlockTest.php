<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UnlockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['gate.password' => 'abc123']);
    }

    public function test_main_page_shows_lock_screen_when_locked(): void
    {
        $this->get('/')->assertOk()->assertViewIs('lock')->assertDontSee('abc123');
    }

    public function test_data_routes_are_closed_when_locked(): void
    {
        $this->get('/export')->assertRedirect('/');
        $this->post('/mbo')->assertUnauthorized();
        $this->delete('/mbo/2026-12-01')->assertUnauthorized();
        $this->post('/overtime')->assertUnauthorized();
        $this->delete('/overtime/2026-12-01')->assertUnauthorized();
    }

    #[DataProvider('correctPasswords')]
    public function test_correct_password_unlocks(string $typed): void
    {
        $this->postJson('/unlock', ['password' => $typed])
            ->assertNoContent()
            ->assertSessionHas('unlocked', true);
    }

    public static function correctPasswords(): array
    {
        return [
            'as written' => ['abc123'],
            'typed while holding shift' => ['ABC!@#'],
        ];
    }

    public function test_wrong_password_stays_locked(): void
    {
        $this->postJson('/unlock', ['password' => 'ABC'])
            ->assertUnauthorized()
            ->assertSessionMissing('unlocked');
    }

    public function test_empty_configured_password_never_unlocks(): void
    {
        config(['gate.password' => null]);

        $this->postJson('/unlock', ['password' => 'abc123'])->assertUnauthorized();
    }

    public function test_attempts_are_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/unlock', ['password' => 'x'])->assertUnauthorized();
        }

        $this->postJson('/unlock', ['password' => 'x'])->assertTooManyRequests();
    }

    public function test_logout_clears_unlocked_session(): void
    {
        $this->withSession(['unlocked' => true])
            ->post('/logout')
            ->assertRedirect('/')
            ->assertSessionMissing('unlocked');
    }
}
