<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Models\Item;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RentalReportService
{
    /**
     * @return array{
     *     revenueByPeriod: array<int, array{period: string, method: string, total: int}>,
     *     bestSellingItems: Collection<int, Item>,
     *     dailyCash: array<int, array{date: string, cash: int, transfer: int, qris: int, deposit_in: int, deposit_refund: int}>
     * }
     */
    public function build(Carbon $from, Carbon $to, string $period): array
    {
        $periodExpression = $this->periodExpression($period);
        $revenueByPeriod = Payment::query()
            ->where('type', PaymentType::Payment->value)
            ->whereBetween('paid_at', [$from, $to])
            ->selectRaw("{$periodExpression} as period, method, SUM(amount) as total")
            ->groupByRaw("{$periodExpression}, method")
            ->orderBy('period')
            ->orderBy('method')
            ->get()
            ->map(fn (Payment $payment): array => [
                'period' => (string) $payment->period,
                'method' => (string) $payment->method->value,
                'total' => (int) $payment->total,
            ])
            ->all();

        $dailyCash = Payment::query()
            ->whereBetween('paid_at', [$from, $to])
            ->whereIn('type', [
                PaymentType::Payment->value,
                PaymentType::DepositIn->value,
                PaymentType::DepositRefund->value,
            ])
            ->selectRaw('DATE(paid_at) as date')
            ->selectRaw(
                'SUM(CASE WHEN type = ? AND method = ? THEN amount ELSE 0 END) as cash',
                [PaymentType::Payment->value, PaymentMethod::Cash->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN type = ? AND method = ? THEN amount ELSE 0 END) as transfer',
                [PaymentType::Payment->value, PaymentMethod::Transfer->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN type = ? AND method = ? THEN amount ELSE 0 END) as qris',
                [PaymentType::Payment->value, PaymentMethod::Qris->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN type = ? THEN amount ELSE 0 END) as deposit_in',
                [PaymentType::DepositIn->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN type = ? THEN amount ELSE 0 END) as deposit_refund',
                [PaymentType::DepositRefund->value],
            )
            ->groupByRaw('DATE(paid_at)')
            ->orderBy('date')
            ->get()
            ->map(fn (Payment $payment): array => [
                'date' => (string) $payment->date,
                'cash' => (int) $payment->cash,
                'transfer' => (int) $payment->transfer,
                'qris' => (int) $payment->qris,
                'deposit_in' => (int) $payment->deposit_in,
                'deposit_refund' => (int) $payment->deposit_refund,
            ])
            ->all();

        $bestSellingItems = Item::query()
            ->join('rental_items', 'rental_items.item_id', '=', 'items.id')
            ->join('rentals', 'rentals.id', '=', 'rental_items.rental_id')
            ->whereIn('rentals.status', [RentalStatus::Active->value, RentalStatus::Returned->value])
            ->whereBetween('rentals.start_at', [$from, $to])
            ->select(['items.id', 'items.code', 'items.name'])
            ->selectRaw('SUM(rental_items.qty) as rented_quantity')
            ->groupBy('items.id', 'items.code', 'items.name')
            ->orderByDesc('rented_quantity')
            ->orderBy('items.name')
            ->limit(10)
            ->get();

        return compact('revenueByPeriod', 'bestSellingItems', 'dailyCash');
    }

    private function periodExpression(string $period): string
    {
        $driver = DB::connection()->getDriverName();

        if ($period === 'month') {
            return $driver === 'sqlite'
                ? "strftime('%Y-%m', paid_at)"
                : "DATE_FORMAT(paid_at, '%Y-%m')";
        }

        return 'DATE(paid_at)';
    }
}
