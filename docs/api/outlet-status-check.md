# API: Check Outlet Status

## Endpoint

```
GET /api/v1/outlets/check-status
```

## Description

API untuk mengecek status outlet dari user yang sedang login. Digunakan oleh Flutter app untuk menentukan UI logic:

-   Jika user belum memiliki outlet: tampilkan tombol "Manage Outlet"
-   Jika user sudah memiliki outlet: tampilkan dashboard normal

## Authentication

Requires Bearer Token (Sanctum)

## Request Headers

```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

## Response

### Success Response (200 OK)

#### User dengan outlet:

```json
{
    "success": true,
    "message": "Status outlet berhasil dicek",
    "data": {
        "has_outlets": true,
        "outlet_count": 2,
        "show_manage_button": false,
        "user_id": 1
    },
    "errors": null,
    "meta": null
}
```

#### User tanpa outlet:

```json
{
    "success": true,
    "message": "Status outlet berhasil dicek",
    "data": {
        "has_outlets": false,
        "outlet_count": 0,
        "show_manage_button": true,
        "user_id": 1
    },
    "errors": null,
    "meta": null
}
```

### Error Response (401 Unauthorized)

```json
{
    "message": "Unauthenticated."
}
```

## Response Fields

| Field                | Type    | Description                                   |
| -------------------- | ------- | --------------------------------------------- |
| `has_outlets`        | boolean | Apakah user memiliki outlet aktif             |
| `outlet_count`       | integer | Jumlah outlet yang dimiliki user              |
| `show_manage_button` | boolean | Apakah perlu menampilkan tombol manage outlet |
| `user_id`            | integer | ID user yang sedang login                     |

## Usage di Flutter

```dart
// Example usage in Flutter
class OutletStatusService {
  Future<OutletStatus> checkStatus() async {
    final response = await dio.get('/api/v1/outlets/check-status');
    return OutletStatus.fromJson(response.data['data']);
  }
}

// Widget logic
Widget buildHomeScreen() {
  return FutureBuilder<OutletStatus>(
    future: outletStatusService.checkStatus(),
    builder: (context, snapshot) {
      if (snapshot.hasData) {
        final status = snapshot.data!;

        if (status.showManageButton) {
          return EmptyOutletWidget(
            onManagePressed: () => Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => ManageOutletScreen()),
            ),
          );
        } else {
          return DashboardWidget(outletCount: status.outletCount);
        }
      }

      return LoadingWidget();
    },
  );
}
```

## Business Logic

1. API mengecek tabel `user_outlets` untuk user yang sedang login
2. Hanya menghitung outlet dengan status `is_active = true`
3. `show_manage_button = true` jika `outlet_count = 0`
4. Response memberikan informasi lengkap untuk UI decision making

## Error Handling

-   **401 Unauthorized**: Token tidak valid atau expired
-   **500 Internal Server Error**: Database error atau system error

## Rate Limiting

-   Menggunakan default Laravel rate limiting
-   Recommended: cache response di client side untuk mengurangi API calls
