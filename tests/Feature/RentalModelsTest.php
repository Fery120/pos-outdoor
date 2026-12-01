<?php

namespace Tests\Feature;

use App\Enums\RentalStatus;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_rental_and_catalog_relationships_are_available(): void
    {
        $category = Category::factory()->create();
        $item = Item::factory()->for($category)->create();
        $customer = Customer::factory()->create();
        $user = User::factory()->create();
        $rental = Rental::factory()->for($customer)->for($user)->create();
        $rentalItem = RentalItem::factory()->for($rental)->for($item)->create();

        $this->assertTrue($item->category->is($category));
        $this->assertTrue($rental->customer->is($customer));
        $this->assertTrue($rental->user->is($user));
        $this->assertTrue($rentalItem->rental->is($rental));
        $this->assertTrue($rentalItem->item->is($item));
        $this->assertTrue($customer->rentals->contains($rental));
        $this->assertTrue($category->items->contains($item));
    }

    public function test_available_quantity_counts_only_items_on_active_rentals(): void
    {
        $item = Item::factory()->create(['stock_total' => 10]);
        $activeRental = Rental::factory()->create(['status' => RentalStatus::Active]);
        $returnedRental = Rental::factory()->create(['status' => RentalStatus::Returned]);

        RentalItem::factory()->for($activeRental)->for($item)->create(['qty' => 3]);
        RentalItem::factory()->for($returnedRental)->for($item)->create(['qty' => 2]);

        $this->assertSame(7, $item->availableQty());
    }

    public function test_active_scope_and_overdue_check_use_rental_status(): void
    {
        $overdue = Rental::factory()->create([
            'status' => RentalStatus::Active,
            'due_at' => now()->subMinute(),
        ]);
        $returned = Rental::factory()->create([
            'status' => RentalStatus::Returned,
            'due_at' => now()->subMinute(),
        ]);

        $this->assertTrue($overdue->isOverdue());
        $this->assertFalse($returned->isOverdue());
        $this->assertTrue(Rental::active()->whereKey($overdue)->exists());
        $this->assertFalse(Rental::active()->whereKey($returned)->exists());
    }

    public function test_default_settings_are_seeded_and_readable(): void
    {
        $this->seed(SettingsSeeder::class);

        $this->assertSame('120', Setting::getValue('late_grace_minutes'));
        $this->assertSame('1', Setting::getValue('late_fee_multiplier'));
        $this->assertSame('10', Setting::getValue('cashier_max_discount_percent'));
        $this->assertSame('90', Setting::getValue('retention_days'));
        $this->assertSame('custom', Setting::getValue('custom_setting', 'custom'));
    }
}
