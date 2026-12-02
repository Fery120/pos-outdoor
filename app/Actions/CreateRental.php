<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RentalPhotoType;
use App\Enums\RentalStatus;
use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\RentalPhoto;
use App\Models\User;
use App\Services\RentalPhotoStorage;
use App\Services\RentalPricingService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CreateRental
{
    /**
     * @param  array{
     *     customer_id: int,
     *     items: array<int, array{item_id: int, qty: int}>,
     *     duration_days: int,
     *     start_at: string,
     *     discount?: int|null,
     *     deposit_amount?: int|null,
     *     collateral_type: string,
     *     collateral_note?: string|null,
     *     collateral_photos: array<int, UploadedFile>,
     *     consent: string,
     *     payment_amount?: int|null,
     *     payment_method: string
     * }  $data
     * @return array{rental: Rental, change_amount: int}
     */
    public function handle(
        User $user,
        array $data,
        RentalPricingService $pricing,
        RentalPhotoStorage $photoStorage,
    ): array {
        $quantities = collect($data['items'])->mapWithKeys(
            fn (array $line): array => [(int) $line['item_id'] => (int) $line['qty']],
        )->all();
        $itemIds = array_keys($quantities);
        $photoPaths = $photoStorage->prepare($data['collateral_photos']);

        try {
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                try {
                    return DB::transaction(function () use ($user, $data, $pricing, $quantities, $itemIds, $photoPaths): array {
                        $items = Item::query()
                            ->whereIn('id', $itemIds)
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get();

                        if ($items->count() !== count($itemIds)) {
                            throw ValidationException::withMessages([
                                'items' => 'Salah satu alat sudah tidak tersedia.',
                            ]);
                        }

                        $rentedQuantities = RentalItem::query()
                            ->selectRaw('item_id, SUM(qty) as rented_qty')
                            ->whereIn('item_id', $itemIds)
                            ->whereHas('rental', fn ($query) => $query->active())
                            ->groupBy('item_id')
                            ->pluck('rented_qty', 'item_id');

                        foreach ($items as $item) {
                            if (! $item->is_active || $item->trashed()) {
                                throw ValidationException::withMessages([
                                    'items' => "Alat {$item->name} sedang tidak aktif.",
                                ]);
                            }

                            $availableQuantity = max(0, $item->stock_total - (int) $rentedQuantities->get($item->id, 0));

                            if ($quantities[$item->id] > $availableQuantity) {
                                throw ValidationException::withMessages([
                                    'items' => "Stok {$item->name} tersisa {$availableQuantity}; kurangi jumlah alat.",
                                ]);
                            }
                        }

                        $durationDays = (int) $data['duration_days'];
                        $totals = $pricing->calculateLines($items->all(), $quantities, $durationDays);
                        $discount = (int) ($data['discount'] ?? 0);
                        $invoiceTotal = $pricing->validateAndCalculateInvoiceTotal($totals['subtotal'], $discount, $user->role);
                        $depositAmount = (int) ($data['deposit_amount'] ?? 0);
                        $grandTotal = $pricing->calculateGrandTotal($invoiceTotal, $depositAmount);
                        $paymentMethod = PaymentMethod::from($data['payment_method']);
                        $settlement = $pricing->settlePayment(
                            (int) ($data['payment_amount'] ?? 0),
                            $invoiceTotal,
                            $paymentMethod,
                        );

                        $startAt = Carbon::createFromFormat('Y-m-d\TH:i', $data['start_at'], config('app.timezone'));
                        $now = now();
                        $code = $this->nextRentalCode($now);
                        $rental = Rental::create([
                            'code' => $code,
                            'customer_id' => (int) $data['customer_id'],
                            'user_id' => $user->id,
                            'status' => RentalStatus::Active,
                            'start_at' => $startAt,
                            'due_at' => $startAt->copy()->addDays($durationDays),
                            'duration_days' => $durationDays,
                            'subtotal' => $totals['subtotal'],
                            'discount' => $discount,
                            'late_fee' => 0,
                            'damage_fee' => 0,
                            'grand_total' => $grandTotal,
                            'deposit_amount' => $depositAmount,
                            'collateral_type' => $data['collateral_type'],
                            'collateral_note' => $data['collateral_note'] ?? null,
                            'consent_at' => $now,
                        ]);

                        foreach ($photoPaths as $path) {
                            RentalPhoto::create([
                                'rental_id' => $rental->id,
                                'type' => RentalPhotoType::Collateral,
                                'path' => $path,
                                'uploaded_by' => $user->id,
                            ]);
                        }

                        foreach ($totals['lines'] as $line) {
                            RentalItem::create(['rental_id' => $rental->id, ...$line]);
                        }

                        if ($settlement['payment_amount'] > 0) {
                            Payment::create([
                                'rental_id' => $rental->id,
                                'user_id' => $user->id,
                                'type' => PaymentType::Payment,
                                'method' => $paymentMethod,
                                'amount' => $settlement['payment_amount'],
                                'paid_at' => $now,
                            ]);
                        }

                        if ($depositAmount > 0) {
                            Payment::create([
                                'rental_id' => $rental->id,
                                'user_id' => $user->id,
                                'type' => PaymentType::DepositIn,
                                'method' => $paymentMethod,
                                'amount' => $depositAmount,
                                'paid_at' => $now,
                            ]);
                        }

                        ActivityLog::create([
                            'user_id' => $user->id,
                            'action' => 'rental.created',
                            'subject_type' => Rental::class,
                            'subject_id' => $rental->id,
                            'properties' => [
                                'code' => $rental->code,
                                'subtotal' => $rental->subtotal,
                                'discount' => $rental->discount,
                                'grand_total' => $rental->grand_total,
                                'deposit_amount' => $rental->deposit_amount,
                            ],
                            'created_at' => $now,
                        ]);

                        return ['rental' => $rental, 'change_amount' => $settlement['change_amount']];
                    }, attempts: 3);
                } catch (QueryException $exception) {
                    if (! $this->isRentalCodeConflict($exception)) {
                        throw $exception;
                    }

                    if ($attempt === 3) {
                        throw new RuntimeException('Nomor transaksi gagal dibuat setelah beberapa percobaan.', previous: $exception);
                    }
                }
            }

            throw new RuntimeException('Nomor transaksi gagal dibuat.');
        } catch (Throwable $exception) {
            $photoStorage->delete($photoPaths);
            throw $exception;
        }
    }

    private function nextRentalCode(Carbon $now): string
    {
        $prefix = 'RNT-'.$now->format('ymd').'-';
        $lastCode = Rental::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->lockForUpdate()
            ->value('code');
        $sequence = $lastCode === null ? 1 : ((int) substr($lastCode, -4)) + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    private function isRentalCodeConflict(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'rentals.code')
            || str_contains($message, 'rentals_code_unique');
    }
}
