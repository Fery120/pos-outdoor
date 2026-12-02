<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;
use App\Services\RentalPricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnRental
{
    /**
     * @param  array{
     *     items: array<int, array{lost_qty: int, damage_fee: int, lost_fee?: int|null, note?: string|null}>,
     *     payment_amount: int,
     *     payment_method: string,
     *     collateral_returned: string,
     *     late_fee_override?: int|null,
     *     late_fee_override_reason?: string|null,
     *     waive_balance?: string|null,
     *     waiver_reason?: string|null
     * }  $data
     * @return array{change_amount: int, deposit_refund: int}
     */
    public function handle(User $user, Rental $rental, array $data, RentalPricingService $pricing): array
    {
        return DB::transaction(function () use ($user, $rental, $data, $pricing): array {
            $rental = Rental::query()->lockForUpdate()->findOrFail($rental->id);

            if ($rental->status !== RentalStatus::Active) {
                throw ValidationException::withMessages([
                    'rental' => 'Transaksi ini sudah tidak aktif dan tidak dapat diproses kembali.',
                ]);
            }

            $lines = RentalItem::query()
                ->where('rental_id', $rental->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $items = Item::query()
                ->whereIn('id', $lines->pluck('item_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lateMinutes = max(0, intdiv(now()->getTimestamp() - $rental->due_at->getTimestamp(), 60));
            $lateFee = $pricing->calculateLateFee($lines, $items, $rental->due_at, now());

            if (($data['late_fee_override'] ?? null) !== null) {
                if ($user->role !== UserRole::Admin) {
                    throw ValidationException::withMessages([
                        'late_fee_override' => 'Hanya admin yang dapat mengubah denda keterlambatan.',
                    ]);
                }

                $lateFee = (int) $data['late_fee_override'];
            }

            $damageFee = 0;
            $lostQuantityByItem = [];
            $lineUpdates = [];

            foreach ($lines as $line) {
                $submitted = $data['items'][$line->id];
                $lostQuantity = (int) $submitted['lost_qty'];
                $item = $items->get($line->item_id);

                if ($lostQuantity > $line->qty) {
                    throw ValidationException::withMessages([
                        "items.{$line->id}.lost_qty" => "Jumlah hilang tidak boleh melebihi {$line->qty} unit.",
                    ]);
                }

                $lostFee = ($submitted['lost_fee'] ?? null) !== null
                    ? (int) $submitted['lost_fee']
                    : $this->multiply((int) $item->replacement_cost, $lostQuantity);
                if ($lostFee > PHP_INT_MAX - (int) $submitted['damage_fee']) {
                    throw ValidationException::withMessages([
                        "items.{$line->id}.damage_fee" => 'Biaya kerusakan dan kehilangan terlalu besar.',
                    ]);
                }

                $lineDamageFee = (int) $submitted['damage_fee'] + $lostFee;
                if ($lineDamageFee > PHP_INT_MAX - $damageFee) {
                    throw ValidationException::withMessages([
                        "items.{$line->id}.damage_fee" => 'Biaya kerusakan dan kehilangan terlalu besar.',
                    ]);
                }
                $damageFee += $lineDamageFee;
                $lostQuantityByItem[$line->item_id] = ($lostQuantityByItem[$line->item_id] ?? 0) + $lostQuantity;
                $lineUpdates[] = [
                    'line' => $line,
                    'lost_qty' => $lostQuantity,
                    'damage_fee' => $lineDamageFee,
                    'return_note' => $submitted['note'] ?? null,
                ];
            }

            foreach ($lostQuantityByItem as $itemId => $lostQuantity) {
                $item = $items->get($itemId);
                if ($lostQuantity > $item->stock_total) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah kehilangan alat {$item->name} melebihi stok tercatat.",
                    ]);
                }
            }

            $grandTotal = $pricing->calculateRentalGrandTotal(
                (int) $rental->subtotal,
                (int) $rental->discount,
                $lateFee,
                $damageFee,
                (int) $rental->deposit_amount,
            );
            $paidTotal = (int) $rental->payments()
                ->whereIn('type', [PaymentType::Payment->value, PaymentType::DepositIn->value])
                ->sum('amount');
            $outstanding = $pricing->calculateOutstandingBalance(
                $grandTotal,
                $pricing->addMoney($paidTotal, (int) $rental->waived_amount),
            );
            $method = PaymentMethod::from($data['payment_method']);
            $tendered = (int) $data['payment_amount'];

            if ($method !== PaymentMethod::Cash && $tendered > $outstanding) {
                throw ValidationException::withMessages([
                    'payment_amount' => 'Pembayaran transfer atau QRIS tidak boleh melebihi sisa tagihan.',
                ]);
            }

            $paymentAmount = min($tendered, $outstanding);
            $remainingBalance = $outstanding - $paymentAmount;
            $waivedAmount = 0;

            if ($remainingBalance > 0) {
                if ($user->role !== UserRole::Admin || empty($data['waive_balance'])) {
                    throw ValidationException::withMessages([
                        'payment_amount' => 'Pelunasan harus menutup seluruh sisa tagihan.',
                    ]);
                }

                $waivedAmount = $remainingBalance;
            }

            $now = now();
            foreach ($lineUpdates as $update) {
                $update['line']->update([
                    'lost_qty' => $update['lost_qty'],
                    'damage_fee' => $update['damage_fee'],
                    'return_note' => $update['return_note'],
                ]);
            }

            foreach ($lostQuantityByItem as $itemId => $lostQuantity) {
                if ($lostQuantity > 0) {
                    $items->get($itemId)->decrement('stock_total', $lostQuantity);
                }
            }

            if ($paymentAmount > 0) {
                Payment::create([
                    'rental_id' => $rental->id,
                    'user_id' => $user->id,
                    'type' => PaymentType::Payment,
                    'method' => $method,
                    'amount' => $paymentAmount,
                    'paid_at' => $now,
                ]);
            }

            $depositCollected = (int) $rental->payments()
                ->where('type', PaymentType::DepositIn->value)
                ->sum('amount');
            $depositRefunded = (int) $rental->payments()
                ->where('type', PaymentType::DepositRefund->value)
                ->sum('amount');
            $depositRefund = min(
                max(0, (int) $rental->deposit_amount - $depositRefunded),
                max(0, $depositCollected - $depositRefunded),
            );

            if ($depositRefund > 0) {
                Payment::create([
                    'rental_id' => $rental->id,
                    'user_id' => $user->id,
                    'type' => PaymentType::DepositRefund,
                    'method' => $method,
                    'amount' => $depositRefund,
                    'paid_at' => $now,
                ]);
            }

            $rental->update([
                'status' => RentalStatus::Returned,
                'returned_at' => $now,
                'late_fee' => $lateFee,
                'damage_fee' => $damageFee,
                'grand_total' => $grandTotal,
                'collateral_returned_at' => $now,
                'waived_amount' => (int) $rental->waived_amount + $waivedAmount,
                'waiver_reason' => $waivedAmount > 0 ? $data['waiver_reason'] : $rental->waiver_reason,
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'rental.returned',
                'subject_type' => Rental::class,
                'subject_id' => $rental->id,
                'properties' => [
                    'late_minutes' => $lateMinutes,
                    'late_fee' => $lateFee,
                    'late_fee_override_reason' => ($data['late_fee_override'] ?? null) !== null
                        ? ($data['late_fee_override_reason'] ?? null)
                        : null,
                    'damage_fee' => $damageFee,
                    'lost_quantities' => $lostQuantityByItem,
                    'waived_amount' => $waivedAmount,
                    'waiver_reason' => $waivedAmount > 0 ? $data['waiver_reason'] : null,
                    'deposit_refund' => $depositRefund,
                ],
                'created_at' => $now,
            ]);

            return [
                'change_amount' => max(0, $tendered - $paymentAmount),
                'deposit_refund' => $depositRefund,
            ];
        }, attempts: 3);
    }

    private function multiply(int $left, int $right): int
    {
        if ($left < 0 || $right < 0 || ($left !== 0 && $right > intdiv(PHP_INT_MAX, $left))) {
            throw ValidationException::withMessages([
                'items' => 'Biaya kehilangan terlalu besar untuk dihitung.',
            ]);
        }

        return $left * $right;
    }
}
