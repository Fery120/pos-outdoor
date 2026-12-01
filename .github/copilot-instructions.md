# Panduan Proyek: POS Rental Alat Outdoor

## Stack
- Laravel (versi yang terpasang di composer.json), PHP 8.3+, MySQL, Blade + Tailwind CSS (Vite) + Alpine.js. Jangan memakai React/Vue/Livewire kecuali diminta.
- Auth: session auth bawaan Laravel, tanpa registrasi publik. Peran: admin dan cashier.
- Test: pakai framework test yang terpasang (Pest atau PHPUnit). Format kode: Laravel Pint (php vendor/bin/pint).

## Bahasa
- Nama class, method, variabel, tabel, kolom, dan route memakai bahasa Inggris.
- Teks UI, pesan validasi, flash message, dan komentar penjelas memakai Bahasa Indonesia.
- Format uang: Rp 1.250.000. Format tanggal: 19 Nov 2026 14:30 (zona Asia/Jakarta).

## Arsitektur dan konvensi
- Controller tipis. Logika bisnis (harga, denda, ketersediaan, nomor transaksi) ada di class Service/Action (app/Services atau app/Actions), bukan di controller atau Blade.
- Validasi lewat Form Request. Otorisasi lewat Policy/Gate di server; jangan hanya menyembunyikan tombol di UI.
- Uang selalu integer rupiah, tanpa float. Semua hitungan uang hanya di Service.
- Eloquent dengan eager loading (hindari N+1). Mass assignment memakai $fillable eksplisit.
- Operasi yang mengubah stok atau uang dibungkus DB::transaction, dengan lockForUpdate bila perlu.
- Ikuti docs/PRD.md dan docs/DATABASE.md. Jika ada konflik atau ambiguitas, tanyakan dulu; jangan mengarang aturan bisnis.

## Keamanan dan privasi
- Foto jaminan hanya disimpan di disk privat (bukan public), nama file acak, ditampilkan lewat route terotorisasi. Validasi tipe dan ukuran, lalu proses ulang gambar (resize dan re-encode) sebelum disimpan.
- Jangan mencatat data identitas atau foto ke log. Jangan commit .env atau kredensial.
- Setiap form memakai @csrf. Output Blade memakai {{ }} (ter-escape); hindari {!! !!} kecuali benar-benar aman.

## Testing dan kualitas
- Fitur yang menyentuh uang, stok, upload, dan otorisasi wajib punya feature test.
- Sebelum menyatakan selesai, jalankan php artisan test dan php vendor/bin/pint.
- Jangan menambah package baru tanpa menyebut alasannya. Jangan mengubah file di luar lingkup tugas.

## Cara menjawab
- Mulai dengan rencana singkat (file yang akan dibuat atau diubah). Akhiri dengan ringkasan perubahan dan langkah uji manual di browser.