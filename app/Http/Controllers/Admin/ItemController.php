<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreItemRequest;
use App\Http\Requests\Admin\UpdateItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Services\ItemManagementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $items = Item::query()
            ->with('category')
            ->withCount('rentalItems')
            ->withSum([
                'rentalItems as active_rented_qty' => fn (Builder $query) => $query->whereHas(
                    'rental',
                    fn (Builder $rentalQuery) => $rentalQuery->active(),
                ),
            ], 'qty')
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $search = $request->string('q')->trim()->toString();
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('category_id'), fn (Builder $query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->input('status') === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('items.index', [
            'items' => $items,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('items.create', [
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreItemRequest $request, ItemManagementService $items): RedirectResponse
    {
        $data = $request->safe()->except('photo');
        $data['is_active'] = $request->boolean('is_active');
        $items->create($data, $request->file('photo'));

        return redirect()->route('items.index')->with('success', 'Alat berhasil ditambahkan.');
    }

    public function edit(Item $item): View
    {
        return view('items.edit', [
            'item' => $item,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(
        UpdateItemRequest $request,
        Item $item,
        ItemManagementService $items,
    ): RedirectResponse {
        $data = $request->safe()->except('photo');
        $data['is_active'] = $request->boolean('is_active');
        $items->update($item, $data, $request->file('photo'));

        return redirect()->route('items.index')->with('success', 'Data alat berhasil diperbarui.');
    }

    public function destroy(Item $item, ItemManagementService $items): RedirectResponse
    {
        $deleted = $items->delete($item);

        return redirect()->route('items.index')->with(
            'success',
            $deleted ? 'Alat berhasil dihapus.' : 'Alat memiliki riwayat sewa dan telah dinonaktifkan.',
        );
    }
}
