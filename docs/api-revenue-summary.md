# API Revenue Summary - Dokumentasi

## Ringkasan

Endpoint API untuk mendapatkan ringkasan omset outlet yang komprehensif, mencakup analisis periode (harian, bulanan, tahunan), pertumbuhan, performa layanan, dan analisis pelanggan teratas.

## Endpoint

### GET /outlets/{outlet}/dashboard/revenue-summary

Mendapatkan ringkasan omset komprehensif untuk outlet tertentu.

**URL:** `/api/v1/outlets/{outlet}/dashboard/revenue-summary`

**Method:** `GET`

**Headers:**
- `Authorization: Bearer {token}`
- `Accept: application/json`

## Response

### Success Response (200)

```json
{
    "success": true,
    "message": "Ringkasan omset berhasil diambil",
    "data": {
        "periode": {
            "hari_ini": "2025-09-26",
            "bulan_ini": "2025-09",
            "tahun_ini": "2025"
        },
        "omset": {
            "hari_ini": 850000.00,
            "bulan_ini": 25500000.00,
            "tahun_ini": 245000000.00
        },
        "total_transaksi": {
            "hari_ini": 15,
            "bulan_ini": 450,
            "tahun_ini": 4250
        },
        "rata_rata_transaksi": {
            "hari_ini": 56666.67,
            "bulan_ini": 56666.67,
            "tahun_ini": 57647.06
        },
        "pertumbuhan": {
            "hari_ini": {
                "nominal": 125000.00,
                "persentase": 17.24
            },
            "bulan_ini": {
                "nominal": 2500000.00,
                "persentase": 10.87
            },
            "tahun_ini": {
                "nominal": 45000000.00,
                "persentase": 22.50
            }
        },
        "top_layanan": [
            {
                "nama_layanan": "Cuci Kering",
                "total_omset": 12500000.00,
                "total_transaksi": 250
            },
            {
                "nama_layanan": "Setrika",
                "total_omset": 8500000.00,
                "total_transaksi": 180
            },
            {
                "nama_layanan": "Cuci Sepatu",
                "total_omset": 3200000.00,
                "total_transaksi": 85
            },
            {
                "nama_layanan": "Dry Cleaning",
                "total_omset": 1800000.00,
                "total_transaksi": 25
            },
            {
                "nama_layanan": "Laundry Express",
                "total_omset": 1500000.00,
                "total_transaksi": 45
            }
        ],
        "top_pelanggan": [
            {
                "nama_pelanggan": "PT Maju Mundur",
                "total_omset": 2500000.00,
                "total_transaksi": 25
            },
            {
                "nama_pelanggan": "John Doe",
                "total_omset": 1200000.00,
                "total_transaksi": 18
            },
            {
                "nama_pelanggan": "Jane Smith",
                "total_omset": 950000.00,
                "total_transaksi": 22
            },
            {
                "nama_pelanggan": "Ahmad Budi",
                "total_omset": 850000.00,
                "total_transaksi": 15
            },
            {
                "nama_pelanggan": "Siti Nurhaliza",
                "total_omset": 750000.00,
                "total_transaksi": 12
            }
        ]
    }
}
```

### Error Response (500)

```json
{
    "success": false,
    "message": "Gagal mengambil ringkasan omset",
    "data": null,
    "errors": null,
    "meta": null
}
```

## Definisi Data

### 1. Periode
**Field:** `periode`
- **hari_ini:** Tanggal hari ini (YYYY-MM-DD)
- **bulan_ini:** Bulan tahun ini (YYYY-MM)
- **tahun_ini:** Tahun ini (YYYY)

### 2. Omset
**Field:** `omset`
- **Definisi:** Total nilai transaksi yang tidak dibatalkan per periode
- **Kriteria:** Orders dengan status != BATAL, dikelompokkan berdasarkan `created_at`
- **Rumus:** SUM(orders.total)
- **Tipe:** Float (2 desimal)

### 3. Total Transaksi
**Field:** `total_transaksi`
- **Definisi:** Jumlah transaksi yang tidak dibatalkan per periode
- **Kriteria:** COUNT orders dengan status != BATAL
- **Tipe:** Integer

### 4. Rata-rata Transaksi
**Field:** `rata_rata_transaksi`
- **Definisi:** Nilai rata-rata per transaksi
- **Rumus:** `omset / total_transaksi`
- **Tipe:** Float (2 desimal)
- **Catatan:** 0 jika tidak ada transaksi

### 5. Pertumbuhan
**Field:** `pertumbuhan`
- **Definisi:** Perbandingan dengan periode sebelumnya
- **Sub-fields:**
  - `nominal`: Selisih nominal (current - previous)
  - `persentase`: Persentase pertumbuhan ((nominal / previous) × 100)
- **Periode Pembanding:**
  - **hari_ini** vs **kemarin**
  - **bulan_ini** vs **bulan lalu**
  - **tahun_ini** vs **tahun lalu**

### 6. Top Layanan
**Field:** `top_layanan`
- **Definisi:** 5 layanan teratas berdasarkan omset bulan ini
- **Kriteria:** JOIN orders → order_items → service_variants → services
- **Struktur per item:**

| Field | Type | Description |
|-------|------|-------------|
| `nama_layanan` | string | Nama layanan |
| `total_omset` | float | Total omset layanan bulan ini |
| `total_transaksi` | integer | Jumlah transaksi layanan bulan ini |

### 7. Top Pelanggan
**Field:** `top_pelanggan`
- **Definisi:** 5 pelanggan teratas berdasarkan omset bulan ini
- **Kriteria:** JOIN orders → customers, GROUP BY customer
- **Struktur per item:**

