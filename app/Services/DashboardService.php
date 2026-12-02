<?php

namespace App\Services;

use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Rental;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * @return array{
     *     activeCount: int,
     *     dueTodayCount: int,
     *     overdueCount: int,
     *     revenueToday: int,
     *     lowAvailabilityItems: Collection<int, Item>,
     *     recentRentals: \Illuminate\Database\Eloquent\Collection<int, Rental>
     * }
     */
    public function summary(): array
    {
        $now = now();
        $tomorrow = $now->copy()->addDay()->startOfDay();
        $today = $now->copy()->startOfDay();

        $rentalCounts = Rental::query()
            ->where('status', RentalStatus::Active->value)
            ->selectRaw('COUNT(*) as active_count')
            ->selectRaw(
                'SUM(CASE WHEN due_at >= ? AND due_at < ? THEN 1 ELSE 0 END) as due_today_count',
                [$now, $tomorrow],
            )
            ->selectRaw('SUM(CASE WHEN due_at < ? THEN 1 ELSE 0 END) as overdue_count', [$now])
            ->first();

        $revenueToday = (int) Payment::query()
            ->where('type', PaymentType::Payment->value)
            ->where('paid_at', '>=', $today)
            ->where('paid_at', '<', $tomorrow)
            ->sum('amount');

        $activeRentalQuantities = DB::table('rental_items')
            ->join('rentals', 'rentals.id', '=', 'rental_items.rental_id')
            ->where('rentals.status', RentalStatus::Active->value)
            ->select('rental_items.item_id')
            ->selectRaw('SUM(rental_items.qty) as rented_qty')
            ->groupBy('rental_items.item_id');

        $lowAvailabilityItems = Item::query()
            ->leftJoinSub($activeRentalQuantities, 'active_quantities', function ($join): void {
                $join->on('active_quantities.item_id', '=', 'items.id');
            })
            ->where('items.is_active', true)
            ->whereRaw('items.stock_total - COALESCE(active_quantities.rented_qty, 0) <= ?', [1])
            ->select(['items.id', 'items.code', 'items.name', 'items.stock_total'])
            ->selectRaw('items.stock_total - COALESCE(active_quantities.rented_qty, 0) as available_qty')
            ->orderBy('available_qty')
            ->orderBy('items.name')
            ->limit(5)
            ->get();

        return [
            'activeCount' => (int) ($rentalCounts->active_count ?? 0),
            'dueTodayCount' => (int) ($rentalCounts->due_today_count ?? 0),
            'overdueCount' => (int) ($rentalCounts->overdue_count ?? 0),
            'revenueToday' => $revenueToday,
            'lowAvailabilityItems' => $lowAvailabilityItems,
            'recentRentals' => Rental::query()
                ->with('customer:id,name,phone')
                ->latest('created_at')
                ->latest('id')
                ->limit(8)
                ->get(),
        ];
    }
}
