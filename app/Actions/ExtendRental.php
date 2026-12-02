<?php

namespace App\Actions;

use App\Enums\RentalStatus;
use App\Models\ActivityLog;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;
use App\Services\RentalPricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExtendRental
{
    /**
     * @return array{additional_cost: int}
     */
    public function handle(User $user, Rental $rental, int $additionalDays, RentalPricingService $pricing): array
    {
        return DB::transaction(function () use ($user, $rental, $additionalDays, $pricing): array {
            $rental = Rental::query()->lockForUpdate()->findOrFail($rental->id);

            if ($rental->status !== RentalStatus::Active) {
                throw ValidationException::withMessages([
                    'rental' => 'Hanya transaksi aktif yang dapat diperpanjang.',
                ]);
            }

            $lines = RentalItem::query()
                ->where('rental_id', $rental->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $extension = $pricing->calculateExtensionTotal($lines, $additionalDays);
            $subtotal = $pricing->addMoney((int) $rental->subtotal, $extension['total']);
            $grandTotal = $pricing->calculateRentalGrandTotal(
                $subtotal,
                (int) $rental->discount,
                (int) $rental->late_fee,
                (int) $rental->damage_fee,
                (int) $rental->deposit_amount,
            );

            foreach ($lines as $line) {
                $line->update([
                    'days' => (int) $line->days + $additionalDays,
                    'line_total' => (int) $line->line_total + $extension['line_totals'][$line->id],
                ]);
            }

            $rental->update([
                'duration_days' => (int) $rental->duration_days + $additionalDays,
                'due_at' => $rental->due_at->copy()->addDays($additionalDays),
                'subtotal' => $subtotal,
                'grand_total' => $grandTotal,
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'rental.extended',
                'subject_type' => Rental::class,
                'subject_id' => $rental->id,
                'properties' => [
                    'additional_days' => $additionalDays,
                    'additional_cost' => $extension['total'],
                    'due_at' => $rental->due_at->toIso8601String(),
                ],
                'created_at' => now(),
            ]);

            return ['additional_cost' => $extension['total']];
        }, attempts: 3);
    }
}
