# PRD: POS Rental Alat Outdoor

## 1. Ringkasan
Aplikasi web kasir untuk usaha penyewaan alat outdoor (tenda, carrier, sleeping bag, kompor, dll). Kasir mencatat penyewaan seperti transaksi kasir, menyimpan foto jaminan (mis. KTP), memproses pengembalian beserta denda, dan mencetak nota. Owner memantau stok, pendapatan, dan sewa yang terlambat.

## 2. Tujuan dan non-tujuan
Tujuan: (a) transaksi sewa selesai kurang dari 2 menit, (b) stok dan ketersediaan selalu akurat, (c) jaminan terdokumentasi dan aman, (d) laporan harian otomatis.
Non-tujuan MVP: booking online oleh pelanggan, payment gateway, multi-cabang, scanner barcode/QR, notifikasi WhatsApp otomatis, aplikasi mobile native.

## 3. Pengguna dan peran
- Admin/Owner: semua fitur; kelola pengguna dan pengaturan; ubah harga/stok; membatalkan transaksi sesuai batas waktu; menetapkan biaya kehilangan/kerusakan; laporan lengkap; boleh override denda.
- Kasir: buat sewa, proses pengembalian, kelola pelanggan, lihat alat dan ketersediaan; dapat membatalkan transaksi sesuai batas waktu dan menetapkan biaya kehilangan/kerusakan. Tidak boleh ubah harga/stok master, hapus data, atau override denda.

## 4. Asumsi default (ubah sesuai usahamu)
- Harga sewa per alat per hari (blok 24 jam sejak jam mulai sewa), minimal 1 hari.
- Toleransi keterlambatan 15 menit. Setelah toleransi, denda sebesar tarif sewa 1 hari.
- Biaya kehilangan atau kerusakan ditetapkan kasir atau admin.
- Jaminan wajib: minimal 1 foto identitas (KTP/SIM/kartu pelajar/paspor) per transaksi. Dokumen identitas fisik juga ditahan selama masa sewa.
- Deposit uang menjadi bagian dari total harga sewa dan tidak dikembalikan jika transaksi dibatalkan.
- Kasir boleh memberi diskon maksimal 10% (bisa diatur); admin tanpa batas.
- Sewa bersifat langsung (mulai saat transaksi dibuat); reservasi tanggal mendatang belum ada.
- Stok dihitung per unit. Unit yang sedang disewa, rusak, atau diservis tidak tersedia untuk disewa.
- Pengembalian dilakukan sekaligus untuk seluruh transaksi; pengembalian sebagian tidak didukung.
- Pembayaran: tunai, transfer, QRIS (dicatat manual). Boleh DP lalu pelunasan.
- Rupiah, zona waktu Asia/Jakarta, antarmuka Bahasa Indonesia.

## 5. Alur utama
### 5.1 Sewa baru (kasir)
1. Input data pelanggan, Pilih pelanggan (cari nama/HP) atau tambah cepat.
2. Tambah alat (cari nama/kode) dan atur qty; tidak boleh melebihi ketersediaan.
3. Atur durasi (hari); tanggal kembali terhitung otomatis.
4. Isi diskon (opsional) dan deposit (opsional); deposit menjadi bagian dari total harga sewa.
5. Jaminan: pilih jenis, ambil foto lewat kamera/galeri (bisa lebih dari satu), tahan dokumen identitas fisik selama masa sewa, tambah catatan, centang persetujuan pelanggan.
6. Terima pembayaran (DP/lunas), tampilkan kembalian.
7. Simpan, lalu nota siap cetak.
### 5.2 Pengembalian
1. Cari transaksi (kode/nama/HP).
2. Sistem menghitung keterlambatan dan denda otomatis.
3. Kasir cek seluruh alat: jumlah hilang, biaya kerusakan yang ditetapkan kasir atau admin, catatan.
4. Sistem menghitung sisa tagihan.
5. Terima pelunasan, kembalikan dokumen identitas fisik, tandai jaminan dikembalikan.
6. Status menjadi returned, unit yang kembali dalam kondisi layak tersedia lagi, unit rusak tetap tidak tersedia, dan unit hilang dikeluarkan dari stok; nota pengembalian dicetak.
### 5.3 Perpanjangan
Tambah N hari pada transaksi aktif setelah memeriksa ketersediaan unit; biaya tambahan diselesaikan saat pengembalian.
### 5.4 Pembatalan
Admin atau kasir dapat membatalkan transaksi paling lambat H-1 sebelum sewa dimulai. Wajib alasan; deposit tidak dikembalikan; stok dilepas; tercatat di log aktivitas.

