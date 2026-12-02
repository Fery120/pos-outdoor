<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\RentalPhoto;
use App\Models\Setting;
use App\Models\User;
use App\Services\RentalPhotoStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RentalCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_creates_rental_with_correct_totals_and_item_price_snapshots(): void
    {
        $this->fakePrivateDisk();
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $category = Category::factory()->create();
        $tent = Item::factory()->for($category)->create(['daily_price' => 10000, 'stock_total' => 5]);
        $stove = Item::factory()->for($category)->create(['daily_price' => 20000, 'stock_total' => 4]);
        $this->actingAs($cashier);

        $this->post(route('rentals.store'), $this->rentalPayload($customer, [
            ['item_id' => $tent->id, 'qty' => 2],
            ['item_id' => $stove->id, 'qty' => 1],
        ], ['duration_days' => 3]))
            ->assertRedirect()
            ->assertSessionHas('success', 'Transaksi sewa berhasil disimpan.');

        $rental = Rental::query()->with('rentalItems')->firstOrFail();
        $this->assertSame(120000, $rental->subtotal);
        $this->assertSame(0, $rental->discount);
        $this->assertSame(120000, $rental->grand_total);
        $this->assertSame(3, $rental->duration_days);
        $this->assertSame(RentalStatus::Active, $rental->status);
        $this->assertSame($rental->start_at->getTimestamp() + 259200, $rental->due_at->getTimestamp());
        $this->assertSame(2, $rental->rentalItems->firstWhere('item_id', $tent->id)->qty);
        $this->assertSame(10000, $rental->rentalItems->firstWhere('item_id', $tent->id)->daily_price);
        $this->assertSame(60000, $rental->rentalItems->firstWhere('item_id', $tent->id)->line_total);
        $this->assertSame('RNT-'.now()->format('ymd').'-0001', $rental->code);
        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => Rental::class,
            'subject_id' => $rental->id,
            'action' => 'rental.created',
        ]);
    }

    public function test_rental_creation_rejects_a_quantity_greater_than_available_stock(): void
    {
        $this->fakePrivateDisk();
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create(['stock_total' => 2]);
        $this->actingAs($cashier);

        $this->from(route('rentals.create'))
            ->post(route('rentals.store'), $this->rentalPayload($customer, [
                ['item_id' => $item->id, 'qty' => 3],
            ]))
            ->assertRedirect(route('rentals.create'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('rentals', 0);
        $this->assertDatabaseCount('rental_items', 0);
    }

    public function test_sequential_rental_requests_cannot_rent_more_than_the_stock(): void
    {
        $this->fakePrivateDisk();
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create(['stock_total' => 1]);
        $this->actingAs($cashier);

        $this->post(route('rentals.store'), $this->rentalPayload($customer, [
            ['item_id' => $item->id, 'qty' => 1],
        ]))->assertRedirect();

        $this->from(route('rentals.create'))
            ->post(route('rentals.store'), $this->rentalPayload($customer, [
                ['item_id' => $item->id, 'qty' => 1],
            ]))
            ->assertRedirect(route('rentals.create'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('rentals', 1);
        $this->assertSame(1, RentalItem::query()->sum('qty'));
    }

    public function test_cashier_discount_above_the_configured_percentage_is_rejected(): void
    {
        $this->fakePrivateDisk();
        Setting::updateOrCreate(['key' => 'cashier_max_discount_percent'], ['value' => '10']);
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create(['daily_price' => 100000]);
        $this->actingAs($cashier);

        $this->from(route('rentals.create'))
            ->post(route('rentals.store'), $this->rentalPayload($customer, [
                ['item_id' => $item->id, 'qty' => 1],
            ], ['discount' => 10001]))
            ->assertRedirect(route('rentals.create'))
            ->assertSessionHasErrors('discount');

        $this->assertDatabaseCount('rentals', 0);
        $this->get(route('rentals.create'))
            ->assertOk()
            ->assertSee($customer->name)
            ->assertSee($item->name);
    }

    public function test_cashier_discount_limit_rounds_down_to_a_whole_rupiah(): void
    {
        $this->fakePrivateDisk();
        Setting::updateOrCreate(['key' => 'cashier_max_discount_percent'], ['value' => '10']);
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create(['daily_price' => 101]);
        $this->actingAs($cashier);

        $this->post(route('rentals.store'), $this->rentalPayload($customer, [
            ['item_id' => $item->id, 'qty' => 1],
        ], ['discount' => 10]))->assertRedirect();

        $rental = Rental::query()->firstOrFail();
        $this->assertSame(10, $rental->discount);
        $this->assertSame(91, $rental->grand_total);

        $this->from(route('rentals.create'))
            ->post(route('rentals.store'), $this->rentalPayload(Customer::factory()->create(), [
                ['item_id' => $item->id, 'qty' => 1],
            ], ['discount' => 11]))
            ->assertRedirect(route('rentals.create'))
            ->assertSessionHasErrors('discount');

        $this->assertDatabaseCount('rentals', 1);
    }

    public function test_cash_payment_is_capped_at_the_bill_and_cash_change_is_shown(): void
    {
        $this->fakePrivateDisk();
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create(['daily_price' => 50000]);
        $this->actingAs($cashier);

        $response = $this->post(route('rentals.store'), $this->rentalPayload($customer, [
            ['item_id' => $item->id, 'qty' => 2],
        ], [
            'duration_days' => 2,
            'payment_amount' => 250000,
            'deposit_amount' => 15000,
        ]));
        $rental = Rental::query()->firstOrFail();

        $response->assertRedirect(route('rentals.show', $rental));
        $this->get(route('rentals.show', $rental))
            ->assertOk()
            ->assertSee('Kembalian tunai')
            ->assertSee('Dibayar (tagihan dan deposit)')
            ->assertSee('Rp 215.000')
            ->assertSee('Rp 50.000');

        $this->assertDatabaseHas('payments', [
            'rental_id' => $rental->id,
            'type' => PaymentType::Payment->value,
            'method' => PaymentMethod::Cash->value,
            'amount' => 200000,
        ]);
        $this->assertDatabaseHas('payments', [
            'rental_id' => $rental->id,
            'type' => PaymentType::DepositIn->value,
            'method' => PaymentMethod::Cash->value,
            'amount' => 15000,
        ]);
        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(215000, $rental->grand_total);
    }

    public function test_transfer_payment_above_the_bill_is_rejected(): void
    {
        $this->fakePrivateDisk();
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create(['daily_price' => 50000]);
        $this->actingAs($cashier);

        $this->from(route('rentals.create'))
            ->post(route('rentals.store'), $this->rentalPayload($customer, [
                ['item_id' => $item->id, 'qty' => 1],
            ], [
                'payment_amount' => 50001,
                'payment_method' => PaymentMethod::Transfer->value,
            ]))
            ->assertRedirect(route('rentals.create'))
            ->assertSessionHasErrors('payment_amount');

        $this->assertDatabaseCount('rentals', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_is_not_limited_by_the_cashier_discount_percentage(): void
    {
        $this->fakePrivateDisk();
        Setting::updateOrCreate(['key' => 'cashier_max_discount_percent'], ['value' => '10']);
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create(['daily_price' => 100000]);
        $this->actingAs($admin);

        $this->post(route('rentals.store'), $this->rentalPayload($customer, [
            ['item_id' => $item->id, 'qty' => 1],
        ], ['discount' => 20000]))->assertRedirect();

        $this->assertDatabaseHas('rentals', ['subtotal' => 100000, 'discount' => 20000, 'grand_total' => 80000]);
    }

    public function test_rental_codes_increment_for_sequential_transactions_on_the_same_day(): void
    {
        $this->fakePrivateDisk();
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create(['stock_total' => 2]);
        $this->actingAs($cashier);

        for ($transaction = 0; $transaction < 2; $transaction++) {
            $this->post(route('rentals.store'), $this->rentalPayload($customer, [
                ['item_id' => $item->id, 'qty' => 1],
            ]))->assertRedirect();
        }

        $this->assertSame([
            'RNT-'.now()->format('ymd').'-0001',
            'RNT-'.now()->format('ymd').'-0002',
        ], Rental::query()->orderBy('id')->pluck('code')->all());
    }

    public function test_search_endpoints_and_quick_customer_creation_return_only_catalog_fields(): void
    {
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create([
            'name' => 'Andi Pratama',
            'phone' => '081234567890',
            'national_id' => '1234567890123456',
        ]);
        $item = Item::factory()->create(['name' => 'Tenda dome', 'code' => 'TEN-001']);
        $this->actingAs($cashier);

        $this->getJson(route('customers.search', ['q' => 'Andi']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $customer->id)
            ->assertJsonPath('data.0.phone', $customer->phone)
            ->assertJsonMissingPath('data.0.national_id');

        $this->getJson(route('rental-items.search', ['q' => 'TEN-001']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $item->id)
            ->assertJsonPath('data.0.available_qty', $item->stock_total);

        $this->postJson(route('customers.quick-store'), [
            'name' => 'Pelanggan Baru',
            'phone' => '081234567899',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Pelanggan Baru');

        $this->assertDatabaseHas('customers', [
            'name' => 'Pelanggan Baru',
            'phone' => '081234567899',
        ]);
    }

    public function test_rental_catalog_loads_without_a_query_and_can_be_filtered_by_category(): void
    {
        $cashier = User::factory()->cashier()->create();
        $firstCategory = Category::factory()->create();
        $secondCategory = Category::factory()->create();
        $firstItem = Item::factory()->for($firstCategory)->create(['name' => 'Tenda dome']);
        Item::factory()->for($secondCategory)->create(['name' => 'Kompor portable']);
        $this->actingAs($cashier);

        $this->getJson(route('rental-items.search'))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson(route('rental-items.search', ['category_id' => $firstCategory->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $firstItem->id);
    }

    public function test_valid_collateral_photo_is_reencoded_and_stored_only_on_the_private_disk(): void
    {
        Storage::fake('private');
        Storage::fake('public');
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create();
        $this->actingAs($cashier);

        $response = $this->post(route('rentals.store'), $this->rentalPayload($customer, [
            ['item_id' => $item->id, 'qty' => 1],
        ]));
        $rental = Rental::query()->firstOrFail();
        $photo = RentalPhoto::query()->firstOrFail();

        $response->assertRedirect(route('rentals.show', $rental));
        $this->assertNotNull($rental->consent_at);
        $this->assertSame('collateral', $photo->type->value);
        $this->assertStringStartsWith('collateral/'.now()->format('Y/m').'/', $photo->path);
        $this->assertStringEndsWith('.jpg', $photo->path);
        Storage::disk('private')->assertExists($photo->path);
        Storage::disk('public')->assertMissing($photo->path);
        $image = getimagesize(Storage::disk('private')->path($photo->path));
        $this->assertSame('image/jpeg', $image['mime']);
        $this->assertLessThanOrEqual(1600, max($image[0], $image[1]));
        $this->assertDatabaseHas('rental_photos', [
            'rental_id' => $rental->id,
            'type' => 'collateral',
            'uploaded_by' => $cashier->id,
        ]);
        $this->get(route('rentals.show', $rental))
            ->assertOk()
            ->assertSee(route('rentals.photos.show', [$rental, $photo]), false)
            ->assertSee('Foto transaksi')
            ->assertSee('Tambah foto kondisi');
    }

    public function test_non_image_collateral_upload_is_rejected(): void
    {
        Storage::fake('private');
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create();
        $payload = $this->rentalPayload($customer, [['item_id' => $item->id, 'qty' => 1]]);
        $payload['collateral_photos'] = [
            UploadedFile::fake()->createWithContent('not-an-image.jpg', 'not an image')->mimeType('text/plain'),
        ];
        $this->actingAs($cashier);

        $this->from(route('rentals.create'))
            ->post(route('rentals.store'), $payload)
            ->assertRedirect(route('rentals.create'))
            ->assertSessionHasErrors('collateral_photos.0');

        $this->assertDatabaseCount('rentals', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_oversized_collateral_upload_is_rejected(): void
    {
        Storage::fake('private');
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create();
        $payload = $this->rentalPayload($customer, [['item_id' => $item->id, 'qty' => 1]]);
        $payload['collateral_photos'] = [UploadedFile::fake()->image('oversized.jpg')->size(5121)];
        $this->actingAs($cashier);

        $this->from(route('rentals.create'))
            ->post(route('rentals.store'), $payload)
            ->assertRedirect(route('rentals.create'))
            ->assertSessionHasErrors('collateral_photos.0');

        $this->assertDatabaseCount('rentals', 0);
    }

    public function test_more_than_four_collateral_photos_is_rejected(): void
    {
        Storage::fake('private');
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create();
        $payload = $this->rentalPayload($customer, [['item_id' => $item->id, 'qty' => 1]]);
        $payload['collateral_photos'] = [
            UploadedFile::fake()->image('photo-1.jpg'),
            UploadedFile::fake()->image('photo-2.jpg'),
            UploadedFile::fake()->image('photo-3.jpg'),
            UploadedFile::fake()->image('photo-4.jpg'),
            UploadedFile::fake()->image('photo-5.jpg'),
        ];
        $this->actingAs($cashier);

        $this->from(route('rentals.create'))
            ->post(route('rentals.store'), $payload)
            ->assertRedirect(route('rentals.create'))
            ->assertSessionHasErrors('collateral_photos');

        $this->assertDatabaseCount('rentals', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_collateral_upload_requires_customer_consent_and_at_least_one_photo(): void
    {
        Storage::fake('private');
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create();
        $item = Item::factory()->create();
        $payload = $this->rentalPayload($customer, [['item_id' => $item->id, 'qty' => 1]], [
            'collateral_photos' => [],
            'consent' => '',
        ]);
        $this->actingAs($cashier);

        $this->from(route('rentals.create'))
            ->post(route('rentals.store'), $payload)
            ->assertRedirect(route('rentals.create'))
            ->assertSessionHasErrors(['collateral_photos', 'consent']);

        $this->assertDatabaseCount('rentals', 0);
    }

    public function test_guest_cannot_open_a_private_rental_photo(): void
    {
        $rental = Rental::factory()->create();
        $photo = RentalPhoto::factory()->for($rental)->create();

        $this->get(route('rentals.photos.show', [$rental, $photo]))
            ->assertRedirect(route('login'));
    }

    public function test_photo_cannot_be_requested_through_a_different_rental_route(): void
    {
        $cashier = User::factory()->cashier()->create();
        $rental = Rental::factory()->create();
        $otherRental = Rental::factory()->create();
        $photo = RentalPhoto::factory()->for($rental)->create();
        $this->actingAs($cashier);

        $this->get(route('rentals.photos.show', [$otherRental, $photo]))
            ->assertNotFound();
    }

    public function test_cashier_can_open_private_photo_and_each_open_is_audited(): void
    {
        Storage::fake('private');
        $cashier = User::factory()->cashier()->create();
        $rental = Rental::factory()->create();
        $photo = RentalPhoto::factory()->for($rental)->create([
            'uploaded_by' => $cashier->id,
            'path' => 'collateral/2026/12/private.jpg',
        ]);
        $storedPaths = app(RentalPhotoStorage::class)->prepare([
            UploadedFile::fake()->image('authorized.png'),
        ]);
        $photo->update(['path' => $storedPaths[0]]);
        $this->actingAs($cashier);

        $this->get(route('rentals.photos.show', [$rental, $photo]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private')
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $cashier->id,
            'action' => 'rental_photo.viewed',
            'subject_type' => RentalPhoto::class,
            'subject_id' => $photo->id,
        ]);
    }

    public function test_cashier_can_add_condition_photos_to_an_existing_rental(): void
    {
        Storage::fake('private');
        $cashier = User::factory()->cashier()->create();
        $rental = Rental::factory()->create();
        $this->actingAs($cashier);

        $this->post(route('rentals.photos.store', $rental), [
            'type' => 'out_condition',
            'photos' => [UploadedFile::fake()->image('condition.png')],
        ])->assertRedirect(route('rentals.show', $rental));

        $photo = $rental->photos()->firstOrFail();
        $this->assertSame('out_condition', $photo->type->value);
        Storage::disk('private')->assertExists($photo->path);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'rental_photo.uploaded',
            'subject_type' => Rental::class,
            'subject_id' => $rental->id,
        ]);
    }

    public function test_cashier_and_admin_can_open_the_new_rental_screen(): void
    {
        foreach ([User::factory()->cashier()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('rentals.create'))
                ->assertOk()
                ->assertSee('Sewa baru')
                ->assertSee('Pembayaran awal');
        }
    }

    /**
     * @param  array<int, array{item_id: int, qty: int}>  $items
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function rentalPayload(Customer $customer, array $items, array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $customer->id,
            'items' => $items,
            'duration_days' => 1,
            'start_at' => now()->format('Y-m-d\TH:i'),
            'discount' => 0,
            'deposit_amount' => 0,
            'collateral_type' => 'ktp',
            'collateral_note' => null,
            'collateral_photos' => [UploadedFile::fake()->image('collateral.jpg')],
            'consent' => '1',
            'payment_amount' => 0,
            'payment_method' => 'cash',
        ], $overrides);
    }

    private function fakePrivateDisk(): void
    {
        Storage::fake('private');
    }
}
