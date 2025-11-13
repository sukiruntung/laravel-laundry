Berdasarkan analisis kode, berikut informasi untuk
  backend:

  Endpoint dan Logika yang Perlu Dipastikan di Backend:

  Endpoint Daily Report:

  GET /outlets/{outletId}/dashboard/daily-report

  Data Model yang Diharapkan:

  {
    "success": true,
    "message": "Success",
    "data": {
      "date": "2024-01-15",
      "total_transaksi_masuk": 5,
      "total_transaksi_selesai": 7,
      "total_transaksi_batal": 1,
      "total_pendapatan": 500000,
      "total_omset": 750000,
      "total_pengeluaran": 150000
    }
  }

  Logika Perhitungan yang Diperlukan di Backend:

  1. total_pendapatan (Pemasukan Hari Ini):
    - Hitung dari pembayaran yang terjadi hari ini (bukan
   dari tanggal order)
    - Filter berdasarkan tanggal_pembayaran = hari_ini
    - Status pembayaran = 'LUNAS' atau 'DIBAYAR'
  2. total_transaksi_selesai (Selesai Hari Ini):
    - Hitung dari transaksi yang diselesaikan hari ini
  (bukan yang dibuat hari ini)
    - Filter berdasarkan tanggal_update_status = hari_ini
   DAN status = 'SELESAI'
  3. total_transaksi_masuk (Masuk Hari Ini):
    - Transaksi yang dibuat/masuk hari ini
    - Filter berdasarkan created_at = hari_ini
  4. total_transaksi_batal (Batal Hari Ini):
    - Transaksi yang dibatalkan hari ini
    - Filter berdasarkan tanggal_update_status = hari_ini
   DAN status = 'DIBATALKAN'

  Query SQL Contoh:

  -- Pendapatan hari ini (dari pembayaran)
  SELECT COALESCE(SUM(amount), 0) as total_pendapatan
  FROM payments
  WHERE outlet_id = ?
  AND DATE(created_at) = CURRENT_DATE
  AND status = 'PAID';

  -- Transaksi selesai hari ini
  SELECT COUNT(*) as total_transaksi_selesai
  FROM orders
  WHERE outlet_id = ?
  AND DATE(updated_at) = CURRENT_DATE
  AND status = 'SELESAI';

  -- Transaksi masuk hari ini
  SELECT COUNT(*) as total_transaksi_masuk
  FROM orders
  WHERE outlet_id = ?
  AND DATE(created_at) = CURRENT_DATE;

  -- Transaksi batal hari ini  
  SELECT COUNT(*) as total_transaksi_batal
  FROM orders
  WHERE outlet_id = ?
  AND DATE(updated_at) = CURRENT_DATE
  AND status = 'DIBATALKAN';

  Pastikan backend menggunakan logika ini agar data di 
  Revenue Widget akurat sesuai dengan aktivitas yang 
  terjadi pada hari yang sama, bukan berdasarkan tanggal 
  pembuatan order.
