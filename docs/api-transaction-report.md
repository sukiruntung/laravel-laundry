# API Laporan Transaksi - Dokumentasi

## Ringkasan

Endpoint API untuk mendapatkan laporan transaksi outlet dengan berbagai filter untuk analisis bisnis dan monitoring operasional.

## Endpoint

### GET /outlets/{outlet}/reports/transactions

Mendapatkan laporan transaksi untuk outlet tertentu dengan berbagai filter.

**URL:** `/api/v1/outlets/{outlet}/reports/transactions`

**Method:** `GET`

**Headers:**
- `Authorization: Bearer {token}`
- `Accept: application/json`

## Query Parameters

| Parameter | Type | Required | Description | Contoh |
|-----------|------|----------|-------------|---------|
| `status_pesanan` | string | No | Filter berdasarkan status pesanan | `ANTRIAN`, `PROSES`, `SIAP_DIAMBIL`, `SELESAI`, `BATAL`, `semua` |
| `status_pembayaran` | string | No | Filter berdasarkan status pembayaran | `UNPAID`, `PAID`, `semua` |
| `tanggal_mulai` | date | No | Filter tanggal mulai transaksi (YYYY-MM-DD) | `2025-09-01` |
| `tanggal_akhir` | date | No | Filter tanggal akhir transaksi (YYYY-MM-DD) | `2025-09-30` |
| `page` | integer | No | Nomor halaman untuk pagination | `1` |

## Response

### Success Response (200)

```json
{
    "success": true,
    "message": "Laporan transaksi berhasil diambil",
    "data": {
        "data": [
            {
                "id": 1,
                "outlet_id": 1,
                "customer_id": 1,
                "invoice_no": "JL-25092601",
                "status": "SELESAI",
                "payment_status": "PAID",
                "payment_method_id": 1,
                "perfume_id": 2,
                "discount_id": null,
                "discount_value_snapshot": "0.00",
                "subtotal": "50000.00",
                "total": "50000.00",
                "notes": "Cuci kering biasa",
                "checkin_at": "2025-09-26T08:00:00.000000Z",
                "eta_at": "2025-09-28T17:00:00.000000Z",
                "finished_at": "2025-09-28T16:30:00.000000Z",
                "canceled_at": null,
                "collected_at": "2025-09-28T17:15:00.000000Z",
                "collected_by_user_id": 2,
                "created_by": 1,
                "created_at": "2025-09-26T08:00:00.000000Z",
                "updated_at": "2025-09-28T17:15:00.000000Z",
                "customer": {
                    "id": 1,
                    "name": "John Doe",
                    "phone": "08123456789",
                    "email": "john@example.com"
                },
                "outlet": {
                    "id": 1,
                    "name": "Laundry Utama",
                    "address": "Jl. Sudirman No. 123"
                },
                "items": [
                    {
                        "id": 1,
                        "order_id": 1,
                        "service_variant_id": 1,
                        "unit": "kg",
                        "qty": "2.50",
                        "price_per_unit_snapshot": "20000.00",
                        "line_total": "50000.00",
                        "service_variant": {
                            "id": 1,
                            "name": "Cuci Kering Regular - Kiloan",
                            "unit": "kg",
                            "price_per_unit": "20000.00",
                            "processing_time_hours": 48
                        }
                    }
                ]
            }
        ],
        "meta": {
            "pagination": {
                "current_page": 1,
                "from": 1,
                "last_page": 5,
                "per_page": 15,
                "to": 15,
                "total": 67
            }
        }
    }
}
```

### Error Response (500)

```json
{
    "success": false,
    "message": "Gagal mengambil laporan transaksi",
    "data": null,
    "errors": null,
    "meta": null
}
```

## Filter Options

### Status Pesanan
- `ANTRIAN` - Transaksi dalam antrian
- `PROSES` - Transaksi sedang diproses
- `SIAP_DIAMBIL` - Transaksi siap diambil pelanggan
- `SELESAI` - Transaksi selesai dan sudah diambil
- `BATAL` - Transaksi dibatalkan
- `semua` - Menampilkan semua status pesanan

