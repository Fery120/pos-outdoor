<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_design_guide_is_only_available_in_the_local_environment(): void
    {
        app()->detectEnvironment(fn (): string => 'testing');

        $this->get('/_design')->assertNotFound();

        app()->detectEnvironment(fn (): string => 'local');

        $this->get('/_design')
            ->assertOk()
            ->assertSee('Panduan desain')
            ->assertSee('Toast sukses')
            ->assertSee('Pembayaran lunas')
            ->assertSee('Kode transaksi');
    }

    public function test_home_page_uses_the_responsive_app_shell(): void
    {
        $this->actingAs(User::factory()->cashier()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Navigasi utama')
            ->assertSee('Navigasi bawah')
            ->assertSee('Cari transaksi atau pelanggan')
            ->assertSee('Beranda');
    }

    public function test_admin_navigation_includes_admin_only_sections(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('Laporan')
            ->assertSee('Pengguna')
            ->assertSee('Pengaturan');
    }

    public function test_cashier_navigation_hides_admin_only_sections(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Laporan')
            ->assertDontSee('Pengguna')
            ->assertDontSee('Pengaturan');
    }
}
