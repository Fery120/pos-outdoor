<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RentalReturnTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('lateReturnCases')]
    public function test_late_fee_uses_grace_period_and_rounded_late_days(string $delay, int $expectedLateDays): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00', config('app.timezone')));
        $cashier = User::factory()->cashier()->create();
        $item = Item::factory()->create(['daily_price' => 10000, 'replacement_cost' => 250000]);
        $rental = $this->createRentalWithPayment($cashier, $item, [
            'due_at' => now()->sub($delay),
        ]);
        $line = $rental->rentalItems()->firstOrFail();
        $expectedLateFee = $expectedLateDays * 20000;
        $this->actingAs($cashier);

        $this->post(route('rentals.return', $rental), $this->returnPayload($line, [
            'payment_amount' => $expectedLateFee,
        ]))->assertRedirect(route('rentals.show', $rental));

        $this->assertSame($expectedLateFee, $rental->fresh()->late_fee);
        $this->assertSame(RentalStatus::Returned, $rental->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'rental.returned',
            'subject_type' => Rental::class,
            'subject_id' => $rental->id,
        ]);
    }

    public static function lateReturnCases(): array
    {
        return [
            'one hour within grace' => ['1 hour', 0],
            'three hours is one billed day' => ['3 hours', 1],
            'twenty five hours is two billed days' => ['25 hours', 2],
        ];
    }

    public function test_late_fee_multiplier_rounds_half_up_to_integer_rupiah(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00', config('app.timezone')));
        Setting::updateOrCreate(['key' => 'late_fee_multiplier'], ['value' => '1.5']);
        $cashier = User::factory()->cashier()->create();
        $item = Item::factory()->create(['daily_price' => 10003]);
        $rental = $this->createRentalWithPayment($cashier, $item, [
            'subtotal' => 10003,
            'grand_total' => 10003,
            'due_at' => now()->subHours(3),
        ], ['qty' => 1, 'daily_price' => 10003, 'line_total' => 10003]);
        $line = $rental->rentalItems()->firstOrFail();
        $this->actingAs($cashier);

        $this->post(route('rentals.return', $rental), $this->returnPayload($line, [
            'payment_amount' => 15005,
        ]))->assertRedirect(route('rentals.show', $rental));

        $this->assertSame(15005, $rental->fresh()->late_fee);
        $this->assertDatabaseHas('payments', [
            'rental_id' => $rental->id,
            'type' => PaymentType::Payment->value,
            'amount' => 15005,
        ]);
    }

    public function test_returned_lost_quantity_reduces_stock_and_uses_replacement_cost_suggestion(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00', config('app.timezone')));
        $cashier = User::factory()->cashier()->create();
        $item = Item::factory()->create([
            'stock_total' => 5,
            'daily_price' => 10000,
            'replacement_cost' => 250000,
        ]);
        $rental = $this->createRentalWithPayment($cashier, $item, [
            'due_at' => now()->addHour(),
        ]);
        $line = $rental->rentalItems()->firstOrFail();
        $this->actingAs($cashier);

        $this->post(route('rentals.return', $rental), $this->returnPayload($line, [
            'items' => [$line->id => ['lost_qty' => 1, 'damage_fee' => 0, 'note' => 'Satu unit tidak kembali']],
            'payment_amount' => 250000,
        ]))->assertRedirect(route('rentals.show', $rental));

        $this->assertSame(4, $item->fresh()->stock_total);
        $this->assertSame(1, $line->fresh()->lost_qty);
        $this->assertSame(250000, $line->fresh()->damage_fee);
        $this->assertSame(270000, $rental->fresh()->grand_total);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'rental.returned',
            'subject_id' => $rental->id,
        ]);
    }

    public function test_cashier_cannot_override_late_fee(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00', config('app.timezone')));
        $cashier = User::factory()->cashier()->create();
        $item = Item::factory()->create(['daily_price' => 10000]);
        $rental = $this->createRentalWithPayment($cashier, $item, ['due_at' => now()->subHours(3)]);
        $line = $rental->rentalItems()->firstOrFail();
        $this->actingAs($cashier);

        $this->from(route('rentals.show', $rental))
            ->post(route('rentals.return', $rental), $this->returnPayload($line, [
                'late_fee_override' => 0,
                'late_fee_override_reason' => 'Tidak berlaku',
            ]))
            ->assertRedirect(route('rentals.show', $rental))
            ->assertSessionHasErrors('late_fee_override');

        $this->assertSame(RentalStatus::Active, $rental->fresh()->status);
        $this->assertSame(0, $rental->fresh()->late_fee);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_admin_can_override_late_fee_only_with_a_reason(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00', config('app.timezone')));
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['daily_price' => 10000]);
        $rental = $this->createRentalWithPayment($admin, $item, ['due_at' => now()->subHours(3)]);
        $line = $rental->rentalItems()->firstOrFail();
        $this->actingAs($admin);

        $this->from(route('rentals.show', $rental))
            ->post(route('rentals.return', $rental), $this->returnPayload($line, [
                'late_fee_override' => 5000,
                'late_fee_override_reason' => '',
            ]))
            ->assertRedirect(route('rentals.show', $rental))
            ->assertSessionHasErrors('late_fee_override_reason');

        $this->post(route('rentals.return', $rental), $this->returnPayload($line, [
            'late_fee_override' => 5000,
            'late_fee_override_reason' => 'Kompensasi pelanggan',
            'payment_amount' => 5000,
        ]))->assertRedirect(route('rentals.show', $rental));

        $this->assertSame(5000, $rental->fresh()->late_fee);
        $activity = ActivityLog::query()->where('action', 'rental.returned')->firstOrFail();
        $this->assertSame('Kompensasi pelanggan', $activity->properties['late_fee_override_reason']);
    }

    public function test_cashier_cannot_override_the_suggested_lost_fee(): void
    {
        $cashier = User::factory()->cashier()->create();
        $item = Item::factory()->create(['stock_total' => 3, 'replacement_cost' => 250000]);
        $rental = $this->createRentalWithPayment($cashier, $item, [
            'due_at' => now()->addDay(),
        ]);
        $line = $rental->rentalItems()->firstOrFail();
        $this->actingAs($cashier);

        $this->from(route('rentals.show', $rental))
            ->post(route('rentals.return', $rental), $this->returnPayload($line, [
                'items' => [$line->id => [
                    'lost_qty' => 1,
                    'damage_fee' => 0,
                    'lost_fee' => 1,
                    'note' => null,
                ]],
            ]))
            ->assertRedirect(route('rentals.show', $rental))
            ->assertSessionHasErrors("items.{$line->id}.lost_fee");

        $this->assertSame(RentalStatus::Active, $rental->fresh()->status);
        $this->assertSame(3, $item->fresh()->stock_total);
    }

    public function test_admin_can_waive_the_remaining_balance_with_a_reason(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00', config('app.timezone')));
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['daily_price' => 10000]);
        $rental = $this->createRentalWithPayment($admin, $item, [
            'due_at' => now()->subHours(3),
        ]);
        $line = $rental->rentalItems()->firstOrFail();
        $this->actingAs($admin);

        $this->post(route('rentals.return', $rental), $this->returnPayload($line, [
            'payment_amount' => 0,
            'waive_balance' => '1',
            'waiver_reason' => 'Kompensasi layanan',
        ]))->assertRedirect(route('rentals.show', $rental));

        $this->assertSame(20000, $rental->fresh()->waived_amount);
        $this->assertSame('Kompensasi layanan', $rental->fresh()->waiver_reason);
        $this->assertSame(RentalStatus::Returned, $rental->fresh()->status);
        $activity = ActivityLog::query()->where('action', 'rental.returned')->firstOrFail();
        $this->assertSame('Kompensasi layanan', $activity->properties['waiver_reason']);
    }

    public function test_admin_waiver_requires_a_reason_for_all_accepted_checkbox_values(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['daily_price' => 10000]);
        $rental = $this->createRentalWithPayment($admin, $item, [
            'due_at' => now()->subHours(3),
        ]);
        $line = $rental->rentalItems()->firstOrFail();
        $this->actingAs($admin);

        $this->from(route('rentals.show', $rental))
            ->post(route('rentals.return', $rental), $this->returnPayload($line, [
                'payment_amount' => 0,
                'waive_balance' => 'yes',
                'waiver_reason' => '',
            ]))
            ->assertRedirect(route('rentals.show', $rental))
            ->assertSessionHasErrors('waiver_reason');

        $this->assertSame(RentalStatus::Active, $rental->fresh()->status);
    }

    public function test_return_refunds_only_the_deposit_that_was_collected(): void
    {
        $cashier = User::factory()->cashier()->create();
        $item = Item::factory()->create(['daily_price' => 10000]);
        $rental = $this->createRentalWithPayment($cashier, $item, [
            'due_at' => now()->addDay(),
            'deposit_amount' => 20000,
            'grand_total' => 40000,
        ]);
        Payment::factory()->for($rental)->for($cashier, 'user')->create([
            'type' => PaymentType::DepositIn,
            'method' => PaymentMethod::Cash,
            'amount' => 20000,
        ]);
        $line = $rental->rentalItems()->firstOrFail();
        $this->actingAs($cashier);

        $this->post(route('rentals.return', $rental), $this->returnPayload($line, [
            'payment_amount' => 0,
        ]))
            ->assertRedirect(route('rentals.show', $rental))
            ->assertSessionHas('deposit_refund', 20000);

        $this->assertDatabaseHas('payments', [
            'rental_id' => $rental->id,
            'type' => PaymentType::DepositRefund->value,
            'amount' => 20000,
        ]);
        $this->assertSame(3, $rental->payments()->count());
    }

    public function test_double_return_is_rejected_without_duplicate_payment_or_stock_change(): void
    {
        $cashier = User::factory()->cashier()->create();
        $item = Item::factory()->create(['stock_total' => 3, 'daily_price' => 10000]);
        $rental = $this->createRentalWithPayment($cashier, $item, [
            'due_at' => now()->addDay(),
        ], ['qty' => 2]);
        $line = $rental->rentalItems()->firstOrFail();
        $payload = $this->returnPayload($line, ['payment_amount' => 0]);
        $this->actingAs($cashier);

        $this->post(route('rentals.return', $rental), $payload)->assertRedirect(route('rentals.show', $rental));
        $this->from(route('rentals.show', $rental))
            ->post(route('rentals.return', $rental), $payload)
            ->assertRedirect(route('rentals.show', $rental))
            ->assertSessionHasErrors('rental');

        $this->assertSame(1, Payment::query()->where('type', PaymentType::Payment)->count());
        $this->assertSame(3, $item->fresh()->stock_total);
        $this->assertSame(1, ActivityLog::query()->where('action', 'rental.returned')->count());
    }

    public function test_return_requires_full_settlement_and_collateral_confirmation(): void
    {
        $cashier = User::factory()->cashier()->create();
        $item = Item::factory()->create(['daily_price' => 10000]);
        $rental = $this->createRentalWithPayment($cashier, $item, [
            'due_at' => now()->addDay(),
        ], ['qty' => 1, 'line_total' => 10000], 10000);
        $line = $rental->rentalItems()->firstOrFail();
        $this->actingAs($cashier);

        $this->from(route('rentals.show', $rental))
            ->post(route('rentals.return', $rental), $this->returnPayload($line, [
                'payment_amount' => 10000,
                'collateral_returned' => '',
            ]))
            ->assertRedirect(route('rentals.show', $rental))
            ->assertSessionHasErrors('collateral_returned');

        $this->from(route('rentals.show', $rental))
            ->post(route('rentals.return', $rental), $this->returnPayload($line, [
                'payment_amount' => 0,
            ]))
            ->assertRedirect(route('rentals.show', $rental))
            ->assertSessionHasErrors('payment_amount');

        $this->assertSame(RentalStatus::Active, $rental->fresh()->status);
    }

    private function createRentalWithPayment(
        User $user,
        Item $item,
        array $rentalOverrides = [],
        array $lineOverrides = [],
        ?int $paidAmount = null,
    ): Rental {
        $rental = Rental::factory()->for($user, 'user')->create(array_merge([
            'start_at' => now()->subDay(),
            'due_at' => now()->addDay(),
            'subtotal' => 20000,
            'grand_total' => 20000,
            'deposit_amount' => 0,
        ], $rentalOverrides));

        $line = RentalItem::factory()->for($rental)->for($item)->create(array_merge([
            'qty' => 2,
            'daily_price' => 10000,
            'days' => 1,
            'line_total' => 20000,
        ], $lineOverrides));

        Payment::factory()->for($rental)->for($user, 'user')->create([
            'type' => PaymentType::Payment,
            'method' => PaymentMethod::Cash,
            'amount' => $paidAmount ?? (int) $rental->subtotal,
            'paid_at' => now()->subDay(),
        ]);

        return $rental->load('rentalItems');
    }

    /**
     * @return array<string, mixed>
     */
    private function returnPayload(RentalItem $line, array $overrides = []): array
    {
        return array_merge([
            'items' => [
                $line->id => [
                    'lost_qty' => 0,
                    'damage_fee' => 0,
                    'note' => null,
                ],
            ],
            'payment_amount' => 0,
            'payment_method' => PaymentMethod::Cash->value,
            'collateral_returned' => '1',
        ], $overrides);
    }
}
