<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;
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

        foreach ($customers as [$name, $phone]) {
            Customer::firstOrCreate(
                ['phone' => $phone],
                [
                    'name' => $name,
                    'address' => 'Bandung',
                    'national_id' => null,
                    'notes' => null,
                ],
            );
        }
    }
}
