# API Financial Summary - Dokumentasi

## Ringkasan

Endpoint API untuk mendapatkan ringkasan keuangan outlet yang mencakup total keuangan, pendapatan, pengeluaran, dan 5 transaksi terakhir.

## Endpoint

### GET /outlets/{outlet}/dashboard/financial-summary

Mendapatkan ringkasan keuangan untuk outlet tertentu.

**URL:** `/api/v1/outlets/{outlet}/dashboard/financial-summary`

**Method:** `GET`

**Headers:**
- `Authorization: Bearer {token}`
- `Accept: application/json`

**Query Parameters:**
- `date` (optional): Tanggal untuk ringkasan keuangan dalam format YYYY-MM-DD. Jika tidak disediakan, akan menggunakan tanggal hari ini.

## Response

### Success Response (200)

```json
{
    "success": true,
    "message": "Ringkasan keuangan berhasil diambil",
    "data": {
        "date": "2025-09-26",
        "total_keuangan": 675000.00,
        "pendapatan": 850000.00,
        "pengeluaran": 175000.00,
        "transaksi_terakhir": [
            {
                "nama_service": "Pembayaran Laundry",
                "nama_pelanggan": "John Doe",
                "total_harga": 75000.00,
                "status_pembayaran": "PAID",
                "tipe": "pendapatan",
                "waktu": "2025-09-26T14:30:00.000000Z",
                "description": null
            },
            {
                "nama_service": "Listrik",
                "nama_pelanggan": "-",
                "total_harga": 125000.00,
                "status_pembayaran": "-",
                "tipe": "pengeluaran",
                "waktu": "2025-09-26T13:45:00.000000Z",
                "description": "Tagihan listrik bulanan"
            },
            {
                "nama_service": "Pembayaran Laundry",
                "nama_pelanggan": "Jane Smith",
                "total_harga": 50000.00,
                "status_pembayaran": "PAID",
                "tipe": "pendapatan",
                "waktu": "2025-09-26T12:15:00.000000Z",
                "description": null
            },
            {
                "nama_service": "Bahan Bakar",
                "nama_pelanggan": "-",
                "total_harga": 50000.00,
                "status_pembayaran": "-",
                "tipe": "pengeluaran",
                "waktu": "2025-09-26T11:20:00.000000Z",
                "description": "Bensin motor antar jemput"
            },
            {
                "nama_service": "Pembayaran Laundry",
                "nama_pelanggan": "Ahmad Budi",
                "total_harga": 125000.00,
                "status_pembayaran": "PAID",
                "tipe": "pendapatan",
                "waktu": "2025-09-26T10:30:00.000000Z",
                "description": null
            }
        ]
    }
}
```

### Error Response (500)

```json
{
    "success": false,
    "message": "Gagal mengambil ringkasan keuangan",
    "data": null,
    "errors": null,
    "meta": null
}
```

## Definisi Data

### 1. Total Keuangan
**Field:** `total_keuangan`
- **Definisi:** Selisih antara pendapatan dan pengeluaran hari ini
- **Rumus:** `pendapatan - pengeluaran`
- **Tipe:** Float (2 desimal)
- **Catatan:** Bisa bernilai negatif jika pengeluaran > pendapatan

### 2. Pendapatan
**Field:** `pendapatan`
- **Definisi:** Total uang yang diterima dari pembayaran laundry yang sukses pada hari tersebut
- **Kriteria:**
  - Join Payment → Order
  - Payment status = SUCCESS
  - Payment `paid_at` pada tanggal target
- **Tipe:** Float (2 desimal)

### 3. Pengeluaran
**Field:** `pengeluaran`
- **Definisi:** Total pengeluaran yang dicatat pada hari tersebut
- **Kriteria:** Expense `date` pada tanggal target
- **Tipe:** Float (2 desimal)

### 4. Transaksi Terakhir
**Field:** `transaksi_terakhir`
- **Definisi:** 5 transaksi terakhir (gabungan pendapatan dan pengeluaran) diurutkan berdasarkan waktu terbaru
- **Struktur per item:**

