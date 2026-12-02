@extends('layouts.app')

@section('title', 'Sewa baru · '.config('app.name'))

@section('content')
    <div
        data-customer-search-url="{{ route('customers.search') }}"
        data-quick-store-url="{{ route('customers.quick-store') }}"
        data-item-search-url="{{ route('rental-items.search') }}"
        data-cashier-discount-percent="{{ $cashierMaxDiscountPercent }}"
        data-is-admin="{{ auth()->user()->role->value === 'admin' ? 'true' : 'false' }}"
        data-start-at="{{ old('start_at', $startAt) }}"
        data-initial-state="{{ json_encode([
            'customer' => $initialCustomer,
            'cart' => $initialCart,
            'durationDays' => $initialDurationDays,
            'startAt' => $startAt,
            'discount' => $initialDiscount,
            'depositAmount' => $initialDepositAmount,
            'paymentAmount' => $initialPaymentAmount,
            'paymentMethod' => $initialPaymentMethod,
            'collateralType' => old('collateral_type', 'ktp'),
            'collateralNote' => old('collateral_note', ''),
            'consent' => old('consent') === '1',
            'catalogItems' => $catalogItems,
            'categories' => $categories->map(fn ($category) => ['id' => $category->id, 'name' => $category->name])->values(),
        ], JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG) }}"
        x-data="rentalForm"
        x-on:quick-customer-submit="createCustomer()"
        x-on:rental-photos-updated="photoCount = $event.detail.count"
    >
        <header class="mb-6 flex flex-col gap-2">
            <h1 class="text-2xl font-bold text-text">Sewa baru</h1>
            <p class="text-sm text-text-muted">Pilih pelanggan, tambahkan alat, lalu selesaikan transaksi.</p>
        </header>

        <ol class="mb-6 grid grid-cols-4 gap-2 lg:hidden" aria-label="Langkah sewa baru">
            <template x-for="(step, index) in ['Pelanggan', 'Alat', 'Jaminan', 'Bayar']" :key="step">
                <li class="flex flex-col gap-2">
                    <span
                        class="h-1 rounded-full bg-border"
                        x-bind:class="activeStep >= index + 1 ? 'bg-primary' : 'bg-border'"
                    ></span>
                    <span
                        class="text-sm font-semibold"
                        x-bind:class="activeStep === index + 1 ? 'text-primary' : 'text-text-muted'"
                        x-text="step"
                    ></span>
                </li>
            </template>
        </ol>

        <form
            id="rental-form"
            action="{{ route('rentals.store') }}"
            method="POST"
            enctype="multipart/form-data"
            novalidate
            class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.45fr)_minmax(22rem,0.8fr)] lg:grid-rows-[auto_1fr] lg:gap-6"
        >
            @csrf
            <input data-rental-photo-input type="file" name="collateral_photos[]" multiple class="sr-only">
            <input type="hidden" name="customer_id" :value="selectedCustomer?.id ?? ''">
            <input type="hidden" name="duration_days" :value="durationDays">
            <input type="hidden" name="start_at" :value="startAt">
            <input type="hidden" name="discount" :value="discount">
            <input type="hidden" name="deposit_amount" :value="depositAmount">
            <input type="hidden" name="collateral_type" :value="collateralType">
            <input type="hidden" name="collateral_note" :value="collateralNote">
            <input type="hidden" name="payment_amount" :value="paymentAmount">
            <input type="hidden" name="payment_method" :value="paymentMethod">
            <input type="hidden" name="consent" :value="consent ? '1' : ''">
            <template x-for="(item, index) in cart" :key="item.id">
                <div>
                    <input type="hidden" :name="`items[${index}][item_id]`" :value="item.id">
                    <input type="hidden" :name="`items[${index}][qty]`" :value="item.qty">
                </div>
            </template>

            <section id="step-customer" class="lg:col-start-2 lg:row-start-1" aria-labelledby="customer-heading">
                <x-card>
                    <div class="flex flex-col gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="customer-heading" class="text-lg font-semibold text-text">Pelanggan</h2>
                                <p class="text-sm text-text-muted">Cari nama atau nomor HP.</p>
                            </div>
                            <x-modal name="quick-customer" title="Tambah pelanggan cepat" description="Isi nama dan nomor HP pelanggan." x-on:quick-customer-created.window="close()">
                                <x-slot:trigger>
                                    <x-button type="button" variant="secondary">Tambah cepat</x-button>
                                </x-slot:trigger>
                                <div class="flex flex-col gap-4">
                                    <div class="flex flex-col gap-2">
                                        <label for="quick-customer-name" class="text-sm font-semibold text-text">Nama pelanggan</label>
                                        <input id="quick-customer-name" type="text" x-model="quickCustomerName" autocomplete="name" maxlength="255" class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
                                    </div>
                                    <div class="flex flex-col gap-2">
                                        <label for="quick-customer-phone" class="text-sm font-semibold text-text">Nomor HP</label>
                                        <input id="quick-customer-phone" type="tel" x-model="quickCustomerPhone" autocomplete="tel" minlength="8" maxlength="20" x-on:keydown.enter.prevent="createCustomer()" class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
                                    </div>
                                    <p x-cloak x-show="quickCustomerError" role="alert" class="text-sm font-semibold text-danger" x-text="quickCustomerError"></p>
                                    <x-button type="button" x-on:click="$dispatch('quick-customer-submit')" x-bind:loading="quickCustomerLoading" x-bind:disabled="quickCustomerLoading">
                                        Tambah dan pilih pelanggan
                                    </x-button>
                                </div>
                            </x-modal>
                        </div>

                        <template x-if="selectedCustomer">
                            <div class="flex items-center justify-between gap-3 rounded-control border border-primary/30 bg-primary/5 p-4">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-text" x-text="selectedCustomer.name"></p>
                                    <p class="text-sm text-text-muted" x-text="selectedCustomer.phone"></p>
                                </div>
                                <button type="button" x-on:click="selectedCustomer = null; activeStep = 1" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-danger hover:bg-danger/10">Ganti</button>
                            </div>
                        </template>

                        <template x-if="!selectedCustomer">
                            <div class="flex flex-col gap-3">
                                <label for="customer-search" class="sr-only">Cari nama atau nomor HP pelanggan</label>
                                <input
                                    id="customer-search"
                                    type="search"
                                    x-model="customerQuery"
                                    x-on:input.debounce.300ms="searchCustomers()"
                                    autocomplete="off"
                                    placeholder="Ketik nama atau nomor HP..."
                                    class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base text-text placeholder:text-text-muted"
                                >
                                <p x-cloak x-show="customerSearchError" role="alert" class="text-sm text-danger" x-text="customerSearchError"></p>
                                <ul x-cloak x-show="customerResults.length" class="flex max-h-56 flex-col divide-y divide-border overflow-y-auto rounded-control border border-border">
                                    <template x-for="customer in customerResults" :key="customer.id">
                                        <li>
                                            <button type="button" x-on:click="selectCustomer(customer)" class="flex min-h-14 w-full flex-col items-start justify-center px-4 py-2 text-left hover:bg-surface-muted">
                                                <span class="font-semibold text-text" x-text="customer.name"></span>
                                                <span class="text-sm text-text-muted" x-text="customer.phone"></span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                                <p x-cloak x-show="customerQuery.trim().length >= 2 && customerResults.length === 0 && !customerSearchError" class="text-sm text-text-muted">Pelanggan tidak ditemukan. Gunakan tombol Tambah cepat.</p>
                                @error('customer_id')
                                    <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </template>
                    </div>
                </x-card>
            </section>

            <section id="step-items" class="flex min-w-0 flex-col gap-4 lg:col-start-1 lg:row-span-2" aria-labelledby="catalog-heading">
                <x-card>
                    <div class="flex flex-col gap-5">
                        <div>
                            <h2 id="catalog-heading" class="text-lg font-semibold text-text">Katalog alat</h2>
                            <p class="text-sm text-text-muted">Stok akan diperiksa kembali saat transaksi disimpan.</p>
                        </div>

                        <div class="relative">
                            <label for="item-search" class="sr-only">Cari alat berdasarkan nama atau kode</label>
                            <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-text-muted" />
                            <input
                                id="item-search"
                                type="search"
                                x-model="itemQuery"
                                x-on:input.debounce.250ms="searchItems()"
                                x-on:keydown.enter.prevent="addFirstResult()"
                                autocomplete="off"
                                placeholder="Cari nama atau kode alat..."
                                class="min-h-14 w-full rounded-card border border-border bg-surface px-12 py-3 text-base text-text placeholder:text-text-muted focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20"
                                aria-describedby="item-search-help"
                            >
                            <span id="item-search-help" class="sr-only">Tekan garis miring untuk fokus ke pencarian. Tekan Enter untuk menambahkan hasil pertama.</span>
                        </div>

                        <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" aria-label="Filter kategori">
                            <button
                                type="button"
                                x-on:click="selectCategory('')"
                                x-bind:aria-pressed="selectedCategoryId === ''"
                                x-bind:class="selectedCategoryId === '' ? 'border-primary bg-primary/10 text-primary' : 'border-border bg-surface text-text-muted hover:bg-surface-muted'"
                                class="min-h-11 shrink-0 rounded-full border px-4 text-sm font-semibold"
                            >Semua</button>
                            <template x-for="category in categories" :key="category.id">
                                <button
                                    type="button"
                                    x-on:click="selectCategory(String(category.id))"
                                    x-bind:aria-pressed="selectedCategoryId === String(category.id)"
                                    x-bind:class="selectedCategoryId === String(category.id) ? 'border-primary bg-primary/10 text-primary' : 'border-border bg-surface text-text-muted hover:bg-surface-muted'"
                                    class="min-h-11 shrink-0 rounded-full border px-4 text-sm font-semibold"
                                    x-text="category.name"
                                ></button>
                            </template>
                        </div>

                        <p x-cloak x-show="itemSearchError" role="alert" class="text-sm font-semibold text-danger" x-text="itemSearchError"></p>
                        @foreach ($errors->getMessages() as $key => $messages)
                            @if (str_starts_with($key, 'items'))
                                @foreach ($messages as $message)
                                    <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
                                @endforeach
                            @endif
                        @endforeach

                        <div x-cloak x-show="itemLoading" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" aria-label="Memuat katalog alat" aria-live="polite">
                            @for ($skeleton = 0; $skeleton < 6; $skeleton++)
                                <x-card>
                                    <div class="flex flex-col gap-3">
                                        <div class="aspect-[4/3] rounded-control bg-surface-muted animate-pulse motion-reduce:animate-none"></div>
                                        <x-skeleton :lines="2" />
                                        <div class="h-11 w-full rounded-control bg-surface-muted animate-pulse motion-reduce:animate-none"></div>
                                    </div>
                                </x-card>
                            @endfor
                        </div>

                        <div x-show="!itemLoading && itemResults.length > 0" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" aria-live="polite">
                            <template x-for="item in itemResults" :key="item.id">
                                <article class="flex min-w-0 flex-col overflow-hidden rounded-card border border-border bg-surface shadow-card">
                                    <div class="relative aspect-[4/3] overflow-hidden bg-surface-muted">
                                        <template x-if="item.photo_url">
                                            <img x-bind:src="item.photo_url" x-bind:alt="`Foto ${item.name}`" class="size-full object-cover" loading="lazy">
                                        </template>
                                        <template x-if="!item.photo_url">
                                            <div class="flex size-full items-center justify-center text-text-muted" aria-hidden="true">
                                                <x-icon name="mountain" class="size-10" />
                                            </div>
                                        </template>
                                        <span class="absolute left-3 top-3 rounded-full bg-surface px-3 py-1 text-sm font-semibold shadow-sm" x-bind:class="item.available_qty > 0 ? 'text-success' : 'text-danger'" x-text="`Tersedia ${item.available_qty}`"></span>
                                    </div>
                                    <div class="flex flex-1 flex-col gap-3 p-4">
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-text" x-text="item.name"></p>
                                            <p class="text-sm text-text-muted" x-text="item.code"></p>
                                        </div>
                                        <p class="font-bold tabular-nums text-text" x-text="`${formatMoney(item.daily_price)} / hari`"></p>
                                        <x-button type="button" variant="secondary" class="mt-auto w-full" x-bind:disabled="item.available_qty < 1" x-on:click="addItem(item)" x-bind:aria-label="`Tambah ${item.name}`">
                                            <x-icon name="plus" class="size-5" />
                                            Tambah
                                        </x-button>
                                    </div>
                                </article>
                            </template>
                        </div>

                        <div x-cloak x-show="!itemLoading && itemResults.length === 0" class="py-2">
                            <x-empty-state title="Alat tidak ditemukan" description="Coba kata pencarian atau kategori yang berbeda." />
                        </div>
                    </div>
                </x-card>
            </section>

            <aside class="hidden lg:sticky lg:top-20 lg:col-start-2 lg:row-start-2 lg:block" aria-label="Keranjang dan pembayaran">
                <x-card>
                    @include('rentals.partials.cart-content', ['fieldPrefix' => 'desktop'])
                </x-card>
            </aside>

            <div class="lg:hidden">
                <x-bottom-sheet name="rental-cart" title="Keranjang sewa" description="Periksa item, jaminan, dan pembayaran sebelum menyimpan.">
                    <x-slot:trigger>
                        <button
                            type="button"
                            class="fixed inset-x-4 bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-30 flex min-h-14 items-center justify-between gap-4 rounded-card bg-primary px-4 py-3 text-left text-on-primary shadow-overlay focus-visible:outline-offset-2 md:bottom-4"
                            aria-label="Buka keranjang sewa"
                        >
                            <span class="flex min-w-0 flex-col">
                                <span class="text-sm font-semibold" x-text="`${totalQuantity} alat · ${cart.length} jenis`"></span>
                                <span class="text-lg font-bold tabular-nums" x-text="formatMoney(grandTotal)"></span>
                            </span>
                            <span class="flex shrink-0 items-center gap-2 text-sm font-semibold">Lihat keranjang <x-icon name="chevron-down" class="size-5 rotate-180" /></span>
                        </button>
                    </x-slot:trigger>
                    @include('rentals.partials.cart-content', ['fieldPrefix' => 'mobile'])
                </x-bottom-sheet>
            </div>
        </form>
    </div>
@endsection
