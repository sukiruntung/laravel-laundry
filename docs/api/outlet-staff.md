# Get Outlet Staff API

## Get Staff by Outlet

Mendapatkan daftar semua staff/karyawan yang aktif di outlet tertentu, termasuk owner dan karyawan biasa.

### Endpoint

```
GET /api/v1/outlets/{outlet}/staff
```

### Headers

```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

### URL Parameters

-   `outlet` (required): ID outlet yang ingin diambil staff-nya

### Response Success (200)

```json
{
    "success": true,
    "message": "Daftar staff outlet berhasil diambil",
    "data": {
        "outlet": {
            "id": 1,
            "name": "Laundry Central Jakarta"
        },
        "staff": [
            {
                "id": 1,
                "user_id": 1,
                "name": "John Doe",
                "email": "john@example.com",
                "phone": "081234567890",
                "role": "owner",
                "permissions": {
                    "manage_orders": true,
                    "manage_customers": true,
                    "manage_services": true,
                    "manage_staff": true,
                    "view_reports": true
                },
                "is_active": true,
                "joined_at": "2025-09-19 10:30:00",
                "last_login": "2025-09-26 14:22:00",
                "can_edit": false
            },
            {
                "id": 2,
                "user_id": 2,
                "name": "Jane Smith",
                "email": "jane@example.com",
                "phone": "081987654321",
                "role": "karyawan",
                "permissions": {
                    "manage_orders": true,
                    "manage_customers": true,
                    "manage_services": false,
                    "manage_staff": false,
                    "view_reports": false
                },
                "is_active": true,
                "joined_at": "2025-09-20 09:15:00",
                "last_login": "2025-09-26 13:45:00",
                "can_edit": true
            }
        ],
        "grouped_staff": {
            "owners": [
                {
                    "id": 1,
                    "user_id": 1,
                    "name": "John Doe",
                    "email": "john@example.com",
                    "phone": "081234567890",
                    "role": "owner",
                    "permissions": {
                        "manage_orders": true,
                        "manage_customers": true,
                        "manage_services": true,
                        "manage_staff": true,
                        "view_reports": true
                    },
                    "is_active": true,
                    "joined_at": "2025-09-19 10:30:00",
                    "last_login": "2025-09-26 14:22:00",
                    "can_edit": false
                }
            ],
            "employees": [
                {
                    "id": 2,
                    "user_id": 2,
                    "name": "Jane Smith",
                    "email": "jane@example.com",
                    "phone": "081987654321",
                    "role": "karyawan",
                    "permissions": {
                        "manage_orders": true,
                        "manage_customers": true,
                        "manage_services": false,
                        "manage_staff": false,
                        "view_reports": false
                    },
                    "is_active": true,
                    "joined_at": "2025-09-20 09:15:00",
                    "last_login": "2025-09-26 13:45:00",
                    "can_edit": true
                }
            ]
        },
        "total_count": 2,
        "owner_count": 1,
        "employee_count": 1
    },
    "errors": null,
    "meta": null
}
```

### Response Error (403) - Tidak punya akses ke outlet

```json
{
    "success": false,
    "message": "This action is unauthorized.",
    "data": null,
    "errors": null,
    "meta": null
}
```

### Response Error (404) - Outlet tidak ditemukan

```json
{
    "success": false,
    "message": "No query results for model [App\\Models\\Outlet]",
    "data": null,
    "errors": null,
    "meta": null
}
```

### Response Error (401) - Token tidak valid

```json
{
    "message": "Unauthenticated."
}
```

## Data Fields Explanation

### Staff Fields

-   `id`: ID relasi UserOutlet (bukan user ID)
-   `user_id`: ID user yang sesungguhnya
-   `name`: Nama lengkap staff
-   `email`: Email staff
-   `phone`: Nomor telepon staff
-   `role`: Role staff ("owner" atau "karyawan")
-   `permissions`: Object permission yang dimiliki staff
-   `is_active`: Status aktif user (boolean)
-   `joined_at`: Tanggal bergabung di outlet
-   `last_login`: Terakhir login (nullable)
-   `can_edit`: Apakah user saat ini bisa mengedit staff ini (boolean)

### Summary Fields

-   `total_count`: Total jumlah staff
-   `owner_count`: Jumlah owner
-   `employee_count`: Jumlah karyawan

### Grouped Staff

-   `owners`: Array berisi semua owner
-   `employees`: Array berisi semua karyawan

## Authorization

-   User harus memiliki akses ke outlet (member atau owner)
-   Menggunakan middleware `outlet.member`
-   Hanya staff aktif (`is_active: true`) yang ditampilkan

## Permission Logic

### can_edit Field

-   `false` jika staff adalah diri sendiri (tidak bisa edit diri sendiri)
-   `false` jika mencoba edit owner dan user bukan owner
-   `true` jika user adalah owner dan target bukan diri sendiri

## Usage Examples

### cURL

```bash
curl -X GET "http://192.168.18.217:8000/api/v1/outlets/1/staff" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json"
```

### JavaScript (Fetch)

```javascript
const getOutletStaff = async (outletId, token) => {
    try {
        const response = await fetch(`/api/v1/outlets/${outletId}/staff`, {
            method: "GET",
            headers: {
                Authorization: `Bearer ${token}`,
                "Content-Type": "application/json",
                Accept: "application/json",
            },
        });

        const data = await response.json();

        if (data.success) {
            console.log("Total staff:", data.data.total_count);
            console.log("Owners:", data.data.grouped_staff.owners);
            console.log("Employees:", data.data.grouped_staff.employees);
            return data.data;
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error("Error fetching staff:", error);
        throw error;
    }
};

// Usage
getOutletStaff(1, "your-token-here")
    .then((staffData) => {
        // Handle staff data
        staffData.staff.forEach((member) => {
            console.log(`${member.name} - ${member.role}`);
        });
    })
    .catch((error) => {
        console.error("Failed to get staff:", error);
    });
```

### Flutter/Dart

```dart
class OutletStaffService {
  static const String baseUrl = 'http://192.168.18.217:8000/api/v1';

  Future<Map<String, dynamic>> getOutletStaff(int outletId, String token) async {
    final response = await http.get(
      Uri.parse('$baseUrl/outlets/$outletId/staff'),
      headers: {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
    );

    if (response.statusCode == 200) {
      final jsonData = json.decode(response.body);
      if (jsonData['success']) {
        return jsonData['data'];
      } else {
        throw Exception(jsonData['message']);
      }
    } else if (response.statusCode == 401) {
      throw Exception('Token tidak valid');
    } else if (response.statusCode == 403) {
      throw Exception('Tidak memiliki akses ke outlet ini');
    } else if (response.statusCode == 404) {
      throw Exception('Outlet tidak ditemukan');
    } else {
      throw Exception('Gagal mengambil data staff');
    }
  }
}

// Usage
try {
  final staffData = await OutletStaffService().getOutletStaff(1, token);
  print('Total staff: ${staffData['total_count']}');

  for (var staff in staffData['staff']) {
    print('${staff['name']} - ${staff['role']}');
  }
} catch (e) {
  print('Error: $e');
}
```

## Notes

-   Staff diurutkan berdasarkan role (owner terlebih dahulu) kemudian tanggal bergabung
-   Hanya staff yang aktif (`is_active: true`) yang ditampilkan
-   Field `can_edit` berguna untuk UI logic apakah menampilkan tombol edit/remove
-   Owner tidak bisa mengedit dirinya sendiri untuk mencegah accident removal
-   Data sudah dioptimasi untuk mengurangi query dan meningkatkan performa
