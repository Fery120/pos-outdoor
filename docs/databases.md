# Desain Database: POS Rental Alat Outdoor

Konvensi: nama tabel dan kolom bahasa Inggris, snake_case. Uang = unsignedBigInteger (rupiah utuh, tanpa desimal). Waktu = timestamp (zona Asia/Jakarta). Semua foreign key memakai constrained() dan index.

## Tabel
- users: id, name, email (unique), password, role (admin|cashier), is_active (bool, default true), remember_token, timestamps
- customers: id, name, phone (index), address (nullable), national_id (nullable, cast encrypted), notes (nullable), timestamps, softDeletes
- categories: id, name, slug (unique), timestamps
- items: id, category_id, code (unique), name, description (nullable), daily_price, stock_total, replacement_cost, photo_path (nullable), is_active (bool), timestamps, softDeletes
- rentals: id, code (unique), customer_id, user_id (kasir pembuat), status (active|returned|cancelled), start_at, due_at, returned_at (nullable), duration_days, subtotal, discount, late_fee, damage_fee, grand_total, waived_amount, waiver_reason (nullable), deposit_amount, collateral_type (ktp|sim|student_card|passport|other), collateral_note (nullable), consent_at (nullable), collateral_returned_at (nullable), notes (nullable), cancelled_at (nullable), cancel_reason (nullable), timestamps. Index: (status, due_at), (customer_id), dan (start_at, status)
- rental_items: id, rental_id, item_id, qty, daily_price (snapshot harga saat transaksi), days, line_total, lost_qty (default 0), damage_fee (default 0), return_note (nullable), timestamps
- rental_photos: id, rental_id, type (collateral|out_condition|return_condition), path, uploaded_by (user_id), timestamps
- payments: id, rental_id, user_id, type (payment|deposit_in|deposit_refund), method (cash|transfer|qris), amount, paid_at, reference (nullable), notes (nullable), timestamps
- settings: id, key (unique), value (text)
- activity_logs: id, user_id (nullable), action, subject_type, subject_id, properties (json, nullable), created_at

## Aturan hitung dan integritas
- line_total = daily_price x qty x days. subtotal = jumlah semua line_total. grand_total = subtotal - discount + late_fee + damage_fee + deposit_amount.
- Saldo transaksi = grand_total - jumlah payments bertipe payment - jumlah payments bertipe deposit_in yang sudah diterima. Deposit BUKAN pendapatan dan tetap dipisahkan di laporan.
- Deposit dicatat lewat payments bertipe deposit_in dan deposit_refund. Deposit refund tidak dihitung sebagai pendapatan atau pembayaran tagihan.
- Penghapusan sisa tagihan admin dicatat pada waived_amount dan waiver_reason; nilai penghapusan mengurangi saldo tanpa dianggap pembayaran.
- Ketersediaan alat saat ini = stock_total - jumlah qty pada rental_items milik rental berstatus active.
- Lama sewa: hari penuh, minimal 1. due_at = start_at + duration_days x 24 jam.
- Keterlambatan: late_minutes = max(0, returned_at - due_at) dalam menit. Jika late_minutes <= late_grace_minutes maka denda 0. Jika lebih, late_days = pembulatan ke atas dari (late_minutes / 1440), dan late_fee = jumlah (daily_price x qty) semua item x late_days x late_fee_multiplier, dibulatkan ke rupiah terdekat.
- Barang hilang: saat pengembalian, items.stock_total dikurangi lost_qty. Saran biaya = replacement_cost x lost_qty (admin boleh mengubah).
- Nomor transaksi: RNT-YYMMDD-0001 (urutan per hari), dibuat di dalam DB transaction dengan unique index; ulangi bila bentrok.
- Membuat sewa: DB::transaction, lockForUpdate pada baris items yang terlibat, hitung ulang ketersediaan di server sebelum menyimpan, snapshot harga ke rental_items.
- Foto jaminan: disk privat, path relatif, nama file acak; tampil hanya lewat route terotorisasi.
- Transaksi tidak pernah dihapus permanen; pembatalan memakai status cancelled + alasan + activity_log.
- Settings default: late_grace_minutes=120, late_fee_multiplier=1, cashier_max_discount_percent=10, retention_days=90.