@extends('layouts.app')

@section('title', 'Panduan desain · '.config('app.name'))

@section('content')
    @php
        $columns = [
            ['key' => 'code', 'label' => 'Kode transaksi'],
            ['key' => 'customer', 'label' => 'Pelanggan'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'total', 'label' => 'Total', 'money' => true],
        ];
        $rows = [
            ['id' => 1, 'code' => 'RNT-261201-0001', 'customer' => 'Andi Pratama', 'status' => 'Aktif', 'total' => 275000],
            ['id' => 2, 'code' => 'RNT-261201-0002', 'customer' => 'Citra Maharani', 'status' => 'Dikembalikan', 'total' => 125000],
            ['id' => 3, 'code' => 'RNT-261201-0003', 'customer' => 'Dewi Lestari', 'status' => 'Terlambat', 'total' => 350000],
        ];
        $icons = ['home', 'plus', 'return', 'receipt', 'box', 'chart', 'users', 'settings', 'sparkles', 'search', 'bell', 'check', 'close', 'clock', 'alert', 'mountain'];
    @endphp

    <div class="flex flex-col gap-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex flex-col gap-2">
                <p class="text-sm font-semibold text-primary">Design system</p>
                <h1 class="text-2xl font-bold text-text">Panduan desain</h1>
                <p class="max-w-2xl text-sm text-text-muted">Token dan komponen antarmuka untuk POS Rental Alat Outdoor.</p>
            </div>
            <button
                type="button"
                x-data="{ dark: document.documentElement.classList.contains('dark') }"
                x-on:click="dark = !dark; document.documentElement.classList.toggle('dark', dark)"
                x-bind:aria-pressed="dark"
                class="inline-flex min-h-11 items-center gap-2 rounded-control border border-border bg-surface px-4 py-2 text-sm font-semibold text-text hover:bg-surface-muted"
            >
                <x-icon name="sparkles" class="size-5" />
                Mode gelap
            </button>
        </header>

        <x-card title="Token semantik" description="Nilai warna dapat diganti melalui token theme saat menerapkan mode gelap.">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ([
                    'primary' => 'Utama',
                    'surface' => 'Permukaan',
                    'surface-muted' => 'Permukaan sekunder',
                    'border' => 'Border',
                    'text' => 'Teks utama',
                    'text-muted' => 'Teks sekunder',
                    'success' => 'Sukses',
                    'danger' => 'Bahaya',
                    'warning' => 'Peringatan',
                    'info' => 'Informasi',
                ] as $token => $label)
                    <div class="flex min-h-16 items-center gap-3 rounded-control border border-border bg-surface p-3">
                        <span class="size-8 shrink-0 rounded-control border border-border" style="background-color: var(--theme-{{ $token }})"></span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-text">{{ $label }}</span>
                            <code class="text-sm text-text-muted">bg-{{ $token }}</code>
                        </span>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 grid grid-cols-1 gap-3 text-sm text-text-muted sm:grid-cols-3">
                <p>Font: Plus Jakarta Sans</p>
                <p>Radius kartu: 16 px · kontrol: 12 px</p>
                <p>Bayangan: card · overlay</p>
            </div>
        </x-card>

        <x-card title="Tombol" description="Empat varian tombol, ukuran aksi utama, loading, dan disabled.">
            <div class="flex flex-wrap items-center gap-3">
                <x-button variant="primary">Primary</x-button>
                <x-button variant="secondary">Secondary</x-button>
                <x-button variant="ghost">Ghost</x-button>
                <x-button variant="danger">Danger</x-button>
                <x-button size="large">Aksi utama</x-button>
                <x-button loading>Memuat</x-button>
                <x-button disabled>Nonaktif</x-button>
                <x-button variant="primary" size="icon" aria-label="Tambah item">
                    <x-icon name="plus" />
                </x-button>
            </div>
        </x-card>

        <x-card title="Input dan formulir" description="Label, bantuan, validasi, serta ukuran kontrol ramah sentuh.">
            <form class="grid grid-cols-1 gap-5 md:grid-cols-2" x-on:submit.prevent="$dispatch('toast', { type: 'success', message: 'Contoh formulir berhasil dikirim.' })">
                <x-input name="nama" label="Nama pelanggan" placeholder="Contoh: Andi Pratama" required hint="Nama sesuai identitas." />
                <x-input name="telepon" label="Nomor telepon" type="tel" inputmode="numeric" placeholder="08xxxxxxxxxx" />
                <x-input name="kode" label="Kode transaksi" value="RNT-261201-0001" error="Kode transaksi tidak tersedia." />
                <x-select name="metode" label="Metode pembayaran">
                    <option value="">Pilih metode</option>
                    <option value="cash">Tunai</option>
                    <option value="transfer">Transfer</option>
                    <option value="qris">QRIS</option>
                </x-select>
                <div class="md:col-span-2">
                    <x-textarea name="catatan" label="Catatan" placeholder="Tambahkan catatan transaksi..." hint="Informasi ini hanya untuk kebutuhan operasional." />
                </div>
                <div class="md:col-span-2">
                    <x-button type="submit">Kirim contoh</x-button>
                </div>
            </form>
        </x-card>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Kartu statistik">
            <x-stat-card label="Sewa aktif" value="12" icon="receipt" description="3 perlu diperiksa" />
            <x-stat-card label="Pendapatan hari ini" value="Rp 1.250.000" icon="chart" />
            <x-stat-card label="Pelanggan baru" value="8" icon="users" />
            <x-stat-card label="Alat tersedia" value="42" icon="box" />
        </section>

        <x-card title="Badge transaksi" description="Warna status tetap dibedakan oleh teks, bukan warna saja.">
            <div class="flex flex-wrap gap-3">
                <x-badge status="active" />
                <x-badge status="returned" />
                <x-badge status="overdue" />
                <x-badge status="cancelled" />
                <x-badge status="success" label="Pembayaran lunas" />
                <x-badge status="warning" label="Perlu diperiksa" />
                <x-badge status="danger" label="Gagal" />
                <x-badge status="info" label="Informasi" />
            </div>
        </x-card>

        <x-card title="Tabel dan daftar responsif" description="Tabel desktop beralih menjadi kartu berlabel di layar kecil.">
            <x-data-list :columns="$columns" :rows="$rows" />
        </x-card>

        <section class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <x-card title="Keadaan kosong" description="Arah tindakan jelas ketika belum ada data.">
                <x-empty-state title="Belum ada transaksi" description="Transaksi baru akan tampil pada daftar ini." icon="receipt">
                    <x-slot:action>
                        <x-button variant="secondary">Buat transaksi</x-button>
                    </x-slot:action>
                </x-empty-state>
            </x-card>
            <x-card title="Skeleton" description="Placeholder saat data sedang dimuat.">
                <div class="flex flex-col gap-4" role="group" aria-label="Contoh pemuatan data">
                    <x-skeleton lines="3" />
                    <x-skeleton lines="2" />
                </div>
            </x-card>
        </section>

        <x-card title="Dialog dan bottom sheet" description="Buka menggunakan tombol, tutup dengan Escape, klik latar, atau tombol tutup.">
            <div class="flex flex-wrap gap-3">
                <x-modal name="confirmation" title="Konfirmasi transaksi" description="Pastikan data transaksi sudah benar.">
                    <x-slot:trigger>
                        <x-button>Buka dialog</x-button>
                    </x-slot:trigger>
                    <div class="flex flex-col gap-4">
                        <p class="text-sm text-text-muted">Contoh konten dialog dengan fokus keyboard yang terjaga.</p>
                        <div class="flex flex-wrap justify-end gap-3">
                            <x-button variant="secondary" x-on:click="close()">Kembali</x-button>
                            <x-button x-on:click="close(); $dispatch('toast', { type: 'success', message: 'Konfirmasi disimpan.' })">Konfirmasi</x-button>
                        </div>
                    </div>
                </x-modal>
                <x-bottom-sheet name="cart" title="Ringkasan keranjang" description="Contoh panel bawah untuk layar kecil.">
                    <x-slot:trigger>
                        <x-button variant="secondary">Buka bottom sheet</x-button>
                    </x-slot:trigger>
                    <div class="flex flex-col gap-4">
                        <p class="text-sm text-text-muted">Panel ini tampil dari bawah pada perangkat mobile.</p>
                        <x-button x-on:click="close()">Lanjutkan</x-button>
                    </div>
                </x-bottom-sheet>
            </div>
        </x-card>

        <x-card title="Notifikasi" description="Toast berasal dari flash message atau event Alpine toast.">
            <div class="flex flex-wrap gap-3">
                <x-button x-on:click="$dispatch('toast', { type: 'success', message: 'Data berhasil disimpan.' })">Toast sukses</x-button>
                <x-button variant="danger" x-on:click="$dispatch('toast', { type: 'error', message: 'Terjadi kesalahan. Silakan coba lagi.' })">Toast gagal</x-button>
            </div>
        </x-card>

        <x-card title="Ikon SVG" description="Ikon ringan tanpa paket gambar eksternal.">
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8">
                @foreach ($icons as $icon)
                    <div class="flex min-h-20 flex-col items-center justify-center gap-2 rounded-control border border-border bg-surface p-2 text-text-muted">
                        <x-icon :name="$icon" class="size-6 text-primary" />
                        <span class="text-sm">{{ $icon }}</span>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card title="Data kosong" description="Varian x-data-list tanpa baris.">
            <x-data-list :columns="$columns" :rows="[]" />
        </x-card>
    </div>
@endsection
