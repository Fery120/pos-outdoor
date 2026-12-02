<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\Item;
use App\Models\Payment;
use App\Models\RentalItem;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RentalPricingService
{
    /**
     * @param  array<int, Item>  $items
     * @param  array<int, int>  $quantities
     * @return array{lines: array<int, array{item_id: int, qty: int, daily_price: int, days: int, line_total: int}>, subtotal: int}
     */
    public function calculateLines(array $items, array $quantities, int $durationDays): array
    {
        $lines = [];
        $subtotal = 0;

        foreach ($items as $item) {
            $quantity = $quantities[$item->id];
            $lineTotal = $this->multiply(
                $this->multiply((int) $item->daily_price, $quantity),
                $durationDays,
            );
            $subtotal = $this->add($subtotal, $lineTotal);
            $lines[] = [
                'item_id' => $item->id,
                'qty' => $quantity,
                'daily_price' => (int) $item->daily_price,
                'days' => $durationDays,
                'line_total' => $lineTotal,
            ];
        }

        return ['lines' => $lines, 'subtotal' => $subtotal];
    }

    public function validateAndCalculateInvoiceTotal(int $subtotal, int $discount, UserRole $role): int
    {
        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount' => 'Diskon tidak boleh melebihi subtotal.',
            ]);
        }

        if ($role !== UserRole::Cashier) {
            return $this->calculateInvoiceTotal($subtotal, $discount);
        }

        $configuredPercent = Setting::getValue('cashier_max_discount_percent');
        $percent = filter_var($configuredPercent, FILTER_VALIDATE_INT);

        if ($percent === false || $percent < 0 || $percent > 100) {
            throw new RuntimeException('Pengaturan batas diskon kasir tidak valid.');
        }

        $maximumDiscount = intdiv($subtotal, 100) * $percent
            + intdiv(($subtotal % 100) * $percent, 100);

        if ($discount > $maximumDiscount) {
            throw ValidationException::withMessages([
                'discount' => "Diskon kasir maksimal {$percent}% dari subtotal.",
            ]);
        }

        return $this->calculateInvoiceTotal($subtotal, $discount);
    }

    public function calculateInvoiceTotal(int $subtotal, int $discount): int
    {
        if ($discount > $subtotal) {
            throw new RuntimeException('Diskon transaksi melebihi subtotal yang tersimpan.');
        }

        return $subtotal - $discount;
    }

    public function calculateGrandTotal(int $invoiceTotal, int $depositAmount): int
    {
        return $this->add($invoiceTotal, $depositAmount);
    }

    public function calculateRentalGrandTotal(
        int $subtotal,
        int $discount,
        int $lateFee,
        int $damageFee,
        int $depositAmount,
    ): int {
        if ($discount > $subtotal) {
            throw new RuntimeException('Diskon transaksi melebihi subtotal yang tersimpan.');
        }

        $total = $subtotal - $discount;
        $total = $this->add($total, $lateFee);
        $total = $this->add($total, $damageFee);

        return $this->add($total, $depositAmount);
    }

    /**
     * @param  iterable<Payment>  $payments
     */
    public function calculatePaidTotal(iterable $payments): int
    {
        $paidTotal = 0;

        foreach ($payments as $payment) {
            if (in_array($payment->type, [PaymentType::Payment, PaymentType::DepositIn], true)) {
                $paidTotal = $this->add($paidTotal, (int) $payment->amount);
            }
        }

        return $paidTotal;
    }

    public function calculateOutstandingBalance(int $grandTotal, int $paidTotal): int
    {
        return max(0, $grandTotal - $paidTotal);
    }

    public function addMoney(int $left, int $right): int
    {
        return $this->add($left, $right);
    }

    /**
     * @param  iterable<RentalItem>  $rentalItems
     * @param  Collection<int, Item>  $items
     */
    public function calculateLateFee(iterable $rentalItems, Collection $items, Carbon $dueAt, Carbon $returnedAt): int
    {
        $graceMinutes = filter_var(Setting::getValue('late_grace_minutes', '120'), FILTER_VALIDATE_INT);

        if ($graceMinutes === false || $graceMinutes < 0) {
            throw new RuntimeException('Pengaturan toleransi keterlambatan tidak valid.');
        }

        $lateMinutes = max(0, intdiv($returnedAt->getTimestamp() - $dueAt->getTimestamp(), 60));

        if ($lateMinutes <= $graceMinutes) {
            return 0;
        }

        $lateDays = intdiv($lateMinutes, 1440) + ($lateMinutes % 1440 > 0 ? 1 : 0);
        $dailyTotal = 0;

        foreach ($rentalItems as $rentalItem) {
            $lineRate = $this->multiply(
                (int) $rentalItem->daily_price,
                (int) $rentalItem->qty,
                'items',
            );
            $dailyTotal = $this->add($dailyTotal, $lineRate, 'items');
        }

        $baseLateFee = $this->multiply($dailyTotal, $lateDays, 'items');
        $multiplier = Setting::getValue('late_fee_multiplier', '1');

        if (! preg_match('/^(0|[1-9]\d*)(?:\.(\d{1,4}))?$/', $multiplier, $matches)) {
            throw new RuntimeException('Pengaturan pengali denda keterlambatan tidak valid.');
        }

        $fraction = $matches[2] ?? '';
        $denominator = 10 ** strlen($fraction);
        $numerator = ((int) $matches[1] * $denominator) + (int) ($fraction === '' ? 0 : $fraction);
        $scaledFee = $this->multiply($baseLateFee, $numerator, 'items');
        $roundedFee = intdiv($scaledFee, $denominator);

        if (($scaledFee % $denominator) * 2 >= $denominator) {
            $roundedFee = $this->add($roundedFee, 1, 'items');
        }

        return $roundedFee;
    }

    /**
     * @param  iterable<RentalItem>  $rentalItems
     * @return array{total: int, line_totals: array<int, int>}
     */
    public function calculateExtensionTotal(iterable $rentalItems, int $additionalDays): array
    {
        $total = 0;
        $lineTotals = [];

        foreach ($rentalItems as $rentalItem) {
            $lineTotal = $this->multiply(
                $this->multiply((int) $rentalItem->daily_price, (int) $rentalItem->qty, 'days'),
                $additionalDays,
                'days',
            );
            $total = $this->add($total, $lineTotal, 'days');
            $lineTotals[$rentalItem->id] = $lineTotal;
        }

        return ['total' => $total, 'line_totals' => $lineTotals];
    }

    /**
     * @return array{payment_amount: int, change_amount: int}
     */
    public function settlePayment(int $tendered, int $invoiceTotal, PaymentMethod $method): array
    {
        if ($method !== PaymentMethod::Cash && $tendered > $invoiceTotal) {
            throw ValidationException::withMessages([
                'payment_amount' => 'Pembayaran transfer atau QRIS tidak boleh melebihi sisa tagihan.',
            ]);
        }

        return [
            'payment_amount' => min($tendered, $invoiceTotal),
            'change_amount' => max(0, $tendered - $invoiceTotal),
        ];
    }

    private function multiply(int $left, int $right, string $field = 'items'): int
    {
        if ($left < 0 || $right < 0 || ($left !== 0 && $right > intdiv(PHP_INT_MAX, $left))) {
            throw ValidationException::withMessages([
                $field => 'Nilai uang terlalu besar untuk dihitung.',
            ]);
        }

        return $left * $right;
    }

    private function add(int $left, int $right, string $field = 'items'): int
    {
        if ($left < 0 || $right < 0 || $right > PHP_INT_MAX - $left) {
            throw ValidationException::withMessages([
                $field => 'Nilai uang terlalu besar untuk dihitung.',
            ]);
        }

        return $left + $right;
    }
}