| Field | Type | Description |
|-------|------|-------------|
| `nama_pelanggan` | string | Nama pelanggan |
| `total_omset` | float | Total omset pelanggan bulan ini |
| `total_transaksi` | integer | Jumlah transaksi pelanggan bulan ini |

## Contoh Penggunaan

### Request Ringkasan Omset

```bash
curl -X GET "http://localhost:8000/api/v1/outlets/1/dashboard/revenue-summary" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

### Response Example dengan Interpretasi

```json
{
    "success": true,
    "data": {
        "omset": {
            "hari_ini": 850000.00,      // Omset hari ini
            "bulan_ini": 25500000.00,   // Omset bulan ini
            "tahun_ini": 245000000.00   // Omset tahun ini
        },
        "pertumbuhan": {
            "hari_ini": {
                "nominal": 125000.00,   // Naik 125rb dari kemarin
                "persentase": 17.24     // Pertumbuhan 17.24%
            },
            "bulan_ini": {
                "nominal": 2500000.00,  // Naik 2.5jt dari bulan lalu
                "persentase": 10.87     // Pertumbuhan 10.87%
            }
        }
    }
}
```

## Analisis Bisnis

### 1. Indikator Performa
```javascript
// Kesehatan Omset Harian
const dailyHealthScore = data.pertumbuhan.hari_ini.persentase;
if (dailyHealthScore > 10) {
    console.log('Performa harian sangat baik!');
} else if (dailyHealthScore > 0) {
    console.log('Performa harian positif');
} else {
    console.log('Performa harian perlu ditingkatkan');
}

// Konsistensi Rata-rata Transaksi
const avgConsistency = data.rata_rata_transaksi.bulan_ini / data.rata_rata_transaksi.tahun_ini;
if (avgConsistency > 1) {
    console.log('Nilai transaksi meningkat');
}
```

### 2. Top Performer Analysis
```javascript
// Analisis Layanan Populer
const topService = data.top_layanan[0];
const serviceMarketShare = (topService.total_omset / data.omset.bulan_ini) * 100;
console.log(`${topService.nama_layanan} berkontribusi ${serviceMarketShare.toFixed(2)}% dari omset bulanan`);

// Analisis Customer Value
const topCustomer = data.top_pelanggan[0];
const avgPerTransaction = topCustomer.total_omset / topCustomer.total_transaksi;
console.log(`${topCustomer.nama_pelanggan} memiliki rata-rata transaksi Rp ${avgPerTransaction.toFixed(0)}`);
```

### 3. Trend Analysis
```javascript
// Proyeksi Bulanan
const dailyAvg = data.omset.bulan_ini / new Date().getDate();
const daysInMonth = new Date(2025, 9, 0).getDate(); // September
const projectedMonthly = dailyAvg * daysInMonth;

// Growth Momentum
const growthMomentum = {
    daily: data.pertumbuhan.hari_ini.persentase,
    monthly: data.pertumbuhan.bulan_ini.persentase,
    yearly: data.pertumbuhan.tahun_ini.persentase
};
```

## Use Cases

### 1. Dashboard Executive
Tampilan ringkas untuk manajemen tingkat atas:
```bash
GET /outlets/1/dashboard/revenue-summary
```

### 2. Analisis Tren Bulanan
Monitor performa layanan dan pelanggan:
```javascript
// Identifikasi layanan underperform
const underperformServices = data.top_layanan.filter(service =>
    service.total_transaksi < 50 // Threshold minimum
);
```

### 3. Customer Retention Strategy
Identifikasi pelanggan VIP dan potensial:
```javascript
// VIP customers (top 20% revenue)
const vipThreshold = data.top_pelanggan[0].total_omset * 0.8;
const vipCustomers = data.top_pelanggan.filter(customer =>
    customer.total_omset >= vipThreshold
);
```

### 4. Business Intelligence
Export data untuk analisis lebih lanjut:
```javascript
// Prepare data for BI tools
const biData = {
    kpis: {
        monthly_revenue: data.omset.bulan_ini,
        growth_rate: data.pertumbuhan.bulan_ini.persentase,
        avg_transaction: data.rata_rata_transaksi.bulan_ini,
        top_service_contribution: data.top_layanan[0].total_omset / data.omset.bulan_ini
    },
    segments: {
        services: data.top_layanan,
        customers: data.top_pelanggan
    }
};
```

## Performance & Optimization

### Query Optimization
- Menggunakan index pada `created_at` dan `outlet_id`
- JOIN minimal dengan select specific fields
- GROUP BY yang efisien untuk agregasi

### Caching Strategy
```javascript
// Implementasi caching (opsional)
const cacheKey = `revenue_summary_${outlet.id}_${date}`;
const cacheDuration = 300; // 5 menit untuk data real-time
```

## Authorization

- User harus memiliki akses ke outlet yang bersangkutan
- Menggunakan authorization policy yang sama dengan dashboard lainnya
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

### Server Error (500)
Jika terjadi error dalam perhitungan atau query database.

## Integration Tips

1. **Real-time Dashboard:** Update setiap 1-2 menit untuk data terkini
2. **Mobile Widgets:** Tampilkan KPI utama (omset hari ini, pertumbuhan)
3. **Alert System:** Notifikasi jika pertumbuhan negatif > -10%
4. **Export Feature:** Data dapat di-export ke Excel untuk analisis offline
5. **Chart Integration:** Data siap untuk visualisasi grafik trend dan pie chart

---

**Catatan:** API ini memberikan insight mendalam tentang performa bisnis outlet dan ideal untuk strategic decision making.