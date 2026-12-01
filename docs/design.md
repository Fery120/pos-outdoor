# Panduan Desain UI: POS Rental Alat Outdoor

## Prinsip
- Bersih, lapang, fokus. Satu aksi utama per layar; navigasi maksimal dua level.
- Kasir dipakai cepat: tombol besar, sedikit langkah, angka uang paling menonjol.
- Mobile-first; tablet dan desktop menyesuaikan. Keterbacaan di atas dekorasi.
- Hindari glassmorphism, neumorphism, gradien mencolok, dan animasi berat.

## Warna (nama mengacu palet bawaan Tailwind)
- Primary: emerald-700 untuk tombol utama dan link aktif (hover emerald-800); emerald-50 dan emerald-100 untuk latar item aktif.
- Netral hangat: stone-50 latar halaman, white kartu, stone-200 border, stone-500 teks sekunder, stone-900 teks utama.
- Aksen: amber-500 untuk sorotan dan peringatan ringan.
- Semantik (ikon, garis, latar): sukses emerald-600, bahaya red-600, peringatan amber-500, info sky-600.
- Status transaksi (badge pill dengan titik warna): active = sky, returned = emerald, overdue = red, cancelled = stone.
- Kontras teks minimal 4,5:1: teks berwarna memakai shade 700 atau lebih gelap (amber: 800); teks putih hanya di atas emerald-700 atau lebih gelap.
- Mode gelap (opsional): latar stone-950, kartu stone-900, border stone-800, teks stone-100; tombol primary emerald-500 dengan teks stone-950.
- Definisikan warna sebagai token semantik (primary, surface, border, text, success, danger, warning, info) agar mode gelap cukup mengganti nilainya.

## Tipografi
- Font: Plus Jakarta Sans (alternatif Inter), di-host sendiri lewat npm (Fontsource) dengan fallback font sistem; tanpa CDN supaya tetap jalan saat internet lambat.
- Skala: judul halaman 24/28 px semibold; judul kartu 18 px semibold; isi 16 px; label dan teks bantu 14 px; angka total 28–32 px bold.
- Angka uang dan jumlah memakai tabular-nums supaya sejajar. Format Rp 1.250.000.

## Bentuk dan ruang
- Radius: kartu 16 px (rounded-2xl); tombol dan input 12 px (rounded-xl); badge rounded-full.
- Border 1 px stone-200; bayangan shadow-sm untuk kartu, shadow-xl untuk modal dan bottom sheet.
- Spacing kelipatan 4 px; padding kartu 16 px di HP dan 24 px di desktop; jarak antar kartu 16 px.
- Lebar konten maksimal 1280 px di desktop.

## Komponen
- Tombol: primary (isi emerald-700), secondary (outline), ghost, danger. Tinggi 44 px (aksi utama kasir 52 px). Ada state loading (spinner) dan disabled.
- Input: label di atas, tinggi 44 px, font 16 px (agar iOS tidak zoom saat fokus), pesan error di bawah, ikon pencarian di dalam field.
- Kartu statistik: ikon dalam lingkaran tint, angka besar, label kecil.
- Badge status: pill dengan titik warna, latar tint shade 50, teks shade 700.
- Tabel: header sticky, baris hover, aksi di kanan; di HP berubah jadi daftar kartu.
- Modal di desktop, bottom sheet di HP. Konfirmasi untuk aksi merusak (batalkan, hapus).
- Toast untuk sukses/gagal (4 detik, bisa ditutup). Empty state: ikon, satu kalimat, tombol aksi. Skeleton untuk daftar yang sedang memuat.
- Ikon: Heroicons atau Lucide (SVG). Tanpa emoji.

## Navigasi dan layout
- Desktop/tablet: sidebar kiri ramping (ikon + label, bisa diciutkan); top bar berisi pencarian cepat dan menu pengguna.
- HP: bottom navigation 5 item (Beranda, Sewa Baru, Kembali, Transaksi, Lainnya) dengan Sewa Baru paling menonjol.
- Menu menyesuaikan peran: cashier tidak melihat Laporan, Pengguna, dan Pengaturan.

## Layar kunci
- Sewa Baru: layar lebar dua panel. Kiri katalog alat (pencarian besar, chip kategori, kartu alat berisi foto, nama, harga per hari, badge Tersedia N). Kanan panel keranjang yang menempel (pelanggan, item dengan stepper +/-, durasi, ringkasan biaya, tombol Bayar besar). HP: katalog satu kolom, bar keranjang melayang di bawah (jumlah item dan total) yang membuka bottom sheet; langkah Pelanggan, Alat, Jaminan, Bayar berurutan dengan indikator langkah.
- Foto jaminan: tombol kamera besar, grid thumbnail, hapus per foto, progres upload. Thumbnail identitas diburamkan sampai diketuk Tampilkan.
- Pengembalian: ringkasan transaksi di atas; banner merah jika terlambat (mis. Terlambat 3 jam, denda Rp 150.000); daftar alat dengan isian hilang dan biaya kerusakan; ringkasan tagihan menempel di bawah.
- Dashboard: baris kartu statistik; daftar Jatuh tempo hari ini dan Terlambat dengan tombol cepat Proses kembali.
- Detail transaksi: header (kode, status, pelanggan), linimasa kejadian (dibuat, dibayar, diperpanjang, dikembalikan), galeri foto, riwayat pembayaran.
- Nota: monokrom, kontras tinggi, angka dengan font monospace, tanpa dekorasi.

## Interaksi dan aksesibilitas
- Transisi 150–200 ms (hanya opacity/transform); hormati prefers-reduced-motion.
- Pintasan di kasir: tombol / fokus ke pencarian, Enter menambah alat teratas, Esc menutup modal.
- Fokus keyboard terlihat jelas (ring emerald); semua kontrol bisa dipakai dengan keyboard.
- Input angka memakai inputmode numeric agar keypad angka muncul di HP.
- Modal dan bottom sheet: fokus terkunci di dalamnya, bisa ditutup dengan Esc, fokus kembali ke pemicunya.

## Dilarang
- Warna di luar palet, font di bawah 14 px, tombol di bawah 44 px, emoji sebagai ikon, teks abu-abu muda di atas putih, dan animasi yang menunda kerja kasir.