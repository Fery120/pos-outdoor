<?php

namespace Tests\Feature;

use App\Enums\RentalStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_an_item_with_a_public_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $this->actingAs($admin);

        $this->get(route('admin.items.create'))
            ->assertOk()
            ->assertSee('Harga per hari (rupiah)')
            ->assertSee('Foto alat (opsional)');

        $this->post(route('admin.items.store'), [
            'category_id' => $category->id,
            'code' => 'TEN-001',
            'name' => 'Tenda dome',
            'daily_price' => 75000,
            'stock_total' => 4,
            'replacement_cost' => 1200000,
            'description' => 'Tenda untuk dua orang.',
            'photo' => UploadedFile::fake()->image('tent.jpg'),
            'is_active' => '1',
        ])->assertRedirect(route('items.index'));

        $item = Item::query()->where('code', 'TEN-001')->firstOrFail();
        $this->get(route('admin.items.edit', $item))->assertOk();
        $this->assertSame($category->id, $item->category_id);
        $this->assertSame(75000, $item->daily_price);
        $this->assertSame(4, $item->stock_total);
        $this->assertNotNull($item->photo_path);
        Storage::disk('public')->assertExists($item->photo_path);
        $this->get(route('items.index'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($item->photo_path));

        $this->put(route('admin.items.update', $item), [
            'category_id' => $category->id,
            'code' => 'TEN-001',
            'name' => 'Tenda dome 2 orang',
            'daily_price' => 85000,
            'stock_total' => 5,
            'replacement_cost' => 1300000,
            'description' => 'Tenda diperbarui.',
            'is_active' => '1',
        ])->assertRedirect(route('items.index'));

        $item->refresh();
        $this->assertSame('Tenda dome 2 orang', $item->name);
        $this->assertSame(85000, $item->daily_price);
        Storage::disk('public')->assertExists($item->photo_path);

        $this->delete(route('admin.items.destroy', $item))
            ->assertRedirect(route('items.index'));

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        Storage::disk('public')->assertMissing($item->photo_path);
    }

    public function test_admin_cannot_create_an_item_with_a_duplicate_code(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $existingItem = Item::factory()->for($category)->create(['code' => 'TEN-001']);
        $updatedItem = Item::factory()->for($category)->create(['code' => 'TEN-002']);
        $this->actingAs($admin);

        $this->from(route('admin.items.create'))
            ->post(route('admin.items.store'), [
                'category_id' => $category->id,
                'code' => 'TEN-001',
                'name' => 'Tenda kedua',
                'daily_price' => 50000,
                'stock_total' => 2,
                'replacement_cost' => 500000,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.items.create'))
            ->assertSessionHasErrors(['code' => 'Kode alat sudah digunakan.']);

        $this->from(route('admin.items.edit', $updatedItem))
            ->put(route('admin.items.update', $updatedItem), [
                'category_id' => $category->id,
                'code' => 'TEN-001',
                'name' => $updatedItem->name,
                'daily_price' => $updatedItem->daily_price,
                'stock_total' => $updatedItem->stock_total,
                'replacement_cost' => $updatedItem->replacement_cost,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.items.edit', $updatedItem))
            ->assertSessionHasErrors(['code' => 'Kode alat sudah digunakan.']);

        $this->assertDatabaseCount('items', 2);
        $this->assertModelExists($existingItem);
        $this->assertSame('TEN-002', $updatedItem->fresh()->code);
    }

    public function test_cashier_can_view_catalog_but_cannot_manage_items_or_categories(): void
    {
        $cashier = User::factory()->cashier()->create();
        $this->actingAs($cashier);

        $this->get(route('items.index'))->assertOk();
        $this->get(route('categories.index'))->assertOk();
        $this->get(route('admin.items.create'))->assertForbidden();
        $this->get(route('admin.categories.create'))->assertForbidden();

        $this->assertDatabaseCount('items', 0);
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_catalog_filters_items_and_shows_current_available_quantity(): void
    {
        $cashier = User::factory()->cashier()->create();
        $category = Category::factory()->create();
        $item = Item::factory()->for($category)->create([
            'code' => 'TEN-AVAILABLE',
            'name' => 'Tenda tersedia',
            'stock_total' => 5,
            'is_active' => true,
        ]);
        $otherItem = Item::factory()->create([
            'code' => 'BAG-INACTIVE',
            'name' => 'Carrier nonaktif',
            'is_active' => false,
        ]);
        $activeRental = Rental::factory()->create(['status' => RentalStatus::Active]);
        RentalItem::factory()->for($activeRental)->for($item)->create(['qty' => 2]);
        $returnedRental = Rental::factory()->create(['status' => RentalStatus::Returned]);
        RentalItem::factory()->for($returnedRental)->for($item)->create(['qty' => 1]);
        $this->actingAs($cashier);

        $this->get(route('items.index', [
            'q' => 'TEN-AVAILABLE',
            'category_id' => $category->id,
            'status' => 'active',
        ]))
            ->assertOk()
            ->assertSee('TEN-AVAILABLE')
            ->assertSee('3')
            ->assertDontSee('BAG-INACTIVE');

        $this->assertModelExists($otherItem);
    }

    public function test_admin_delete_deactivates_an_item_that_has_rental_history(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['is_active' => true]);
        $rental = Rental::factory()->create();
        RentalItem::factory()->for($rental)->for($item)->create();
        $this->actingAs($admin);

        $this->delete(route('admin.items.destroy', $item))
            ->assertRedirect(route('items.index'))
            ->assertSessionHas('success', 'Alat memiliki riwayat sewa dan telah dinonaktifkan.');

        $this->assertDatabaseHas('items', ['id' => $item->id, 'is_active' => false]);
        $this->assertSame(null, $item->fresh()->deleted_at);
    }

    public function test_admin_cannot_reduce_stock_below_the_quantity_currently_rented(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['stock_total' => 4]);
        $rental = Rental::factory()->create(['status' => RentalStatus::Active]);
        RentalItem::factory()->for($rental)->for($item)->create(['qty' => 3]);
        $this->actingAs($admin);

        $this->from(route('admin.items.edit', $item))
            ->put(route('admin.items.update', $item), [
                'category_id' => $item->category_id,
                'code' => $item->code,
                'name' => $item->name,
                'daily_price' => $item->daily_price,
                'stock_total' => 2,
                'replacement_cost' => $item->replacement_cost,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.items.edit', $item))
            ->assertSessionHasErrors('stock_total');

        $this->assertDatabaseHas('items', ['id' => $item->id, 'stock_total' => 4]);
    }

    public function test_admin_can_create_update_and_delete_categories(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Alat Masak', 'slug' => 'alat-masak']);
        $this->actingAs($admin);

        $this->get(route('admin.categories.create'))->assertOk();
        $this->post(route('admin.categories.store'), ['name' => 'Alat Masak'])
            ->assertRedirect(route('categories.index'));

        $category = Category::query()->where('slug', 'alat-masak-2')->firstOrFail();
        $this->assertSame('Alat Masak', $category->name);

        $this->get(route('admin.categories.edit', $category))->assertOk();
        $this->put(route('admin.categories.update', $category), ['name' => 'Peralatan Masak'])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Peralatan Masak',
            'slug' => 'peralatan-masak',
        ]);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_cannot_delete_a_category_that_is_assigned_to_an_item(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        Item::factory()->for($category)->create();
        $this->actingAs($admin);

        $this->from(route('categories.index'))
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHasErrors('category');

        $this->assertModelExists($category);
    }
}
