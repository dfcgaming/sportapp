<?php

namespace Tests\Feature;

use App\Models\Availability;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_weekly_blocks_show_shared_one_hour_slots(): void
    {
        Carbon::setTestNow('2026-11-30 09:00:00');
        $alice = User::create(['username' => 'alice', 'password' => Hash::make('a secure passphrase')]);
        $bob = User::create(['username' => 'bob', 'password' => Hash::make('another secure passphrase')]);
        Availability::create(['user_id' => $alice->id, 'weekday' => 1, 'start_time' => '08:00', 'end_time' => '16:00', 'recurring' => true]);
        Availability::create(['user_id' => $bob->id, 'weekday' => 1, 'start_time' => '09:00', 'end_time' => '12:00', 'recurring' => true]);

        $response = $this->actingAs($alice)->get('/');

        $response->assertOk()->assertSee('09:00')->assertSee('10:00')->assertSee('11:00')->assertDontSee('08:00 · 1h');
    }

    public function test_users_can_sign_in_with_username_and_password(): void
    {
        User::create(['username' => 'alice', 'password' => Hash::make('a secure passphrase')]);

        $this->post('/login', ['username' => 'alice', 'password' => 'a secure passphrase'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::where('username', 'alice')->first());
    }
}