### Status Pembayaran
- `UNPAID` - Belum dibayar
- `PAID` - Sudah dibayar
- `semua` - Menampilkan semua status pembayaran

### Filter Tanggal
- Filter berdasarkan `created_at` (tanggal pembuatan transaksi)
- Format tanggal: `YYYY-MM-DD`
- Jika hanya `tanggal_mulai` diisi: menampilkan transaksi dari tanggal tersebut hingga sekarang
- Jika hanya `tanggal_akhir` diisi: menampilkan transaksi dari awal hingga tanggal tersebut
- Jika keduanya diisi: menampilkan transaksi dalam rentang tanggal tersebut

## Contoh Penggunaan

### 1. Semua Transaksi Tanpa Filter

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/reports/transactions" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### 2. Filter Berdasarkan Status Pesanan

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/reports/transactions?status_pesanan=SELESAI" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### 3. Filter Berdasarkan Status Pembayaran

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/reports/transactions?status_pembayaran=UNPAID" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### 3a. Menampilkan Semua Status Pesanan

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/reports/transactions?status_pesanan=semua" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### 3b. Menampilkan Semua Status Pembayaran

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/reports/transactions?status_pembayaran=semua" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### 4. Filter Berdasarkan Rentang Tanggal

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/reports/transactions?tanggal_mulai=2025-09-01&tanggal_akhir=2025-09-30" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### 5. Kombinasi Multiple Filter

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/reports/transactions?status_pesanan=SELESAI&status_pembayaran=PAID&tanggal_mulai=2025-09-01&tanggal_akhir=2025-09-30" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### 6. Dengan Pagination

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/reports/transactions?page=2" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

## Use Cases

### 1. Monitoring Harian
Filter transaksi hari ini untuk monitoring operasional:
```
?tanggal_mulai=2025-09-26&tanggal_akhir=2025-09-26
```

### 2. Analisis Pembayaran Tertunda
Cari transaksi yang belum dibayar:
```
?status_pembayaran=UNPAID
```

### 3. Report Bulanan
Laporan transaksi selesai dalam sebulan:
```
?status_pesanan=SELESAI&tanggal_mulai=2025-09-01&tanggal_akhir=2025-09-30
```

### 4. Tracking Pembatalan
Monitoring transaksi yang dibatalkan:
```
?status_pesanan=BATAL&tanggal_mulai=2025-09-01
```

### 5. Audit Trail
Semua transaksi dalam periode tertentu untuk audit:
```
?tanggal_mulai=2025-08-01&tanggal_akhir=2025-08-31
```

## Data Structure

Response menggunakan struktur yang sama dengan endpoint order list (`OrderResource`), yang mencakup:

- **Order Details**: Informasi lengkap pesanan
- **Customer Info**: Data pelanggan (nama, telepon, email)
- **Outlet Info**: Data outlet (nama, alamat)
- **Order Items**: Detail item pesanan dengan service variant
- **Pagination**: Meta informasi untuk pagination

## Authorization

- User harus memiliki akses ke outlet yang bersangkutan
- Menggunakan authorization policy yang sama dengan order list
- Memerlukan token Bearer yang valid

## Performance Notes

- Query dioptimalkan dengan indexing pada kolom filter utama
- Pagination default 15 item per halaman
- Menggunakan `latest('created_at')` untuk sorting terbaru
- Eager loading untuk relasi customer, outlet, dan order items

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

### Invalid Filter Values
Jika nilai filter tidak valid, filter tersebut akan diabaikan dan tidak mempengaruhi hasil query.

## Integration Tips

1. **Export Data**: Response JSON dapat langsung dikonversi ke Excel/CSV
2. **Real-time Updates**: Data selalu real-time, tidak ada cache
3. **Batch Processing**: Untuk export besar, gunakan pagination dengan loop
4. **Analytics**: Data dapat diintegrasikan dengan tools analitik external

---

**Catatan:** Endpoint ini ideal untuk dashboard admin, laporan manajemen, dan integrasi dengan sistem akuntansi atau ERP external.