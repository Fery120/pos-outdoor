<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_aggregated_operational_metrics_and_low_availability(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 14:30:00', config('app.timezone')));
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create(['name' => 'Pelanggan Dashboard']);
        $dueToday = Rental::factory()->for($customer)->create([
            'code' => 'RNT-DUE-TODAY',
            'due_at' => now()->addHour(),
        ]);
        $overdue = Rental::factory()->create([
            'code' => 'RNT-OVERDUE',
            'due_at' => now()->subHour(),
        ]);
        Rental::factory()->create([
            'status' => RentalStatus::Returned,
            'due_at' => now()->subHour(),
        ]);
        $criticalItem = Item::factory()->create([
            'name' => 'Tenda stok kritis',
            'code' => 'TEN-CRITICAL',
            'stock_total' => 2,
        ]);
        RentalItem::factory()->for($dueToday)->for($criticalItem)->create(['qty' => 1]);
        Payment::factory()->for($dueToday)->for($cashier, 'user')->create([
            'type' => PaymentType::Payment,
            'method' => PaymentMethod::Cash,
            'amount' => 12000,
            'paid_at' => now()->setTime(10, 0),
        ]);
        Payment::factory()->for($dueToday)->for($cashier, 'user')->create([
            'type' => PaymentType::DepositIn,
            'amount' => 50000,
            'paid_at' => now()->setTime(11, 0),
        ]);
        Payment::factory()->for($overdue)->for($cashier, 'user')->create([
            'type' => PaymentType::Payment,
            'amount' => 90000,
            'paid_at' => now()->subDay(),
        ]);
        $this->actingAs($cashier);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Sewa aktif')
            ->assertSee('Jatuh tempo hari ini')
            ->assertSee('Terlambat')
            ->assertSee('Rp 12.000')
            ->assertSee('Tenda stok kritis')
            ->assertSee('Tersedia 1')
            ->assertSee('RNT-DUE-TODAY')
            ->assertSee('RNT-OVERDUE');

        $this->assertSame(2, $response->viewData('activeCount'));
        $this->assertSame(1, $response->viewData('dueTodayCount'));
        $this->assertSame(1, $response->viewData('overdueCount'));
        $this->assertSame(12000, $response->viewData('revenueToday'));
    }
}
