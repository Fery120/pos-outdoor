<?php

namespace Tests\Feature;

use App\Enums\RentalStatus;
use App\Enums\UserRole;
use App\Models\Rental;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_is_local_only(): void
    {
        config(['app.env' => 'testing']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DemoSeeder hanya boleh dijalankan pada environment local.');

        app(DemoSeeder::class)->run();
    }

    public function test_local_demo_seeder_creates_repeatable_manual_test_data(): void
    {
        $application = app();
        $previousAppEnv = $application->environment();
        $previousEnv = $this->snapshotEnvironmentValue('ADMIN_EMAIL');
        $previousServer = $this->snapshotServerValue('ADMIN_EMAIL');
        $previousPassword = $this->snapshotEnvironmentValue('ADMIN_PASSWORD');
        $previousServerPassword = $this->snapshotServerValue('ADMIN_PASSWORD');

        try {
            $application->detectEnvironment(fn (): string => 'local');
            $_ENV['ADMIN_EMAIL'] = 'seed-admin@example.test';
            $_SERVER['ADMIN_EMAIL'] = 'seed-admin@example.test';
            $_ENV['ADMIN_PASSWORD'] = 'test-only-secret';
            $_SERVER['ADMIN_PASSWORD'] = 'test-only-secret';

            app(DemoSeeder::class)->run();
            app(DemoSeeder::class)->run();
        } finally {
            $application->detectEnvironment(fn (): string => $previousAppEnv);
            $this->restoreEnvironmentValue('ADMIN_EMAIL', $previousEnv);
            $this->restoreServerValue('ADMIN_EMAIL', $previousServer);
            $this->restoreEnvironmentValue('ADMIN_PASSWORD', $previousPassword);
            $this->restoreServerValue('ADMIN_PASSWORD', $previousServerPassword);
        }

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('categories', 5);
        $this->assertDatabaseCount('items', 25);
        $this->assertDatabaseCount('customers', 10);
        $this->assertDatabaseCount('rentals', 3);
        $this->assertDatabaseCount('rental_items', 3);
        $this->assertSame(2, Rental::query()->active()->count());
        $this->assertSame(1, Rental::query()->where('status', RentalStatus::Returned)->count());
        foreach (Rental::query()->get() as $rental) {
            $this->assertSame(
                $rental->subtotal - $rental->discount + $rental->late_fee + $rental->damage_fee + $rental->deposit_amount,
                $rental->grand_total,
            );
        }
        $this->assertDatabaseHas('users', [
            'email' => 'seed-admin@example.test',
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'kasir.demo@outdoor.local',
            'role' => UserRole::Cashier->value,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('rentals', ['code' => 'RNT-DEMO-OVERDUE']);
    }

    /**
     * @return array{exists: bool, value?: string}
     */
    private function snapshotEnvironmentValue(string $key): array
    {
        return [
            'exists' => array_key_exists($key, $_ENV),
            'value' => $_ENV[$key] ?? null,
        ];
    }

    /**
     * @return array{exists: bool, value?: string}
     */
    private function snapshotServerValue(string $key): array
    {
        return [
            'exists' => array_key_exists($key, $_SERVER),
            'value' => $_SERVER[$key] ?? null,
        ];
    }

    /**
     * @param  array{exists: bool, value?: string}  $snapshot
     */
    private function restoreEnvironmentValue(string $key, array $snapshot): void
    {
        if ($snapshot['exists']) {
            $_ENV[$key] = $snapshot['value'];

            return;
        }

        unset($_ENV[$key]);
    }

    /**
     * @param  array{exists: bool, value?: string}  $snapshot
     */
    private function restoreServerValue(string $key, array $snapshot): void
    {
        if ($snapshot['exists']) {
            $_SERVER[$key] = $snapshot['value'];

            return;
        }

        unset($_SERVER[$key]);
    }
}
