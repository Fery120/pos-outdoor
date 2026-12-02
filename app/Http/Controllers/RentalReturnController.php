<?php

namespace App\Http\Controllers;

use App\Actions\ExtendRental;
use App\Actions\ReturnRental;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Http\Requests\ExtendRentalRequest;
use App\Http\Requests\ReturnRentalRequest;
use App\Models\Customer;
use App\Models\Rental;
use App\Services\RentalPricingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RentalReturnController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $rentals = Rental::query()
            ->active()
            ->with('customer:id,name,phone')
            ->when(filled($search), function (Builder $query) use ($search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('code', 'like', '%'.addcslashes($search, '\\%_').'%')
                        ->orWhereHas('customer', function (Builder $customerQuery) use ($search): void {
                            $customerQuery->where('name', 'like', '%'.addcslashes($search, '\\%_').'%')
                                ->orWhere('phone', 'like', '%'.addcslashes($search, '\\%_').'%');
                        });
                });
            })
            ->orderBy('due_at')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('rentals.returns.index', compact('rentals', 'search'));
    }

    public function store(
        ReturnRentalRequest $request,
        Rental $rental,
        ReturnRental $returnRental,
        RentalPricingService $pricing,
    ): RedirectResponse {
        $result = $returnRental->handle($request->user(), $rental, $request->validated(), $pricing);

        return redirect()
            ->route('rentals.show', $rental)
            ->with('success', 'Pengembalian berhasil diproses.')
            ->with('cash_change', $result['change_amount'])
            ->with('deposit_refund', $result['deposit_refund']);
    }

    public function extend(
        ExtendRentalRequest $request,
        Rental $rental,
        ExtendRental $extendRental,
        RentalPricingService $pricing,
    ): RedirectResponse {
        $result = $extendRental->handle(
            $request->user(),
            $rental,
            (int) $request->validated('additional_days'),
            $pricing,
        );

        return redirect()
            ->route('rentals.show', $rental)
            ->with('success', 'Masa sewa berhasil diperpanjang.')
            ->with('extension_cost', $result['additional_cost']);
    }
}
