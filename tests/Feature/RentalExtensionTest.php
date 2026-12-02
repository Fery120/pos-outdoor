<?php

namespace Tests\Feature;

use App\Enums\RentalStatus;
use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalExtensionTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_extends_active_rental_from_snapshotted_daily_price(): void
    {
        $cashier = User::factory()->cashier()->create();
        $item = Item::factory()->create(['daily_price' => 99999]);
        $startAt = now()->startOfMinute();
        $dueAt = $startAt->copy()->addDay();
        $rental = Rental::factory()->for($cashier, 'user')->create([
            'start_at' => $startAt,
            'due_at' => $dueAt,
            'duration_days' => 1,
            'subtotal' => 30000,
            'grand_total' => 30000,
        ]);
        $line = RentalItem::factory()->for($rental)->for($item)->create([
            'qty' => 2,
            'daily_price' => 15000,
            'days' => 1,
            'line_total' => 30000,
        ]);
        $this->actingAs($cashier);

        $this->post(route('rentals.extend', $rental), ['additional_days' => 3])
            ->assertRedirect(route('rentals.show', $rental))
            ->assertSessionHas('extension_cost', 90000);

        $this->assertSame(RentalStatus::Active, $rental->fresh()->status);
        $this->assertSame(4, $rental->fresh()->duration_days);
        $this->assertSame(120000, $rental->fresh()->subtotal);
        $this->assertSame(120000, $rental->fresh()->grand_total);
        $this->assertSame($dueAt->copy()->addDays(3)->getTimestamp(), $rental->fresh()->due_at->getTimestamp());
        $this->assertSame(4, $line->fresh()->days);
        $this->assertSame(120000, $line->fresh()->line_total);

        $activity = ActivityLog::query()->where('action', 'rental.extended')->firstOrFail();
        $this->assertSame($rental->id, $activity->subject_id);
        $this->assertSame(3, $activity->properties['additional_days']);
        $this->assertSame(90000, $activity->properties['additional_cost']);
    }

    public function test_cashier_cannot_extend_a_returned_rental(): void
    {
        $cashier = User::factory()->cashier()->create();
        $rental = Rental::factory()->for($cashier, 'user')->create([
            'status' => RentalStatus::Returned,
            'returned_at' => now(),
        ]);
        $this->actingAs($cashier);

        $this->from(route('rentals.show', $rental))
            ->post(route('rentals.extend', $rental), ['additional_days' => 1])
            ->assertRedirect(route('rentals.show', $rental))
            ->assertSessionHasErrors('rental');

        $this->assertSame(1, $rental->fresh()->duration_days);
        $this->assertDatabaseCount('activity_logs', 0);
    }
}
