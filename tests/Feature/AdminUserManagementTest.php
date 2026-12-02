<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_receives_forbidden_response_for_user_management(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_and_update_users(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('admin.users.store'), [
            'name' => 'Kasir Baru',
            'email' => 'baru@example.test',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
            'role' => 'cashier',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('email', 'baru@example.test')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Kasir Baru',
            'role' => 'cashier',
            'is_active' => true,
        ]);
        $this->assertNotSame('password-baru-123', $user->password);

        $this->put(route('admin.users.update', $user), [
            'name' => 'Kasir Diperbarui',
            'email' => 'baru@example.test',
            'role' => 'admin',
            'is_active' => '1',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Kasir Diperbarui',
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_deactivate_another_user_but_not_themself(): void
    {
        $admin = User::factory()->admin()->create();
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($admin);

        $this->patch(route('admin.users.deactivate', $cashier))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['id' => $cashier->id, 'is_active' => false]);

        $this->from(route('admin.users.index'))
            ->patch(route('admin.users.deactivate', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true, 'role' => 'admin']);
    }

    public function test_admin_cannot_demote_themself(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->from(route('admin.users.index'))
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'cashier',
                'is_active' => '1',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => UserRole::Admin->value, 'is_active' => true]);
    }

    public function test_admin_can_change_another_admin_while_remaining_active(): void
    {
        $firstAdmin = User::factory()->admin()->create();
        $secondAdmin = User::factory()->admin()->create();
        $this->actingAs($firstAdmin);

        $this->put(route('admin.users.update', $secondAdmin), [
            'name' => $secondAdmin->name,
            'email' => $secondAdmin->email,
            'role' => 'cashier',
            'is_active' => '1',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['id' => $firstAdmin->id, 'role' => 'admin', 'is_active' => true]);
        $this->assertDatabaseHas('users', ['id' => $secondAdmin->id, 'role' => 'cashier', 'is_active' => true]);
    }

    public function test_disabled_authenticated_user_is_logged_out_on_the_next_protected_request(): void
    {
        $cashier = User::factory()->cashier()->create(['is_active' => false]);

        $this->actingAs($cashier)
            ->get('/')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
