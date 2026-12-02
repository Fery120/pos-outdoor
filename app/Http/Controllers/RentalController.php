<?php

namespace App\Http\Controllers;

use App\Actions\CreateRental;
use App\Actions\StoreRentalPhotos;
use App\Actions\StreamRentalPhoto;
use App\Enums\CollateralType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RentalPhotoType;
use App\Enums\RentalStatus;
use App\Http\Requests\QuickStoreCustomerRequest;
use App\Http\Requests\RentalIndexRequest;
use App\Http\Requests\StoreRentalPhotosRequest;
use App\Http\Requests\StoreRentalRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalPhoto;
use App\Models\Setting;
use App\Services\RentalPhotoStorage;
use App\Services\RentalPricingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RentalController extends Controller
{
    public function index(RentalIndexRequest $request): View
    {
        $filters = $request->validated();
        $rentals = $this->filteredRentals($filters)
            ->with('customer:id,name,phone')
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('rentals.index', [
            'rentals' => $rentals,
            'filters' => $filters,
            'statuses' => RentalStatus::cases(),
        ]);
    }

    public function export(RentalIndexRequest $request, RentalPricingService $pricing): StreamedResponse
    {
        $filters = $request->validated();
        $rentals = $this->filteredRentals($filters)
            ->select('rentals.*')
            ->with('customer:id,name,phone')
            ->addSelect([
                'paid_total' => Payment::query()
                    ->selectRaw('COALESCE(SUM(amount), 0)')
                    ->whereColumn('payments.rental_id', 'rentals.id')
                    ->whereIn('payments.type', [
                        PaymentType::Payment->value,
                        PaymentType::DepositIn->value,
                    ]),
            ]);

        return response()->streamDownload(function () use ($rentals, $pricing): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                throw new \RuntimeException('Tidak dapat membuka aliran CSV.');
            }

            fputcsv($stream, [
                'Kode transaksi',
                'Status',
                'Pelanggan',
                'Nomor HP',
                'Mulai',
                'Jatuh tempo',
                'Total',
                'Dibayar',
                'Sisa tagihan',
            ]);

            foreach ($rentals->lazyById(500) as $rental) {
                $paidTotal = (int) $rental->paid_total;
                fputcsv($stream, [
                    $this->csvSafeValue($rental->code),
                    $this->csvSafeValue($rental->status->value),
                    $this->csvSafeValue($rental->customer->name),
                    $this->csvSafeValue($rental->customer->phone),
                    $rental->start_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
                    $rental->due_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
                    (int) $rental->grand_total,
                    $paidTotal,
                    $pricing->calculateOutstandingBalance((int) $rental->grand_total, $paidTotal),
                ]);
            }

            fclose($stream);
        }, 'transaksi-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function create(Request $request): View
    {
        $oldInput = $request->session()->getOldInput();
        $initialCustomer = isset($oldInput['customer_id'])
            ? Customer::query()->find((int) $oldInput['customer_id'])
            : null;
        $oldCart = collect($oldInput['items'] ?? [])
            ->filter(fn (mixed $line): bool => is_array($line) && isset($line['item_id'], $line['qty']))
            ->mapWithKeys(fn (array $line): array => [(int) $line['item_id'] => (int) $line['qty']])
            ->filter(fn (int $quantity): bool => $quantity > 0);
        $initialCart = $oldCart->isEmpty() ? collect() : Item::query()
            ->withSum([
                'rentalItems as active_rented_qty' => fn (Builder $query) => $query->whereHas(
                    'rental',
                    fn (Builder $rentalQuery) => $rentalQuery->active(),
                ),
            ], 'qty')
            ->whereIn('id', $oldCart->keys())
            ->where('is_active', true)
            ->get()
            ->map(fn (Item $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'code' => $item->code,
                'daily_price' => $item->daily_price,
                'available_qty' => max(0, $item->stock_total - (int) $item->active_rented_qty),
                'qty' => min($oldCart->get($item->id), max(0, $item->stock_total - (int) $item->active_rented_qty)),
                'photo_url' => $item->photo_path ? Storage::disk('public')->url($item->photo_path) : null,
            ])
            ->filter(fn (array $item): bool => $item['qty'] > 0)
            ->values();

        return view('rentals.create', [
            'cashierMaxDiscountPercent' => (int) Setting::getValue('cashier_max_discount_percent', '10'),
            'collateralTypes' => CollateralType::cases(),
            'paymentMethods' => PaymentMethod::cases(),
            'categories' => Category::query()
                ->whereHas('items', fn (Builder $query) => $query->where('is_active', true))
                ->orderBy('name')
                ->get(['id', 'name']),
            'catalogItems' => $this->catalogItems(),
            'startAt' => $oldInput['start_at'] ?? now()->format('Y-m-d\TH:i'),
            'initialCustomer' => $initialCustomer ? [
                'id' => $initialCustomer->id,
                'name' => $initialCustomer->name,
                'phone' => $initialCustomer->phone,
            ] : null,
            'initialCart' => $initialCart,
            'initialDurationDays' => (int) ($oldInput['duration_days'] ?? 1),
            'initialDiscount' => (int) ($oldInput['discount'] ?? 0),
            'initialDepositAmount' => (int) ($oldInput['deposit_amount'] ?? 0),
            'initialPaymentAmount' => (int) ($oldInput['payment_amount'] ?? 0),
            'initialPaymentMethod' => $oldInput['payment_method'] ?? PaymentMethod::Cash->value,
        ]);
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $search = $request->string('q')->trim()->toString();

        $customers = blank($search) ? collect() : Customer::query()
            ->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'phone']);

        return response()->json(['data' => $customers]);
    }

    public function quickStoreCustomer(QuickStoreCustomerRequest $request): JsonResponse
    {
        $customer = Customer::create($request->validated());

        return response()->json([
            'data' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
            ],
        ], 201);
    }

    public function searchItems(Request $request): JsonResponse
    {
        $search = $request->string('q')->trim()->toString();
        $categoryId = $request->integer('category_id');

        return response()->json([
            'data' => $this->catalogItems($search, $categoryId > 0 ? $categoryId : null),
        ]);
    }

    /**
     * @return array<int, array{id: int, code: string, name: string, daily_price: int, available_qty: int, photo_url: string|null}>
     */
    private function catalogItems(?string $search = null, ?int $categoryId = null): array
    {
        return Item::query()
            ->withSum([
                'rentalItems as active_rented_qty' => fn (Builder $query) => $query->whereHas(
                    'rental',
                    fn (Builder $rentalQuery) => $rentalQuery->active(),
                ),
            ], 'qty')
            ->where('is_active', true)
            ->when(filled($search), function (Builder $query) use ($search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->orderBy('name')
            ->limit(48)
            ->get(['id', 'code', 'name', 'daily_price', 'stock_total', 'photo_path'])
            ->map(fn (Item $item): array => [
                'id' => (int) $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'daily_price' => $item->daily_price,
                'available_qty' => max(0, $item->stock_total - (int) $item->active_rented_qty),
                'photo_url' => $item->photo_path ? Storage::disk('public')->url($item->photo_path) : null,
            ])
            ->all();
    }

    public function store(
        StoreRentalRequest $request,
        CreateRental $createRental,
        RentalPricingService $pricing,
        RentalPhotoStorage $photoStorage,
    ): RedirectResponse {
        $result = $createRental->handle($request->user(), $request->validated(), $pricing, $photoStorage);

        return redirect()
            ->route('rentals.show', $result['rental'])
            ->with('cash_change', $result['change_amount'])
            ->with('success', 'Transaksi sewa berhasil disimpan.');
    }

    public function show(Rental $rental, RentalPricingService $pricing): View
    {
        $rental->load([
            'customer',
            'user',
            'rentalItems.item.category',
            'payments.user',
            'photos',
        ]);

        return view('rentals.show', [
            'rental' => $rental,
            'changeAmount' => session('cash_change'),
            'depositRefund' => (int) session('deposit_refund', 0),
            'extensionCost' => (int) session('extension_cost', 0),
            'invoiceTotal' => $pricing->calculateInvoiceTotal(
                (int) $rental->subtotal,
                (int) $rental->discount,
            ),
            'paidTotal' => $pricing->calculatePaidTotal($rental->payments),
            'outstandingBalance' => $pricing->calculateOutstandingBalance(
                (int) $rental->grand_total,
                $pricing->addMoney(
                    $pricing->calculatePaidTotal($rental->payments),
                    (int) $rental->waived_amount,
                ),
            ),
            'lateMinutes' => max(0, intdiv(now()->getTimestamp() - $rental->due_at->getTimestamp(), 60)),
            'projectedOutstandingBalance' => $pricing->calculateOutstandingBalance(
                $pricing->calculateRentalGrandTotal(
                    (int) $rental->subtotal,
                    (int) $rental->discount,
                    $rental->status === RentalStatus::Active
                        ? $pricing->calculateLateFee(
                            $rental->rentalItems,
                            $rental->rentalItems->mapWithKeys(fn ($line) => [$line->item_id => $line->item]),
                            $rental->due_at,
                            now(),
                        )
                        : (int) $rental->late_fee,
                    (int) $rental->damage_fee,
                    (int) $rental->deposit_amount,
                ),
                $pricing->addMoney($pricing->calculatePaidTotal($rental->payments), (int) $rental->waived_amount),
            ),
            'estimatedLateFee' => $rental->status === RentalStatus::Active
                ? $pricing->calculateLateFee(
                    $rental->rentalItems,
                    $rental->rentalItems->mapWithKeys(fn ($line) => [$line->item_id => $line->item]),
                    $rental->due_at,
                    now(),
                )
                : (int) $rental->late_fee,
        ]);
    }

    public function storePhotos(
        StoreRentalPhotosRequest $request,
        Rental $rental,
        StoreRentalPhotos $storePhotos,
        RentalPhotoStorage $photoStorage,
    ): RedirectResponse {
        $storePhotos->handle(
            $request->user(),
            $rental,
            RentalPhotoType::from($request->validated('type')),
            $request->validated('photos'),
            $photoStorage,
        );

        return redirect()
            ->route('rentals.show', $rental)
            ->with('success', 'Foto kondisi berhasil ditambahkan.');
    }

    public function photo(
        Rental $rental,
        RentalPhoto $photo,
        StreamRentalPhoto $streamPhoto,
        Request $request,
    ): StreamedResponse {
        return $streamPhoto->handle($request->user(), $rental, $photo);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Rental>
     */
    private function filteredRentals(array $filters): Builder
    {
        return Rental::query()
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->where('start_at', '>=', $date.' 00:00:00'))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->where('start_at', '<', Carbon::parse($date, config('app.timezone'))->addDay()->startOfDay()))
            ->when($filters['code'] ?? null, function (Builder $query, string $code): void {
                $query->where('code', 'like', '%'.addcslashes($code, '\\%_').'%');
            })
            ->when($filters['customer'] ?? null, function (Builder $query, string $customer): void {
                $query->whereHas('customer', function (Builder $customerQuery) use ($customer): void {
                    $customerQuery->where('name', 'like', '%'.addcslashes($customer, '\\%_').'%')
                        ->orWhere('phone', 'like', '%'.addcslashes($customer, '\\%_').'%');
                });
            })
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $query->where(function (Builder $searchQuery) use ($term): void {
                    $searchQuery->where('code', 'like', '%'.addcslashes($term, '\\%_').'%')
                        ->orWhereHas('customer', function (Builder $customerQuery) use ($term): void {
                            $customerQuery->where('name', 'like', '%'.addcslashes($term, '\\%_').'%')
                                ->orWhere('phone', 'like', '%'.addcslashes($term, '\\%_').'%');
                        });
                });
            });
    }

    private function csvSafeValue(string $value): string
    {
        return preg_match('/^\s*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }
}