## 6. Kebutuhan fungsional (M = Must, S = Should)
- FR-01 (M) Login/logout dengan peran admin dan kasir; tanpa registrasi publik.
- FR-02 (M) CRUD kategori dan alat: kode, nama, harga/hari, stok total, biaya ganti rugi, foto alat (opsional), aktif/nonaktif.
- FR-03 (M) Ketersediaan alat real-time dihitung per unit; unit yang sedang disewa, rusak, atau diservis tidak tersedia.
- FR-04 (M) CRUD pelanggan: nama, HP, alamat, catatan; pencarian cepat; NIK opsional dan terenkripsi.
- FR-05 (M) Transaksi sewa baru sesuai 5.1 dalam satu DB transaction; nomor transaksi unik (RNT-YYMMDD-0001).
- FR-06 (M) Foto jaminan: buka kamera (HP) atau pilih file, preview, validasi, kompres, simpan privat, hanya user berwenang yang bisa melihat; ada persetujuan pelanggan.
- FR-07 (M) Pengembalian seluruh barang dalam transaksi sesuai 5.2 dengan denda otomatis; pengembalian sebagian tidak didukung. Keterlambatan lebih dari 15 menit dikenai denda sebesar tarif sewa 1 hari. Biaya kehilangan/kerusakan ditetapkan kasir atau admin.
- FR-08 (M) Pembayaran: DP, pelunasan, dan deposit sebagai bagian dari total harga sewa; riwayat pembayaran per transaksi.
- FR-09 (M) Nota ramah cetak (58 mm, 80 mm, A5/A4): data toko, item, total, syarat dan ketentuan.
- FR-10 (M) Dashboard: sewa aktif, jatuh tempo hari ini, terlambat, pendapatan hari ini.
- FR-11 (S) Daftar transaksi dengan filter status/tanggal/pelanggan dan export CSV.
- FR-12 (S) Laporan: pendapatan harian/bulanan per metode bayar, alat terlaris, dan kas harian.
- FR-13 (S) Perpanjangan sewa setelah pemeriksaan ketersediaan unit; biaya tambahan diselesaikan saat pengembalian.
- FR-14 (S) Log aktivitas (siapa mengubah apa, termasuk siapa melihat foto jaminan).
- FR-15 (S) Pengaturan: data toko, toleransi telat, batas diskon kasir, syarat nota, masa simpan foto.
- FR-16 (S) Pembatalan transaksi oleh admin atau kasir paling lambat H-1 sebelum sewa dimulai; alasan wajib dan deposit tidak dikembalikan.
- FR-17 (S) Hapus otomatis foto jaminan beberapa hari setelah transaksi selesai dan jaminan dikembalikan.

## 7. Kebutuhan non-fungsional
- Keamanan: password di-hash, CSRF, validasi server-side, otorisasi per peran, rate limit login, upload aman.
- Privasi: foto/NIK identitas adalah data pribadi (UU PDP No. 27/2022). Kumpulkan seperlunya, simpan privat, batasi akses, tetapkan masa simpan, dan beri tahu pelanggan tujuannya.
- Kinerja: layar kasir responsif di HP/tablet; pencarian alat di bawah 1 detik untuk sampai 1.000 alat.
- Keandalan: stok tidak boleh minus (kunci baris saat transaksi); uang disimpan sebagai integer rupiah; backup database harian.
- Kegunaan: tombol besar, label Bahasa Indonesia, format Rp 1.250.000.
- Deploy: konfigurasi lewat .env; ada panduan deploy dan backup.

## 8. Kriteria penerimaan MVP
- Dua kasir yang membuat sewa bersamaan untuk alat yang sama tidak bisa melebihi stok.
- Stok tersedia berkurang saat unit disewa, rusak, atau diservis, dan tidak pernah minus.
- Sewa dengan durasi beberapa hari untuk beberapa jenis alat menghasilkan total yang benar (ada test).
- Pengembalian tepat waktu atau terlambat tidak lebih dari 15 menit tidak dikenai denda; keterlambatan lebih dari 15 menit dikenai denda tarif 1 hari.
- Foto jaminan tidak bisa dibuka tanpa login (URL langsung ditolak); kasir tidak bisa mengubah harga master.
- Semua alur utama lolos test otomatis dan bisa dijalankan di HP.

## 9. Pertanyaan terbuka
- Ada paket sewa (bundle) atau harga akhir pekan/musim ramai?
- Printer yang dipakai: thermal 58/80 mm atau A4?
- Berapa jumlah alat dan kasir? Satu cabang atau lebih?
- Jika terlambat lebih dari 24 jam, apakah denda tetap satu hari atau bertambah satu hari untuk setiap kelipatan 24 jam?
- Bagaimana perlakuan DP/pelunasan selain deposit uang jika transaksi dibatalkan?
- Apakah batas H-1 berarti sebelum hari kalender sebelumnya atau minimal 24 jam sebelum waktu mulai sewa?
- Bagaimana deposit sebagai bagian harga sewa dicatat pada laporan pendapatan dan kas harian, serta apakah kas harian perlu saldo awal/akhir dan pencatatan pengeluaran?