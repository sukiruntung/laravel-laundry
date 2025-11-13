# API Report Harian - Dokumentasi

## Ringkasan

Endpoint API untuk mendapatkan report harian outlet yang mencakup 6 metrik utama: transaksi masuk, selesai, batal, pendapatan, omset, dan pengeluaran.

## Endpoint

### GET /outlets/{outlet}/dashboard/daily-report

Mendapatkan laporan harian untuk outlet tertentu.

**URL:** `/api/v1/outlets/{outlet}/dashboard/daily-report`

**Method:** `GET`

**Headers:**
- `Authorization: Bearer {token}`
- `Accept: application/json`

**Query Parameters:**
- `date` (optional): Tanggal untuk report dalam format YYYY-MM-DD. Jika tidak disediakan, akan menggunakan tanggal hari ini.

## Response

### Success Response (200)

```json
{
    "success": true,
    "message": "Report harian berhasil diambil",
    "data": {
        "date": "2025-09-26",
        "total_transaksi_masuk": 15,
        "total_transaksi_selesai": 8,
        "total_transaksi_batal": 2,
        "total_pendapatan": 850000.00,
        "total_omset": 1200000.00,
        "total_pengeluaran": 150000.00
    }
}
```

### Error Response (500)

```json
{
    "success": false,
    "message": "Gagal mengambil report harian",
    "data": null,
    "errors": null,
    "meta": null
}
```

## Definisi Metrik

### 1. Total Transaksi Masuk
**Field:** `total_transaksi_masuk`
- **Definisi:** Jumlah transaksi (order) yang dibuat pada hari tersebut
- **Kriteria:** `created_at` pada tanggal target DAN status != BATAL
- **Tipe:** Integer

### 2. Total Transaksi Selesai
**Field:** `total_transaksi_selesai`
- **Definisi:** Jumlah transaksi yang selesai dan diambil pelanggan pada hari tersebut
- **Kriteria:** Status = SELESAI DAN `collected_at` pada tanggal target
- **Tipe:** Integer

### 3. Total Transaksi Batal
**Field:** `total_transaksi_batal`
- **Definisi:** Jumlah transaksi yang dibatalkan pada hari tersebut
- **Kriteria:** Status = BATAL DAN `canceled_at` pada tanggal target
- **Tipe:** Integer

### 4. Total Pendapatan
**Field:** `total_pendapatan`
- **Definisi:** Jumlah uang yang benar-benar diterima dari transaksi selesai pada hari tersebut
- **Kriteria:**
  - Join dari Payment ke Order
  - Order status = SELESAI
  - Payment status = SUCCESS
  - Payment `paid_at` pada tanggal target
- **Tipe:** Float (2 desimal)

### 5. Total Omset
**Field:** `total_omset`
- **Definisi:** Total nilai transaksi yang dibuat pada hari tersebut (belum tentu dibayar)
- **Kriteria:** `created_at` pada tanggal target DAN status != BATAL
- **Rumus:** SUM(order.total)
- **Tipe:** Float (2 desimal)

### 6. Total Pengeluaran
**Field:** `total_pengeluaran`
- **Definisi:** Total pengeluaran yang dicatat pada hari tersebut
- **Kriteria:** `date` pada tanggal target
- **Rumus:** SUM(expense.amount)
- **Tipe:** Float (2 desimal)

## Contoh Penggunaan

### Request Report Hari Ini

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/dashboard/daily-report" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### Request Report Tanggal Tertentu

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/dashboard/daily-report?date=2025-09-25" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### Response Example

```json
{
    "success": true,
    "message": "Report harian berhasil diambil",
    "data": {
        "date": "2025-09-26",
        "total_transaksi_masuk": 23,
        "total_transaksi_selesai": 18,
        "total_transaksi_batal": 1,
        "total_pendapatan": 1250000.00,
        "total_omset": 1400000.00,
        "total_pengeluaran": 275000.00
    }
}
```

## Interpretasi Data

### Analisis Kinerja Harian

1. **Conversion Rate:** `total_transaksi_selesai` / `total_transaksi_masuk` * 100%
2. **Cancel Rate:** `total_transaksi_batal` / (`total_transaksi_masuk` + `total_transaksi_batal`) * 100%
3. **Collection Rate:** `total_pendapatan` / `total_omset` * 100%
4. **Profit Margin:** (`total_pendapatan` - `total_pengeluaran`) / `total_pendapatan` * 100%

### Contoh Analisis

Dari data example di atas:
- **Conversion Rate:** 18/23 = 78.3% (baik)
- **Cancel Rate:** 1/24 = 4.2% (sangat baik)
- **Collection Rate:** 1,250,000/1,400,000 = 89.3% (baik)
- **Profit Margin:** (1,250,000-275,000)/1,250,000 = 78% (sangat baik)

## Authorization

- User harus memiliki akses ke outlet yang bersangkutan
- Menggunakan authorization policy yang sama dengan dashboard summary
- Memerlukan token Bearer yang valid

## Error Handling

### Unauthorized (401)
```json
{
    "success": false,
    "message": "Unauthenticated",
    "data": null
}
```

### Forbidden (403)
```json
{
    "success": false,
    "message": "Akses ditolak",
    "data": null
}
```

### Invalid Date Format (400)
Jika parameter date tidak valid, akan menggunakan tanggal hari ini sebagai default.

## Timezone

Semua perhitungan menggunakan timezone aplikasi yang dikonfigurasi di `config/app.php`. Pastikan timezone aplikasi sesuai dengan zona waktu operasional outlet.

## Performance Notes

- Query dioptimalkan dengan menggunakan index pada kolom tanggal
- Menggunakan `whereBetween` untuk range tanggal untuk performa terbaik
- Join minimal hanya ketika diperlukan (payment + order)

## Integrasi dengan Frontend

Endpoint ini ideal untuk:
- Dashboard harian outlet
- Widget summary di aplikasi mobile
- Report otomatis via email/WhatsApp
- Analisis trend per hari
- KPI monitoring real-time

---

**Catatan:** Data report ini real-time dan akan terupdate setiap ada perubahan transaksi, pembayaran, atau pengeluaran pada hari yang bersangkutan.