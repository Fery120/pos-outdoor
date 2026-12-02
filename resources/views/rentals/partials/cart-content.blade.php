<div class="flex flex-col gap-5">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-text">Keranjang</h2>
            <p class="text-sm text-text-muted" x-text="`${totalQuantity} alat · ${cart.length} jenis`"></p>
        </div>
        <span class="rounded-full bg-primary/10 px-3 py-1 text-sm font-semibold text-primary" x-text="formatMoney(grandTotal)"></span>
    </div>

    <div class="flex max-h-64 flex-col gap-3 overflow-y-auto">
        <template x-for="item in cart" :key="item.id">
            <div class="flex flex-col gap-3 rounded-control border border-border p-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-text" x-text="item.name"></p>
                        <p class="text-sm text-text-muted" x-text="`${formatMoney(item.daily_price)} / hari`"></p>
                    </div>
                    <button type="button" x-on:click="removeItem(item.id)" class="inline-flex min-h-11 shrink-0 items-center rounded-control px-2 text-sm font-semibold text-danger hover:bg-danger/10">
                        Hapus
                    </button>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm font-semibold text-text" x-bind:id="'{{ $fieldPrefix }}-quantity-label-' + item.id">Jumlah</span>
                    <div role="group" x-bind:aria-labelledby="'{{ $fieldPrefix }}-quantity-label-' + item.id" class="inline-flex items-center gap-2">
                        <button
                            type="button"
                            x-on:click="decrementItem(item.id)"
                            x-bind:disabled="item.qty <= 1"
                            x-bind:aria-label="`Kurangi ${item.name}`"
                            class="inline-flex size-11 items-center justify-center rounded-control border border-border text-text hover:bg-surface-muted disabled:cursor-not-allowed disabled:opacity-50"
                        >−</button>
                        <span class="min-w-8 text-center font-semibold tabular-nums text-text" aria-live="polite" x-text="item.qty"></span>
                        <button
                            type="button"
                            x-on:click="incrementItem(item.id)"
                            x-bind:disabled="item.qty >= item.available_qty"
                            x-bind:aria-label="`Tambah ${item.name}`"
                            class="inline-flex size-11 items-center justify-center rounded-control border border-border text-text hover:bg-surface-muted disabled:cursor-not-allowed disabled:opacity-50"
                        >+</button>
                    </div>
                </div>
                <p class="text-right text-sm font-semibold tabular-nums text-text" x-text="formatMoney(item.daily_price * item.qty * durationDays)"></p>
            </div>
        </template>
        <template x-if="cart.length === 0">
            <p class="rounded-control border border-dashed border-border px-4 py-6 text-center text-sm text-text-muted">Belum ada alat. Tambahkan dari katalog.</p>
        </template>
    </div>

    <section class="flex flex-col gap-4 border-t border-border pt-5" aria-labelledby="{{ $fieldPrefix }}-rental-heading">
        <h3 id="{{ $fieldPrefix }}-rental-heading" class="font-semibold text-text">Durasi sewa</h3>
        <div class="flex flex-col gap-2">
            <label for="{{ $fieldPrefix }}-duration-days" class="text-sm font-semibold text-text">Durasi (hari)</label>
            <input id="{{ $fieldPrefix }}-duration-days" type="number" min="1" step="1" inputmode="numeric" x-model.number="durationDays" x-on:focus="activeStep = 2" class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base tabular-nums text-text">
            @error('duration_days')
                <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
            @enderror
            <p x-cloak x-show="!Number.isInteger(Number(durationDays)) || Number(durationDays) < 1" role="alert" class="text-sm font-semibold text-danger">Durasi minimal 1 hari.</p>
        </div>
        <div class="flex flex-col gap-2">
            <label for="{{ $fieldPrefix }}-start-at" class="text-sm font-semibold text-text">Tanggal dan jam mulai</label>
            <input id="{{ $fieldPrefix }}-start-at" type="datetime-local" x-model="startAt" x-on:focus="activeStep = 2" class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
            @error('start_at')
                <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
            @enderror
            <p x-cloak x-show="!startAt" role="alert" class="text-sm font-semibold text-danger">Tanggal dan jam mulai wajib diisi.</p>
        </div>
        <div class="rounded-control bg-surface-muted p-3">
            <p class="text-sm text-text-muted">Perkiraan tanggal kembali</p>
            <p class="font-semibold text-text" x-text="dueAt || 'Pilih tanggal mulai dan durasi'"></p>
        </div>
    </section>

    <section class="flex flex-col gap-4 border-t border-border pt-5" aria-labelledby="{{ $fieldPrefix }}-collateral-heading" x-on:focusin="activeStep = 3">
        <h3 id="{{ $fieldPrefix }}-collateral-heading" class="font-semibold text-text">Jaminan</h3>
        <div class="flex flex-col gap-2">
            <label for="{{ $fieldPrefix }}-collateral-type" class="text-sm font-semibold text-text">Jenis jaminan</label>
            <select id="{{ $fieldPrefix }}-collateral-type" x-model="collateralType" class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
                @foreach ($collateralTypes as $type)
                    <option value="{{ $type->value }}">
                        {{ match ($type->value) {
                            'ktp' => 'KTP',
                            'sim' => 'SIM',
                            'student_card' => 'Kartu pelajar',
                            'passport' => 'Paspor',
                            default => 'Lainnya',
                        } }}
                    </option>
                @endforeach
            </select>
            @error('collateral_type')
                <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex flex-col gap-2">
            <label for="{{ $fieldPrefix }}-collateral-note" class="text-sm font-semibold text-text">Catatan jaminan (opsional)</label>
            <textarea id="{{ $fieldPrefix }}-collateral-note" rows="2" x-model="collateralNote" class="w-full rounded-control border border-border bg-surface px-3 py-2 text-base text-text"></textarea>
            @error('collateral_note')
                <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
            @enderror
            <p class="text-sm text-text-muted">Foto jaminan akan disimpan secara privat.</p>
        </div>
        <div class="flex flex-col gap-3">
            <h4 class="text-sm font-semibold text-text">Foto jaminan <span class="text-danger" aria-hidden="true">*</span></h4>
            <x-rental-photo-upload name="collateral_photos" />
            @foreach ($errors->getMessages() as $key => $messages)
                @if (str_starts_with($key, 'collateral_photos'))
                    @foreach ($messages as $message)
                        <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
                    @endforeach
                @endif
            @endforeach
            <label for="{{ $fieldPrefix }}-consent" class="flex min-h-11 items-start gap-3 text-sm text-text">
                <input id="{{ $fieldPrefix }}-consent" type="checkbox" x-model="consent" class="mt-1 size-5 shrink-0 rounded border-border text-primary focus-visible:ring-primary">
                <span>Pelanggan menyetujui penyimpanan foto jaminan untuk keperluan transaksi.</span>
            </label>
            @error('consent')
                <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <section class="flex flex-col gap-4 border-t border-border pt-5" aria-labelledby="{{ $fieldPrefix }}-payment-heading" x-on:focusin="activeStep = 4">
        <h3 id="{{ $fieldPrefix }}-payment-heading" class="font-semibold text-text">Pembayaran awal</h3>
        <div class="flex flex-col gap-2">
            <label for="{{ $fieldPrefix }}-discount" class="text-sm font-semibold text-text">Diskon (rupiah, opsional)</label>
            <input id="{{ $fieldPrefix }}-discount" type="number" min="0" step="1" inputmode="numeric" x-bind:max="maxDiscount" x-model.number="discount" class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base tabular-nums text-text">
            <p class="text-sm text-text-muted">
                Maksimum diskon:
                <span class="font-semibold tabular-nums" x-text="formatMoney(maxDiscount)"></span>
                <span x-show="!isAdmin"> (batas kasir {{ $cashierMaxDiscountPercent }}%)</span>
            </p>
            <p x-cloak x-show="Number(discount) > maxDiscount" role="alert" class="text-sm font-semibold text-danger">Diskon melebihi batas yang diizinkan.</p>
            <p x-cloak x-show="Number(discount) < 0 || !Number.isInteger(Number(discount))" role="alert" class="text-sm font-semibold text-danger">Diskon harus berupa rupiah bulat dan tidak boleh negatif.</p>
            @error('discount')
                <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex flex-col gap-2">
            <label for="{{ $fieldPrefix }}-deposit" class="text-sm font-semibold text-text">Deposit (rupiah, opsional)</label>
            <input id="{{ $fieldPrefix }}-deposit" type="number" min="0" step="1" inputmode="numeric" x-model.number="depositAmount" class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base tabular-nums text-text">
            <p class="text-sm text-text-muted">Dicatat terpisah dari pembayaran awal, tetapi termasuk total keseluruhan.</p>
            <p x-cloak x-show="Number(depositAmount) < 0 || !Number.isInteger(Number(depositAmount))" role="alert" class="text-sm font-semibold text-danger">Deposit harus berupa rupiah bulat dan tidak boleh negatif.</p>
            @error('deposit_amount')
                <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex flex-col gap-2">
            <label for="{{ $fieldPrefix }}-payment-amount" class="text-sm font-semibold text-text">Nominal pembayaran tagihan sewa (rupiah)</label>
            <input id="{{ $fieldPrefix }}-payment-amount" type="number" min="0" step="1" inputmode="numeric" x-model.number="paymentAmount" class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base tabular-nums text-text">
            <p class="text-sm text-text-muted">Deposit dicatat secara terpisah dengan metode yang sama.</p>
            <p x-cloak x-show="paymentAmount === ''" role="alert" class="text-sm font-semibold text-danger">Nominal pembayaran wajib diisi; masukkan 0 jika belum ada pembayaran.</p>
            @error('payment_amount')
                <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
            @enderror
            <p x-cloak x-show="paymentMethod !== 'cash' && Number(paymentAmount) > invoiceTotal" role="alert" class="text-sm font-semibold text-danger">Nominal transfer atau QRIS tidak boleh melebihi tagihan sewa.</p>
            <p x-cloak x-show="Number(paymentAmount) < 0 || !Number.isInteger(Number(paymentAmount))" role="alert" class="text-sm font-semibold text-danger">Nominal pembayaran harus berupa rupiah bulat dan tidak boleh negatif.</p>
        </div>
        <div class="flex flex-col gap-2">
            <label for="{{ $fieldPrefix }}-payment-method" class="text-sm font-semibold text-text">Metode pembayaran</label>
            <select id="{{ $fieldPrefix }}-payment-method" x-model="paymentMethod" class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
                @foreach ($paymentMethods as $method)
                    <option value="{{ $method->value }}">
                        {{ match ($method->value) {
                            'cash' => 'Tunai',
                            'transfer' => 'Transfer',
                            default => 'QRIS',
                        } }}
                    </option>
                @endforeach
            </select>
            @error('payment_method')
                <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
            @enderror
        </div>
        <div x-cloak x-show="changeAmount > 0" class="flex items-center justify-between rounded-control bg-success/10 p-3 text-sm text-success" role="status">
            <span>Kembalian tunai</span>
            <span class="font-bold tabular-nums" x-text="formatMoney(changeAmount)"></span>
        </div>
    </section>

    <section class="flex flex-col gap-3 border-t border-border pt-5" aria-label="Ringkasan biaya">
        <div class="flex justify-between gap-3 text-sm text-text-muted">
            <span>Subtotal</span>
            <span class="tabular-nums" x-text="formatMoney(subtotal)"></span>
        </div>
        <div class="flex justify-between gap-3 text-sm text-text-muted">
            <span>Diskon</span>
            <span class="tabular-nums" x-text="`− ${formatMoney(Math.min(Number(discount) || 0, maxDiscount))}`"></span>
        </div>
        <div class="flex justify-between gap-3 text-sm text-text-muted">
            <span>Tagihan sewa</span>
            <span class="tabular-nums" x-text="formatMoney(invoiceTotal)"></span>
        </div>
        <div class="flex justify-between gap-3 text-sm text-text-muted">
            <span>Deposit</span>
            <span class="tabular-nums" x-text="formatMoney(depositAmount)"></span>
        </div>
        <div class="flex items-center justify-between gap-3 border-t border-border pt-3">
            <span class="font-semibold text-text">Total keseluruhan</span>
            <span class="text-2xl font-bold tabular-nums text-text" x-text="formatMoney(grandTotal)"></span>
        </div>
        <p class="text-sm text-text-muted">Perhitungan akhir selalu dilakukan ulang di server saat transaksi disimpan.</p>
    </section>

    <x-button type="submit" size="large" class="w-full" x-bind:disabled="!canSubmit()">
        Bayar
    </x-button>
</div>
