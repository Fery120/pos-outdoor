<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available_in_indonesian(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke pos-outdoor')
            ->assertSee('Kata sandi')
            ->assertSee('Akses hanya untuk pengguna yang terdaftar.');
    }

    public function test_active_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->cashier()->create([
            'email' => 'kasir@example.test',
            'password' => 'password',
        ]);
        $sessionId = session()->getId();

        $this->post(route('login.store'), [
            'email' => '  KASIR@example.test ',
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());

        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Anda berhasil keluar.');

        $this->assertGuest();
    }

    public function test_invalid_credentials_are_rejected_with_an_indonesian_message(): void
    {
        User::factory()->create(['email' => 'kasir@example.test']);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'kasir@example.test',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::factory()->cashier()->create([
            'email' => 'nonaktif@example.test',
            'password' => 'password',
            'is_active' => false,
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'nonaktif@example.test',
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $payload = ['email' => 'unknown@example.test', 'password' => 'wrong-password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), $payload)
                ->assertRedirect(route('login'));
        }

        $this->post(route('login.store'), $payload)
            ->assertTooManyRequests()
            ->assertSee('Terlalu banyak percobaan')
            ->assertSee('Tunggu sebentar sebelum mencoba masuk kembali.');
    }

    public function test_successful_login_clears_the_failed_attempt_limit(): void
    {
        $user = User::factory()->cashier()->create([
            'email' => 'kasir@example.test',
            'password' => 'password',
        ]);
        $payload = ['email' => $user->email, 'password' => 'wrong-password'];

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), $payload)
                ->assertRedirect(route('login'));
        }

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), $payload)
                ->assertRedirect(route('login'));
        }

        $this->post(route('login.store'), $payload)->assertTooManyRequests();
    }

    public function test_authenticated_user_can_change_their_password(): void
    {
        $user = User::factory()->cashier()->create(['password' => 'password-lama']);
        $this->actingAs($user);

        $this->put(route('profile.password.update'), [
            'current_password' => 'password-lama',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect();

        $this->assertTrue(password_verify('password-baru-123', $user->fresh()->password));
    }

    public function test_registration_page_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
