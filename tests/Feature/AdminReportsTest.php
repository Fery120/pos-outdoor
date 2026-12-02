<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_report_totals_match_seeded_payments_and_rental_items(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00', config('app.timezone')));
        $admin = User::factory()->admin()->create();
        $tent = Item::factory()->create(['code' => 'TEN-REPORT', 'name' => 'Tenda laporan']);
        $stove = Item::factory()->create(['code' => 'STV-REPORT', 'name' => 'Kompor laporan']);
        $activeRental = Rental::factory()->for($admin, 'user')->create([
            'status' => RentalStatus::Active,
            'start_at' => '2026-12-01 09:00:00',
        ]);
        $returnedRental = Rental::factory()->for($admin, 'user')->create([
            'status' => RentalStatus::Returned,
            'start_at' => '2026-12-02 09:00:00',
        ]);
        $cancelledRental = Rental::factory()->for($admin, 'user')->create([
            'status' => RentalStatus::Cancelled,
            'start_at' => '2026-12-01 10:00:00',
        ]);
        RentalItem::factory()->for($activeRental)->for($tent)->create(['qty' => 2]);
        RentalItem::factory()->for($returnedRental)->for($tent)->create(['qty' => 3]);
        RentalItem::factory()->for($activeRental)->for($stove)->create(['qty' => 1]);
        RentalItem::factory()->for($cancelledRental)->for($stove)->create(['qty' => 50]);

        $this->createPayment($activeRental, $admin, PaymentType::Payment, PaymentMethod::Cash, 10000, '2026-12-01 10:00:00');
        $this->createPayment($activeRental, $admin, PaymentType::Payment, PaymentMethod::Transfer, 20000, '2026-12-01 11:00:00');
        $this->createPayment($activeRental, $admin, PaymentType::Payment, PaymentMethod::Qris, 30000, '2026-12-01 12:00:00');
        $this->createPayment($activeRental, $admin, PaymentType::DepositIn, PaymentMethod::Cash, 7000, '2026-12-01 12:30:00');
        $this->createPayment($activeRental, $admin, PaymentType::DepositRefund, PaymentMethod::Cash, 2000, '2026-12-01 13:00:00');
        $this->createPayment($returnedRental, $admin, PaymentType::Payment, PaymentMethod::Cash, 4000, '2026-12-02 10:00:00');
        $this->createPayment($returnedRental, $admin, PaymentType::DepositIn, PaymentMethod::Transfer, 3000, '2026-12-02 11:00:00');
        $this->createPayment($returnedRental, $admin, PaymentType::DepositRefund, PaymentMethod::Transfer, 500, '2026-12-02 12:00:00');
        $this->actingAs($admin);

        $dailyResponse = $this->get(route('admin.reports.index', [
            'period' => 'day',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-02',
        ]));

        $dailyResponse->assertOk()
            ->assertSee('Pendapatan per hari dan metode pembayaran')
            ->assertSee('Deposit masuk')
            ->assertSee('Deposit keluar');
        $this->assertSame([
            ['period' => '2026-12-01', 'method' => 'cash', 'total' => 10000],
            ['period' => '2026-12-01', 'method' => 'qris', 'total' => 30000],
            ['period' => '2026-12-01', 'method' => 'transfer', 'total' => 20000],
            ['period' => '2026-12-02', 'method' => 'cash', 'total' => 4000],
        ], $dailyResponse->viewData('revenueByPeriod'));
        $this->assertSame([
            ['date' => '2026-12-01', 'cash' => 10000, 'transfer' => 20000, 'qris' => 30000, 'deposit_in' => 7000, 'deposit_refund' => 2000],
            ['date' => '2026-12-02', 'cash' => 4000, 'transfer' => 0, 'qris' => 0, 'deposit_in' => 3000, 'deposit_refund' => 500],
        ], $dailyResponse->viewData('dailyCash'));
        $this->assertSame([
            ['id' => $tent->id, 'code' => 'TEN-REPORT', 'name' => 'Tenda laporan', 'rented_quantity' => 5],
            ['id' => $stove->id, 'code' => 'STV-REPORT', 'name' => 'Kompor laporan', 'rented_quantity' => 1],
        ], $dailyResponse->viewData('bestSellingItems')->map(fn (Item $item): array => [
            'id' => $item->id,
            'code' => $item->code,
            'name' => $item->name,
            'rented_quantity' => (int) $item->rented_quantity,
        ])->all());

        $monthlyResponse = $this->get(route('admin.reports.index', [
            'period' => 'month',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-02',
        ]));

        $monthlyResponse->assertOk()
            ->assertSee('Pendapatan per bulan dan metode pembayaran');
        $this->assertSame([
            ['period' => '2026-12', 'method' => 'cash', 'total' => 14000],
            ['period' => '2026-12', 'method' => 'qris', 'total' => 30000],
            ['period' => '2026-12', 'method' => 'transfer', 'total' => 20000],
        ], $monthlyResponse->viewData('revenueByPeriod'));
    }

    public function test_cashier_cannot_open_admin_reports(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);

        $this->get(route('admin.reports.index'))->assertForbidden();
    }

    private function createPayment(
        Rental $rental,
        User $user,
        PaymentType $type,
        PaymentMethod $method,
        int $amount,
        string $paidAt,
    ): Payment {
        return Payment::factory()
            ->for($rental)
            ->for($user, 'user')
            ->create([
                'type' => $type,
                'method' => $method,
                'amount' => $amount,
                'paid_at' => Carbon::parse($paidAt, config('app.timezone')),
            ]);
    }
}
