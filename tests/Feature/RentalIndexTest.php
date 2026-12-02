<?php

namespace Tests\Feature;

use App\Enums\RentalStatus;
use App\Models\Customer;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_list_applies_status_date_code_and_customer_filters(): void
    {
        $cashier = User::factory()->cashier()->create();
        $matchedCustomer = Customer::factory()->create([
            'name' => 'Nadia Filter',
            'phone' => '081111111111',
        ]);
        $matchedRental = Rental::factory()->for($matchedCustomer)->create([
            'code' => 'RNT-FILTER-20261201',
            'status' => RentalStatus::Active,
            'start_at' => '2026-12-01 09:00:00',
        ]);
        Rental::factory()->create([
            'code' => 'RNT-OTHER-20261201',
            'status' => RentalStatus::Returned,
            'start_at' => '2026-12-01 10:00:00',
        ]);
        Rental::factory()->for($matchedCustomer)->create([
            'code' => 'RNT-FILTER-20261130',
            'status' => RentalStatus::Active,
            'start_at' => '2026-11-30 10:00:00',
        ]);
        $this->actingAs($cashier);

        $this->get(route('rentals.index', [
            'status' => 'active',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-01',
            'code' => 'RNT-FILTER-20261201',
            'customer' => 'Nadia',
        ]))
            ->assertOk()
            ->assertSee($matchedRental->code)
            ->assertDontSee('RNT-OTHER-20261201')
            ->assertDontSee('RNT-FILTER-20261130');
    }

    public function test_csv_export_streams_filtered_rows_and_sanitizes_spreadsheet_formulas(): void
    {
        $cashier = User::factory()->cashier()->create();
        $customer = Customer::factory()->create([
            'name' => '=HYPERLINK("https://example.test","Klik")',
            'phone' => '081234567890',
        ]);
        $rental = Rental::factory()->for($customer)->create([
            'code' => 'RNT-CSV-20261201',
            'status' => RentalStatus::Active,
            'start_at' => '2026-12-01 09:00:00',
            'grand_total' => 125000,
        ]);
        Rental::factory()->create([
            'code' => 'RNT-CSV-OTHER',
            'start_at' => '2026-11-30 09:00:00',
        ]);
        $this->actingAs($cashier);

        $response = $this->get(route('rentals.export', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-01',
        ]));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('"Kode transaksi",Status,Pelanggan,"Nomor HP"', $csv);
        $this->assertStringContainsString($rental->code, $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('RNT-CSV-OTHER', $csv);
        $this->assertStringContainsString('125000', $csv);
    }
}