| Field | Type | Description | Contoh |
|-------|------|-------------|---------|
| `nama_service` | string | Nama layanan atau kategori pengeluaran | `"Pembayaran Laundry"`, `"Listrik"` |
| `nama_pelanggan` | string | Nama pelanggan (untuk pendapatan) atau "-" (untuk pengeluaran) | `"John Doe"`, `"-"` |
| `total_harga` | float | Jumlah uang yang masuk/keluar | `75000.00` |
| `status_pembayaran` | string | Status pembayaran (untuk pendapatan) atau "-" (untuk pengeluaran) | `"PAID"`, `"-"` |
| `tipe` | string | Jenis transaksi | `"pendapatan"`, `"pengeluaran"` |
| `waktu` | datetime | Waktu transaksi (ISO 8601) | `"2025-09-26T14:30:00.000000Z"` |
| `description` | string\|null | Deskripsi tambahan (untuk pengeluaran) | `"Tagihan listrik bulanan"` |

## Contoh Penggunaan

### Request Ringkasan Hari Ini

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/dashboard/financial-summary" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### Request Ringkasan Tanggal Tertentu

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/dashboard/financial-summary?date=2025-09-25" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

## Logika Transaksi Terakhir

1. **Pendapatan:** Diambil dari tabel `payments` yang berstatus SUCCESS dan `paid_at` pada hari target
   - `nama_service`: Selalu "Pembayaran Laundry"
   - `nama_pelanggan`: Diambil dari relasi customer
   - `status_pembayaran`: Diambil dari order.payment_status

2. **Pengeluaran:** Diambil dari tabel `expenses` yang `date`-nya pada hari target
   - `nama_service`: Diambil dari expense.kategori
   - `nama_pelanggan`: Selalu "-"
   - `status_pembayaran`: Selalu "-"

3. **Sorting:** Semua transaksi digabung dan diurutkan berdasarkan waktu terbaru, kemudian diambil 5 teratas

## Use Cases

### 1. Dashboard Keuangan Harian
Tampilkan ringkasan keuangan real-time untuk manajemen outlet:
```bash
GET /outlets/1/dashboard/financial-summary
```

### 2. Monitoring Cash Flow
Pantau aliran kas dengan melihat pendapatan vs pengeluaran:
```javascript
if (data.total_keuangan < 0) {
  alert('Pengeluaran hari ini melebihi pendapatan!');
}
```

### 3. Analisis Aktivitas Terakhir
Review aktivitas keuangan terbaru untuk memahami pola transaksi:
```javascript
data.transaksi_terakhir.forEach(item => {
  if (item.tipe === 'pengeluaran' && item.total_harga > 100000) {
    console.log('Pengeluaran besar:', item);
  }
});
```

### 4. Report Periode Tertentu
Analisis performa keuangan pada tanggal spesifik:
```bash
GET /outlets/1/dashboard/financial-summary?date=2025-09-20
```

## Interpretasi Data

### Status Keuangan
- **Positif:** `total_keuangan > 0` → Outlet profit hari ini
- **Negatif:** `total_keuangan < 0` → Outlet rugi hari ini
- **Zero:** `total_keuangan = 0` → Break even

### Indikator Kesehatan Bisnis
1. **Ratio Pendapatan/Pengeluaran:** `pendapatan / pengeluaran`
2. **Margin Profit:** `(total_keuangan / pendapatan) * 100%`
3. **Frekuensi Transaksi:** Jumlah item dalam `transaksi_terakhir`

## Authorization

- User harus memiliki akses ke outlet yang bersangkutan
- Menggunakan authorization policy yang sama dengan dashboard summary
- Memerlukan token Bearer yang valid

## Performance Notes

- Query dioptimalkan dengan join minimal
- Menggunakan `whereBetween` untuk filter tanggal
- Limit 5 transaksi untuk performa terbaik
- Data real-time tanpa cache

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

### Invalid Date Format
Jika parameter date tidak valid, akan menggunakan tanggal hari ini sebagai default.

## Integration Tips

1. **Real-time Updates:** Implementasi polling setiap 30 detik untuk data terbaru
2. **Push Notifications:** Kirim notifikasi jika `total_keuangan` negatif
3. **Chart Integration:** Data dapat langsung digunakan untuk grafik pendapatan/pengeluaran
4. **Export Feature:** Transaksi terakhir dapat di-export ke CSV/PDF

---

**Catatan:** API ini ideal untuk dashboard manajemen, monitoring real-time, dan analisis keuangan harian outlet.