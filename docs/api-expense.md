# API Pengeluaran - Dokumentasi

## Ringkasan

Modul pengeluaran memungkinkan outlet untuk mencatat dan mengelola pengeluaran operasional. Fitur ini terintegrasi dengan sistem laporan keuangan untuk memberikan wawasan yang lebih lengkap tentang profitabilitas outlet.

## Endpoint API

### 1. List Pengeluaran

```http
GET /api/v1/outlets/{outlet}/expenses
Authorization: Bearer {token}
```

**Query Parameters:**
- `kategori` (optional): Filter berdasarkan kategori pengeluaran
- `start_date` (optional): Filter tanggal mulai (YYYY-MM-DD)
- `end_date` (optional): Filter tanggal akhir (YYYY-MM-DD)
- `page` (optional): Nomor halaman untuk pagination

**Response:**
```json
{
    "success": true,
    "message": "Daftar pengeluaran berhasil diambil",
    "data": {
        "data": [
            {
                "id": 1,
                "outlet_id": 1,
                "kategori": "Bahan Bakar",
                "amount": "50000.00",
                "description": "Bensin motor antar jemput laundry",
                "date": "2025-09-26",
                "created_at": "2025-09-26T07:30:00.000000Z",
                "updated_at": "2025-09-26T07:30:00.000000Z",
                "outlet": {
                    "id": 1,
                    "name": "Laundry Utama"
                }
            }
        ],
        "meta": {
            "pagination": {
                "current_page": 1,
                "total": 25,
                "per_page": 15
            }
        }
    }
}
```

### 2. Buat Pengeluaran Baru

```http
POST /api/v1/outlets/{outlet}/expenses
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body:**
```json
{
    "kategori": "Listrik",
    "amount": 125000,
    "description": "Tagihan listrik bulan September 2025",
    "date": "2025-09-26"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Pengeluaran berhasil dibuat",
    "data": {
        "id": 2,
        "outlet_id": 1,
        "kategori": "Listrik",
        "amount": "125000.00",
        "description": "Tagihan listrik bulan September 2025",
        "date": "2025-09-26",
        "created_at": "2025-09-26T07:35:00.000000Z",
        "updated_at": "2025-09-26T07:35:00.000000Z",
        "outlet": {
            "id": 1,
            "name": "Laundry Utama"
        }
    }
}
```

### 3. Detail Pengeluaran

```http
GET /api/v1/outlets/{outlet}/expenses/{expense}
Authorization: Bearer {token}
```

**Response:**
```json
{
    "success": true,
    "message": "Detail pengeluaran berhasil diambil",
    "data": {
        "id": 2,
        "outlet_id": 1,
        "kategori": "Listrik",
        "amount": "125000.00",
        "description": "Tagihan listrik bulan September 2025",
        "date": "2025-09-26",
        "created_at": "2025-09-26T07:35:00.000000Z",
        "updated_at": "2025-09-26T07:35:00.000000Z",
        "outlet": {
            "id": 1,
            "name": "Laundry Utama"
        }
    }
}
```

### 4. Update Pengeluaran

```http
PUT /api/v1/outlets/{outlet}/expenses/{expense}
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body:**
```json
{
    "kategori": "Listrik & Air",
    "amount": 150000,
    "description": "Tagihan listrik + air bulan September 2025",
    "date": "2025-09-26"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Pengeluaran berhasil diperbarui",
    "data": {
        "id": 2,
        "outlet_id": 1,
        "kategori": "Listrik & Air",
        "amount": "150000.00",
        "description": "Tagihan listrik + air bulan September 2025",
        "date": "2025-09-26",
        "created_at": "2025-09-26T07:35:00.000000Z",
        "updated_at": "2025-09-26T08:00:00.000000Z",
        "outlet": {
            "id": 1,
            "name": "Laundry Utama"
        }
    }
}
```

### 5. Hapus Pengeluaran

```http
DELETE /api/v1/outlets/{outlet}/expenses/{expense}
Authorization: Bearer {token}
```

