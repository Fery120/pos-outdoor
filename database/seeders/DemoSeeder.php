<?php

namespace Database\Seeders;

use App\Enums\CollateralType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('DemoSeeder hanya boleh dijalankan pada environment local.');
        }

        $this->call(AdminSeeder::class);

        User::updateOrCreate(
            ['email' => 'kasir.demo@outdoor.local'],
            [
                'name' => 'Kasir Demo',
                'password' => 'password',
                'role' => UserRole::Cashier,
                'is_active' => true,
            ],
        );

        $catalog = [
            [
                'name' => 'Tenda & Shelter',
                'slug' => 'tenda-shelter',
                'items' => [
                    ['TEN-001', 'Tenda dome 2 orang', 75000, 5, 1200000],
                    ['TEN-002', 'Tenda dome 4 orang', 110000, 4, 2200000],
                    ['TEN-003', 'Tenda family 6 orang', 175000, 2, 4000000],
                    ['TEN-004', 'Tarp waterproof 3 x 4 m', 35000, 6, 450000],
                    ['TEN-005', 'Flysheet ultralight 2 orang', 25000, 5, 300000],
                ],
            ],
            [
                'name' => 'Tas & Carrier',
                'slug' => 'tas-carrier',
                'items' => [
                    ['BAG-001', 'Carrier hiking 40 L', 35000, 5, 850000],
                    ['BAG-002', 'Carrier hiking 50 L', 45000, 5, 1100000],
                    ['BAG-003', 'Carrier hiking 60 L', 55000, 4, 1400000],
                    ['BAG-004', 'Carrier hiking 70 L', 65000, 3, 1750000],
                    ['BAG-005', 'Daypack trekking 20 L', 25000, 6, 500000],
                ],
            ],
            [
                'name' => 'Perlengkapan Tidur',
                'slug' => 'perlengkapan-tidur',
                'items' => [
                    ['SLP-001', 'Sleeping bag comfort 10 C', 30000, 8, 450000],
                    ['SLP-002', 'Sleeping bag comfort 0 C', 45000, 5, 850000],
                    ['SLP-003', 'Matras camping foam', 15000, 10, 180000],
                    ['SLP-004', 'Matras angin ultralight', 35000, 6, 750000],
                    ['SLP-005', 'Hammock outdoor', 25000, 5, 350000],
                ],
            ],
            [
                'name' => 'Alat Masak',
                'slug' => 'alat-masak',
                'items' => [
                    ['CKG-001', 'Kompor portable hiking', 25000, 8, 350000],
                    ['CKG-002', 'Nesting aluminium 3 susun', 20000, 8, 250000],
                    ['CKG-003', 'Nesting titanium 2 susun', 35000, 4, 750000],
                    ['CKG-004', 'Ketel camping 1 liter', 15000, 5, 200000],
                    ['CKG-005', 'Windshield kompor portable', 10000, 8, 120000],
                ],
            ],
            [
                'name' => 'Aksesori & Navigasi',
                'slug' => 'aksesori-navigasi',
                'items' => [
                    ['ACC-001', 'Headlamp rechargeable', 20000, 10, 250000],
                    ['ACC-002', 'Trekking pole sepasang', 25000, 8, 400000],
                    ['ACC-003', 'Lampu tenda LED', 15000, 8, 180000],
                    ['ACC-004', 'Jas hujan trekking', 20000, 10, 300000],
                    ['ACC-005', 'Kompas baseplate', 10000, 6, 150000],
                ],
            ],
        ];

        foreach ($catalog as $categoryData) {
            $category = Category::updateOrCreate(
                ['slug' => $categoryData['slug']],
                ['name' => $categoryData['name']],
            );

            foreach ($categoryData['items'] as [$code, $name, $dailyPrice, $stockTotal, $replacementCost]) {
                Item::updateOrCreate(
                    ['code' => $code],
                    [
                        'category_id' => $category->id,
                        'name' => $name,
                        'description' => 'Perlengkapan outdoor siap disewa dan diperiksa sebelum digunakan.',
                        'daily_price' => $dailyPrice,
                        'stock_total' => $stockTotal,
                        'replacement_cost' => $replacementCost,
                        'photo_path' => null,
                        'is_active' => true,
                    ],
                );
            }
        }

        $customers = [
            ['Andi Pratama', '081200000001'],
            ['Budi Santoso', '081200000002'],
            ['Citra Maharani', '081200000003'],
            ['Dewi Lestari', '081200000004'],
            ['Eko Saputra', '081200000005'],
            ['Fitri Handayani', '081200000006'],
            ['Galih Permana', '081200000007'],
            ['Hana Putri', '081200000008'],
            ['Indra Wijaya', '081200000009'],
            ['Joko Kurniawan', '081200000010'],
        ];

        $demoCustomers = collect();
        foreach ($customers as [$name, $phone]) {
            $demoCustomers->push(Customer::firstOrCreate(
                ['phone' => $phone],
                [
                    'name' => $name,
                    'address' => 'Bandung',
                    'national_id' => null,
                    'notes' => null,
                ],
            ));
        }

        $cashier = User::query()->where('email', 'kasir.demo@outdoor.local')->firstOrFail();
        $admin = User::query()->where('role', UserRole::Admin)->where('is_active', true)->firstOrFail();
        $demoItems = Item::query()->whereIn('code', ['TEN-001', 'BAG-002', 'SLP-001'])->get()->keyBy('code');
        $now = now();

        $this->seedRental(
            'RNT-DEMO-ACTIVE',
            $demoCustomers[0],
            $cashier,
            RentalStatus::Active,
            $now->copy()->subDay(),
            $now->copy()->addDay(),
            [['item' => $demoItems['TEN-001'], 'qty' => 1]],
            [
                ['type' => PaymentType::Payment, 'method' => PaymentMethod::Cash, 'amount' => 75000, 'paid_at' => $now->copy()->subDay()],
                ['type' => PaymentType::DepositIn, 'method' => PaymentMethod::Cash, 'amount' => 20000, 'paid_at' => $now->copy()->subDay()],
            ],
        );

        $this->seedRental(
            'RNT-DEMO-OVERDUE',
            $demoCustomers[1],
            $cashier,
            RentalStatus::Active,
            $now->copy()->subDays(4),
            $now->copy()->subDay(),
            [['item' => $demoItems['BAG-002'], 'qty' => 1]],
            [
                ['type' => PaymentType::Payment, 'method' => PaymentMethod::Transfer, 'amount' => 90000, 'paid_at' => $now->copy()->subDays(4)],
                ['type' => PaymentType::DepositIn, 'method' => PaymentMethod::Transfer, 'amount' => 20000, 'paid_at' => $now->copy()->subDays(4)],
            ],
        );

        $this->seedRental(
            'RNT-DEMO-RETURNED',
            $demoCustomers[2],
            $admin,
            RentalStatus::Returned,
            $now->copy()->subDays(5),
            $now->copy()->subDays(3),
            [['item' => $demoItems['SLP-001'], 'qty' => 2]],
            [
                ['type' => PaymentType::Payment, 'method' => PaymentMethod::Qris, 'amount' => 120000, 'paid_at' => $now->copy()->subDays(5)],
                ['type' => PaymentType::DepositIn, 'method' => PaymentMethod::Cash, 'amount' => 20000, 'paid_at' => $now->copy()->subDays(5)],
                ['type' => PaymentType::DepositRefund, 'method' => PaymentMethod::Cash, 'amount' => 20000, 'paid_at' => $now->copy()->subDays(3)],
            ],
        );
    }

    /**
     * @param  array<int, array{item: Item, qty: int}>  $lines
     * @param  array<int, array{type: PaymentType, method: PaymentMethod, amount: int, paid_at: Carbon}>  $payments
     */
    private function seedRental(
        string $code,
        Customer $customer,
        User $user,
        RentalStatus $status,
        Carbon $startAt,
        Carbon $dueAt,
        array $lines,
        array $payments,
    ): void {
        $durationDays = max(1, intdiv($dueAt->getTimestamp() - $startAt->getTimestamp(), 86400));
        $subtotal = 0;
        foreach ($lines as $line) {
            $subtotal += $line['item']->daily_price * $line['qty'] * $durationDays;
        }

        $rental = Rental::updateOrCreate(
            ['code' => $code],
            [
                'customer_id' => $customer->id,
                'user_id' => $user->id,
                'status' => $status,
                'start_at' => $startAt,
                'due_at' => $dueAt,
                'returned_at' => $status === RentalStatus::Returned ? $dueAt : null,
                'duration_days' => $durationDays,
                'subtotal' => $subtotal,
                'discount' => 0,
                'late_fee' => 0,
                'damage_fee' => 0,
                'grand_total' => $subtotal + 20000,
                'deposit_amount' => 20000,
                'collateral_type' => CollateralType::Ktp,
                'collateral_note' => null,
                'consent_at' => $startAt,
                'collateral_returned_at' => $status === RentalStatus::Returned ? $dueAt : null,
                'notes' => 'Transaksi contoh untuk pengujian manual.',
            ],
        );

        foreach ($lines as $line) {
            RentalItem::updateOrCreate(
                ['rental_id' => $rental->id, 'item_id' => $line['item']->id],
                [
                    'qty' => $line['qty'],
                    'daily_price' => $line['item']->daily_price,
                    'days' => $durationDays,
                    'line_total' => $line['item']->daily_price * $line['qty'] * $durationDays,
                    'lost_qty' => 0,
                    'damage_fee' => 0,
                ],
            );
        }

        foreach ($payments as $payment) {
            Payment::updateOrCreate(
                [
                    'rental_id' => $rental->id,
                    'type' => $payment['type'],
                    'method' => $payment['method'],
                ],
                [
                    'user_id' => $user->id,
                    'amount' => $payment['amount'],
                    'paid_at' => $payment['paid_at'],
                ],
            );
        }
    }
}
