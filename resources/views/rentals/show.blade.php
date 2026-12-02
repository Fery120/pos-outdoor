@extends('layouts.app')

@section('title', 'Transaksi '.$rental->code.' · '.config('app.name'))

@section('content')
    <div class="mx-auto flex max-w-4xl flex-col gap-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex flex-col gap-1">
                <p class="text-sm font-semibold text-primary">Transaksi sewa berhasil dibuat</p>
                <h1 class="text-2xl font-bold text-text">{{ $rental->code }}</h1>
                <p class="text-sm text-text-muted">Dibuat {{ $rental->created_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</p>
            </div>
            <x-badge :status="$rental->status->value" />
        </header>

        @if ($changeAmount > 0)
            <div role="status" class="flex items-center justify-between gap-3 rounded-card border border-success/30 bg-success/10 p-4">
                <div>
                    <p class="font-semibold text-success">Kembalian tunai</p>
                    <p class="text-sm text-text-muted">Pembayaran dicatat sebesar sisa tagihan.</p>
                </div>
                <x-money :amount="$changeAmount" class="text-xl font-bold text-success" />
            </div>
        @endif

        <div class="grid gap-6 md:grid-cols-2">
            <x-card>
                <div class="flex flex-col gap-3">
                    <h2 class="text-lg font-semibold text-text">Pelanggan</h2>
                    <p class="font-semibold text-text">{{ $rental->customer->name }}</p>
                    <p class="text-sm text-text-muted">{{ $rental->customer->phone }}</p>
                    <div class="grid grid-cols-2 gap-3 border-t border-border pt-3 text-sm">
                        <div>
                            <p class="text-text-muted">Mulai</p>
                            <p class="font-semibold text-text">{{ $rental->start_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</p>
                        </div>
                        <div>
                            <p class="text-text-muted">Kembali</p>
                            <p class="font-semibold text-text">{{ $rental->due_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</p>
                        </div>
                    </div>
                    <p class="text-sm text-text-muted">{{ $rental->duration_days }} hari · Jaminan: {{ match ($rental->collateral_type->value) {
                        'ktp' => 'KTP',
                        'sim' => 'SIM',
                        'student_card' => 'Kartu pelajar',
                        'passport' => 'Paspor',
                        default => 'Lainnya',
                    } }}</p>
                    @if ($rental->collateral_note)
                        <p class="text-sm text-text">{{ $rental->collateral_note }}</p>
                    @endif
                </div>
            </x-card>

            <x-card>
                <div class="flex flex-col gap-3">
                    <h2 class="text-lg font-semibold text-text">Ringkasan biaya</h2>
                    <div class="flex justify-between gap-3 text-sm text-text-muted">
                        <span>Subtotal</span>
                        <x-money :amount="$rental->subtotal" />
                    </div>
                    <div class="flex justify-between gap-3 text-sm text-text-muted">
                        <span>Diskon</span>
                        <x-money :amount="$rental->discount" />
                    </div>
                    <div class="flex justify-between gap-3 text-sm text-text-muted">
                        <span>Tagihan sewa</span>
                        <x-money :amount="$invoiceTotal" />
                    </div>
                    <div class="flex justify-between gap-3 text-sm text-text-muted">
                        <span>Deposit</span>
                        <x-money :amount="$rental->deposit_amount" />
                    </div>
                    <div class="flex justify-between gap-3 border-t border-border pt-3 font-semibold text-text">
                        <span>Total keseluruhan</span>
                        <x-money :amount="$rental->grand_total" />
                    </div>
                    <div class="flex justify-between gap-3 text-sm text-text-muted">
                        <span>Dibayar (tagihan dan deposit)</span>
                        <x-money :amount="$paidTotal" />
                    </div>
                </div>
            </x-card>
        </div>

        @if ($extensionCost > 0)
            <div role="status" class="rounded-card border border-info/30 bg-info/10 p-4 text-sm text-text">
                Biaya tambahan perpanjangan: <x-money :amount="$extensionCost" class="font-semibold" />
            </div>
        @endif

        @if ($depositRefund > 0)
            <div role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm text-text">
                Deposit dikembalikan: <x-money :amount="$depositRefund" class="font-semibold" />
            </div>
        @endif

        @if ($rental->waived_amount > 0)
            <x-card title="Penghapusan sisa tagihan">
                <p class="text-sm text-text-muted">Dihapuskan: <x-money :amount="$rental->waived_amount" class="font-semibold text-text" /></p>
                <p class="mt-2 text-sm text-text">{{ $rental->waiver_reason }}</p>
            </x-card>
        @endif

        @if ($rental->status->value === 'active')
            <x-card title="Perpanjang sewa" description="Biaya tambahan mengikuti harga sewa harian pada transaksi. Biaya akan masuk ke tagihan pengembalian.">
                <form action="{{ route('rentals.extend', $rental) }}" method="POST" class="flex flex-col gap-4 sm:flex-row sm:items-end">
                    @csrf
                    <x-input name="additional_days" label="Tambah durasi (hari)" type="number" inputmode="numeric" min="1" required />
                    <x-button type="submit" variant="secondary">Perpanjang sewa</x-button>
                </form>
                @error('additional_days')
                    <p role="alert" class="mt-2 text-sm font-semibold text-danger">{{ $message }}</p>
                @enderror
            </x-card>

            <x-card title="Proses pengembalian" description="Semua barang dalam transaksi dikembalikan sekaligus. Pastikan pelunasan dan pengembalian jaminan sudah dilakukan.">
                <div class="mb-5 grid gap-3 rounded-control bg-surface-muted p-4 sm:grid-cols-3">
                    <div>
                        <p class="text-sm text-text-muted">Durasi</p>
                        <p class="font-semibold text-text">{{ $rental->duration_days }} hari</p>
                    </div>
                    <div>
                        <p class="text-sm text-text-muted">Jatuh tempo</p>
                        <p class="font-semibold text-text">{{ $rental->due_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-text-muted">Keterlambatan</p>
                        <p class="font-semibold text-text">{{ intdiv($lateMinutes, 60) }} jam {{ $lateMinutes % 60 }} menit ({{ intdiv($lateMinutes, 1440) + ($lateMinutes % 1440 > 0 ? 1 : 0) }} hari tagihan)</p>
                    </div>
                    <div>
                        <p class="text-sm text-text-muted">Perkiraan denda otomatis</p>
                        <x-money :amount="$estimatedLateFee" class="font-semibold text-text" />
                    </div>
                    <div>
                        <p class="text-sm text-text-muted">Perkiraan sisa tagihan</p>
                        <x-money :amount="$projectedOutstandingBalance" class="font-semibold text-text" />
                    </div>
                    <div>
                        <p class="text-sm text-text-muted">Deposit yang dapat dikembalikan</p>
                        <x-money :amount="$rental->deposit_amount" class="font-semibold text-text" />
                    </div>
                </div>

                <form action="{{ route('rentals.return', $rental) }}" method="POST" class="flex flex-col gap-5">
                    @csrf
                    @foreach ($rental->rentalItems as $line)
                        <fieldset class="flex flex-col gap-4 rounded-control border border-border p-4">
                            <legend class="px-2 font-semibold text-text">{{ $line->item->name }} · {{ $line->qty }} unit</legend>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-input
                                    :name="'items['.$line->id.'][lost_qty]'"
                                    :label="'Jumlah hilang (maks. '.$line->qty.')'"
                                    type="number"
                                    inputmode="numeric"
                                    min="0"
                                    :max="$line->qty"
                                    value="0"
                                    required
                                />
                                <x-input
                                    :name="'items['.$line->id.'][damage_fee]'"
                                    label="Biaya kerusakan (Rp)"
                                    type="number"
                                    inputmode="numeric"
                                    min="0"
                                    value="0"
                                    required
                                />
                                @if (auth()->user()->role->value === 'admin')
                                    <x-input
                                        :name="'items['.$line->id.'][lost_fee]'"
                                        label="Biaya kehilangan (opsional; default biaya ganti × jumlah hilang)"
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                    />
                                @else
                                    <p class="self-center text-sm text-text-muted">Biaya kehilangan dihitung otomatis dari biaya ganti alat × jumlah hilang.</p>
                                @endif
                                <div class="flex flex-col gap-2 sm:col-span-2">
                                    <label for="return-note-{{ $line->id }}" class="text-sm font-semibold text-text">Catatan kondisi</label>
                                    <textarea id="return-note-{{ $line->id }}" name="items[{{ $line->id }}][note]" rows="2" class="w-full rounded-control border border-border bg-surface px-3 py-2 text-base text-text">{{ old('items.'.$line->id.'.note') }}</textarea>
                                </div>
                            </div>
                        </fieldset>
                    @endforeach

                    @if (auth()->user()->role->value === 'admin')
                        <fieldset class="grid gap-4 rounded-control border border-warning/40 p-4 sm:grid-cols-2">
                            <legend class="px-2 font-semibold text-text">Override admin (opsional)</legend>
                            <x-input name="late_fee_override" label="Denda pengganti (Rp)" type="number" inputmode="numeric" min="0" />
                            <x-input name="late_fee_override_reason" label="Alasan override denda" />
                            <div class="flex items-start gap-3 sm:col-span-2">
                                <input id="waive_balance" type="checkbox" name="waive_balance" value="1" class="mt-1 size-5 rounded border-border text-primary focus:ring-primary">
                                <label for="waive_balance" class="text-sm font-semibold text-text">Hapuskan sisa tagihan setelah pembayaran yang dimasukkan di bawah</label>
                            </div>
                            <div class="sm:col-span-2">
                                <x-textarea name="waiver_reason" label="Alasan penghapusan tagihan" rows="2" />
                            </div>
                        </fieldset>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-input
                            name="payment_amount"
                            label="Pelunasan (Rp)"
                            type="number"
                            inputmode="numeric"
                            min="0"
                            :value="old('payment_amount', $projectedOutstandingBalance)"
                            required
                        />
                        <x-select name="payment_method" label="Metode pelunasan" required>
                            <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Tunai</option>
                            <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer</option>
                            <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                        </x-select>
                    </div>
                    <label class="flex items-start gap-3 rounded-control border border-border p-4">
                        <input type="checkbox" name="collateral_returned" value="1" required class="mt-1 size-5 rounded border-border text-primary focus:ring-primary">
                        <span class="text-sm font-semibold text-text">Jaminan fisik sudah dikembalikan kepada pelanggan.</span>
                    </label>
                    @foreach ($errors->all() as $error)
                        <p role="alert" class="text-sm font-semibold text-danger">{{ $error }}</p>
                    @endforeach
                    <x-button type="submit" variant="primary">Selesaikan pengembalian</x-button>
                </form>
            </x-card>
        @endif

        <x-card>
            <div class="flex flex-col gap-4">
                <h2 class="text-lg font-semibold text-text">Alat yang disewa</h2>
                <ul class="flex flex-col divide-y divide-border">
                    @foreach ($rental->rentalItems as $line)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="font-semibold text-text">{{ $line->item->name }}</p>
                                <p class="text-sm text-text-muted">{{ $line->item->code }} · {{ $line->qty }} × {{ $line->days }} hari</p>
                            </div>
                            <x-money :amount="$line->line_total" class="font-semibold text-text" />
                        </li>
                    @endforeach
                </ul>
            </div>
        </x-card>

        <x-card>
            <div class="flex flex-col gap-5">
                <div>
                    <h2 class="text-lg font-semibold text-text">Foto transaksi</h2>
                    <p class="text-sm text-text-muted">Foto hanya dapat dibuka oleh pengguna yang masuk.</p>
                </div>

                <div x-data="rentalGallery" x-on:keydown.escape.window="close()" class="flex flex-col gap-5">
                    @if ($rental->photos->isNotEmpty())
                        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach ($rental->photos as $photo)
                                @php
                                    $photoLabel = match ($photo->type->value) {
                                        'collateral' => 'Foto jaminan',
                                        'out_condition' => 'Kondisi saat diserahkan',
                                        'return_condition' => 'Kondisi saat dikembalikan',
                                    };
                                    $photoUrl = route('rentals.photos.show', [$rental, $photo]);
                                @endphp
                                <li>
                                    <button
                                        type="button"
                                        x-on:click="open({ src: @js($photoUrl), alt: @js($photoLabel) })"
                                        class="group flex w-full flex-col overflow-hidden rounded-control border border-border text-left focus-visible:outline-offset-2"
                                    >
                                        <img src="{{ $photoUrl }}" alt="{{ $photoLabel }}" loading="lazy" class="aspect-square w-full object-cover transition-transform duration-150 group-hover:scale-105 motion-reduce:transition-none">
                                        <span class="px-3 py-2 text-sm font-semibold text-text">{{ $photoLabel }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="rounded-control border border-dashed border-border p-4 text-sm text-text-muted">Belum ada foto transaksi.</p>
                    @endif

                    <div
                        x-cloak
                        x-show="activePhoto"
                        x-on:click.self="close()"
                        class="fixed inset-0 z-[70] flex items-center justify-center bg-stone-950/90 p-4"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Pratinjau foto"
                    >
                        <div x-ref="lightbox" tabindex="-1" class="relative flex max-h-full max-w-5xl flex-col items-end gap-3">
                            <button type="button" x-on:click="close()" class="inline-flex size-11 items-center justify-center rounded-full bg-surface text-text" aria-label="Tutup foto">
                                <x-icon name="close" class="size-6" />
                            </button>
                            <img x-bind:src="activePhoto?.src" x-bind:alt="activePhoto?.alt" class="max-h-[80vh] max-w-full rounded-card object-contain">
                        </div>
                    </div>
                </div>

                <form action="{{ route('rentals.photos.store', $rental) }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4 border-t border-border pt-5">
                    @csrf
                    <input data-rental-photo-input type="file" name="photos[]" multiple class="sr-only">
                    <h3 class="font-semibold text-text">Tambah foto kondisi</h3>
                    <div class="flex flex-col gap-2">
                        <label for="condition-photo-type" class="text-sm font-semibold text-text">Tahap kondisi</label>
                        <select id="condition-photo-type" name="type" required class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
                            <option value="out_condition" @selected(old('type') === 'out_condition')>Saat alat diserahkan</option>
                            <option value="return_condition" @selected(old('type') === 'return_condition')>Saat alat dikembalikan</option>
                        </select>
                        @error('type')
                            <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-rental-photo-upload />
                    @foreach ($errors->getMessages() as $key => $messages)
                        @if (str_starts_with($key, 'photos'))
                            @foreach ($messages as $message)
                                <p role="alert" class="text-sm font-semibold text-danger">{{ $message }}</p>
                            @endforeach
                        @endif
                    @endforeach
                    <x-button type="submit" variant="secondary" class="self-start">Simpan foto kondisi</x-button>
                </form>
            </div>
        </x-card>

        <x-card>
            <div class="flex flex-col gap-4">
                <h2 class="text-lg font-semibold text-text">Pembayaran</h2>
                <ul class="flex flex-col divide-y divide-border">
                    @forelse ($rental->payments as $payment)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="font-semibold text-text">{{ $payment->type->value === 'deposit_in' ? 'Deposit diterima' : 'Pembayaran tagihan' }}</p>
                                <p class="text-sm text-text-muted">{{ match ($payment->method->value) {
                                    'cash' => 'Tunai',
                                    'transfer' => 'Transfer',
                                    default => 'QRIS',
                                } }} · {{ $payment->paid_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</p>
                            </div>
                            <x-money :amount="$payment->amount" class="font-semibold text-text" />
                        </li>
                    @empty
                        <li class="py-3 text-sm text-text-muted">Belum ada pembayaran.</li>
                    @endforelse
                </ul>
            </div>
        </x-card>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('rentals.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-control border border-primary bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-hover">Buat sewa baru</a>
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center justify-center rounded-control border border-border px-4 py-2 text-sm font-semibold text-text hover:bg-surface-muted">Kembali ke beranda</a>
        </div>
    </div>
@endsection
