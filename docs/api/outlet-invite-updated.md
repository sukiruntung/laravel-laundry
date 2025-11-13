# Outlet Invite API - Updated

## Invite Employee to Outlet

Mengundang karyawan atau kasir baru ke outlet dengan data lengkap.

### Endpoint

```
POST /api/v1/outlets/{outlet}/invite
```

### Headers

```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

### Request Body

```json
{
    "name": "Ahmad Kasir",
    "phone": "081234567890",
    "email": "ahmad.kasir@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "role": "kasir",
    "address": "Jl. Raya Jakarta No. 123, Jakarta Selatan",
    "permissions": {
        "manage_orders": true,
        "manage_customers": true,
        "manage_payments": true,
        "view_reports": false,
        "manage_services": false,
        "manage_staff": false
    }
}
```

### Field Validation

#### Required Fields

-   `name`: String, max 120 karakter - Nama lengkap karyawan
-   `phone`: String, max 20 karakter, format nomor HP yang valid - Nomor HP
-   `email`: Email format yang valid, max 255 karakter - Email karyawan
-   `password`: String, min 8 karakter - Password untuk login
-   `password_confirmation`: String, harus sama dengan password - Konfirmasi password
-   `role`: Enum ('kasir', 'owner') - Role karyawan
-   `address`: String, max 500 karakter - Alamat lengkap karyawan

#### Optional Fields

-   `permissions`: Object - Custom permissions (jika tidak diisi akan menggunakan default berdasarkan role)

### Role Types

-   `kasir`: Kasir dengan akses terbatas
-   `owner`: Pemilik dengan akses penuh

### Default Permissions by Role

#### Kasir (kasir)

```json
{
    "manage_orders": true,
    "manage_customers": true,
    "manage_payments": true,
    "view_reports": false,
    "manage_services": false,
    "manage_staff": false
}
```

#### Owner (owner)

```json
{
    "manage_orders": true,
    "manage_customers": true,
    "manage_payments": true,
    "view_reports": true,
    "manage_services": true,
    "manage_staff": true
}
```

### Response Success (200)

```json
{
    "success": true,
    "message": "Karyawan berhasil diundang ke outlet",
    "data": {
        "user_outlet": {
            "id": 5,
            "user_id": 12,
            "outlet_id": 1,
            "role": "kasir",
            "permissions": {
                "manage_orders": true,
                "manage_customers": true,
                "manage_payments": true,
                "view_reports": false,
                "manage_services": false,
                "manage_staff": false
            },
            "is_active": true,
            "created_at": "2025-09-26 10:30:00",
            "updated_at": "2025-09-26 10:30:00"
        },
        "user": {
            "id": 12,
            "name": "Ahmad Kasir",
            "email": "ahmad.kasir@example.com",
            "phone": "081234567890",
            "address": "Jl. Raya Jakarta No. 123, Jakarta Selatan",
            "is_active": true
        }
    },
    "errors": null,
    "meta": null
}
```

### Response Validation Error (422)

```json
{
    "success": false,
    "message": "Validasi gagal",
    "data": null,
    "errors": {
        "name": ["Nama wajib diisi."],
        "email": ["Format email tidak valid."],
        "password": ["Password minimal 8 karakter."],
        "password_confirmation": ["Konfirmasi password tidak cocok."],
        "role": ["Role harus kasir atau owner."],
        "phone": ["Nomor HP wajib diisi."],
        "address": ["Alamat lengkap wajib diisi."]
    },
    "meta": null
}
```

### Response Unauthorized (401)

```json
{
    "message": "Unauthenticated."
}
```

### Response Forbidden (403)

```json
{
    "success": false,
    "message": "Tidak memiliki akses untuk mengundang karyawan",
    "data": null,
    "errors": null,
    "meta": null
}
```

## Contoh Penggunaan

### Mengundang Kasir

```bash
curl -X POST "https://api.example.com/api/v1/outlets/1/invite" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Siti Kasir",
    "phone": "081234567890",
    "email": "siti@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "role": "kasir",
    "address": "Jl. Sudirman No. 45, Jakarta Pusat",
    "permissions": {
      "manage_orders": true,
      "manage_customers": true,
      "manage_payments": true,
      "view_reports": false
    }
  }'
```

### Mengundang Owner

```bash
curl -X POST "https://api.example.com/api/v1/outlets/1/invite" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Budi Pemilik",
    "phone": "081234567891",
    "email": "budi.owner@example.com",
    "password": "securepass123",
    "password_confirmation": "securepass123",
    "role": "owner",
    "address": "Jl. Thamrin No. 10, Jakarta Pusat"
  }'
```

## Flutter Implementation

### Dart Model

```dart
class InviteEmployeeRequest {
  final String name;
  final String phone;
  final String email;
  final String password;
  final String passwordConfirmation;
  final String role;
  final String address;
  final Map<String, bool>? permissions;

  InviteEmployeeRequest({
    required this.name,
    required this.phone,
    required this.email,
    required this.password,
    required this.passwordConfirmation,
    required this.role,
    required this.address,
    this.permissions,
  });

  Map<String, dynamic> toJson() => {
    'name': name,
    'phone': phone,
    'email': email,
    'password': password,
    'password_confirmation': passwordConfirmation,
    'role': role,
    'address': address,
    if (permissions != null) 'permissions': permissions,
  };
}
```

### Service Class

```dart
class OutletService {
  static const String baseUrl = 'https://your-api.com/api/v1';

  Future<Map<String, dynamic>> inviteEmployee(
    int outletId,
    InviteEmployeeRequest request,
  ) async {
    final response = await http.post(
      Uri.parse('$baseUrl/outlets/$outletId/invite'),
      headers: {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
      body: json.encode(request.toJson()),
    );

    final jsonData = json.decode(response.body);

    if (response.statusCode == 200) {
      return jsonData['data'];
    } else {
      throw Exception(jsonData['message'] ?? 'Failed to invite employee');
    }
  }
}
```

## Notes

-   Password otomatis di-hash menggunakan bcrypt
-   Jika user dengan email/phone sudah ada, akan menggunakan user yang sudah ada
-   Permissions yang tidak diset akan menggunakan default berdasarkan role
-   Role 'kasir' dan 'owner' memiliki permission default yang berbeda
-   Alamat disimpan di tabel users, bukan user_outlets