**Response:**
```json
{
    "success": true,
    "message": "Pengeluaran berhasil dihapus",
    "data": null
}
```

## Validasi

### Create/Update Pengeluaran

| Field | Type | Required | Validation |
|-------|------|----------|------------|
| kategori | string | Ya | Maksimal 255 karakter |
| amount | number | Ya | Minimal 0, support decimal |
| description | string | Ya | Maksimal 1000 karakter |
| date | date | Ya | Format YYYY-MM-DD, tidak boleh masa depan |

## Kategori Pengeluaran Umum

Beberapa contoh kategori yang sering digunakan:

- **Bahan Bakar** - Bensin/solar untuk kendaraan operasional
- **Listrik** - Tagihan listrik outlet
- **Gaji Karyawan** - Gaji dan tunjangan staff
- **Supplies Laundry** - Deterjen, pewangi, plastik, dll
- **Maintenance Mesin** - Perawatan dan perbaikan mesin cuci/pengering
- **Transportasi** - Biaya antar jemput laundry
- **Internet & Telepon** - Tagihan komunikasi
- **Administrasi** - Biaya administrasi dan perizinan
- **Promosi & Marketing** - Biaya iklan dan promosi
- **Lain-lain** - Pengeluaran lainnya

## Error Handling

### Validation Error (422)
```json
{
    "success": false,
    "message": "Data yang diberikan tidak valid",
    "data": null,
    "errors": {
        "amount": ["Jumlah pengeluaran minimal 0"],
        "date": ["Tanggal pengeluaran tidak boleh lebih dari hari ini"]
    },
    "meta": null
}
```

### Not Found (404)
```json
{
    "success": false,
    "message": "Pengeluaran tidak ditemukan",
    "data": null,
    "errors": null,
    "meta": null
}
```

### Authorization Error (403)
```json
{
    "success": false,
    "message": "Akses ditolak",
    "data": null,
    "errors": null,
    "meta": null
}
```

## Integrasi dengan Laporan Keuangan

Data pengeluaran yang dicatat melalui API ini akan:

1. **Tampil di Dashboard** - Ringkasan pengeluaran hari ini dan bulanan
2. **Laporan Laba Rugi** - Pengeluaran dikurangi dari pendapatan untuk menghitung profit
3. **Laporan Keuangan Bulanan** - Breakdown pengeluaran per kategori
4. **Analisis Tren** - Perbandingan pengeluaran antar periode

## Contoh Penggunaan

### Mencatat Pengeluaran Harian
```bash
curl -X POST "http://localhost:8000/api/v1/outlets/1/expenses" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer {token}" \
  -d '{
    "kategori": "Supplies Laundry",
    "amount": 75000,
    "description": "Deterjen 5kg + pewangi 2 botol",
    "date": "2025-09-26"
  }'
```

### Filter Pengeluaran Bulanan
```bash
curl "http://localhost:8000/api/v1/outlets/1/expenses?start_date=2025-09-01&end_date=2025-09-30" \
  -H "Authorization: Bearer {token}"
```

### Filter Berdasarkan Kategori
```bash
curl "http://localhost:8000/api/v1/outlets/1/expenses?kategori=Listrik" \
  -H "Authorization: Bearer {token}"
```

## Authorization

- User harus menjadi anggota dari outlet yang bersangkutan
- Menggunakan sistem role-based access control yang sama dengan modul lainnya
- Semua operasi CRUD memerlukan membership ke outlet

## Database Schema

```sql
CREATE TABLE expenses (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    outlet_id BIGINT NOT NULL,
    kategori VARCHAR(255) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    description TEXT NOT NULL,
    date DATE NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,

    FOREIGN KEY (outlet_id) REFERENCES outlets(id) ON DELETE CASCADE,
    INDEX idx_outlet_date (outlet_id, date),
    INDEX idx_outlet_kategori (outlet_id, kategori)
);
```

---

**Catatan:** API pengeluaran ini terintegrasi penuh dengan sistem laporan keuangan. Pastikan untuk mencatat pengeluaran secara konsisten agar laporan keuangan akurat.