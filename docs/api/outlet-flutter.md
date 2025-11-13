# Outlet Flutter API Endpoints

## Get Outlets for Flutter

Mendapatkan daftar outlet yang disederhanakan khusus untuk aplikasi Flutter dengan data minimal yang dibutuhkan.

### Endpoint

```
GET /api/v1/outlets/flutter
```

### Headers

```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

### Response Success (200)

```json
{
    "success": true,
    "message": "Daftar outlet untuk Flutter berhasil diambil",
    "data": {
        "outlets": [
            {
                "id": 1,
                "name": "Laundry Central Jakarta",
                "address": "Jl. Sudirman No. 123, Jakarta Pusat",
                "phone": "021-12345678",
                "is_active": true,
                "user_role": "owner",
                "can_manage": true,
                "joined_at": "2025-09-19 10:30:00"
            },
            {
                "id": 2,
                "name": "Laundry Express Kemang",
                "address": "Jl. Kemang Raya No. 45, Jakarta Selatan",
                "phone": "021-87654321",
                "is_active": true,
                "user_role": "karyawan",
                "can_manage": false,
                "joined_at": "2025-09-18 14:20:00"
            }
        ],
        "total_count": 2,
        "has_outlets": true,
        "show_manage_button": false
    },
    "errors": null,
    "meta": null
}
```

### Response Empty Outlets (200)

```json
{
    "success": true,
    "message": "Daftar outlet untuk Flutter berhasil diambil",
    "data": {
        "outlets": [],
        "total_count": 0,
        "has_outlets": false,
        "show_manage_button": true
    },
    "errors": null,
    "meta": null
}
```

### Response Error (401)

```json
{
    "message": "Unauthenticated."
}
```

## Data Fields Explanation

### Outlet Fields

-   `id`: ID unik outlet
-   `name`: Nama outlet
-   `address`: Alamat lengkap outlet
-   `phone`: Nomor telepon outlet
-   `is_active`: Status aktif outlet (boolean)
-   `user_role`: Role user di outlet ("owner" atau "karyawan")
-   `can_manage`: Apakah user bisa mengelola outlet (boolean)
-   `joined_at`: Tanggal user bergabung di outlet

### Summary Fields

-   `total_count`: Jumlah total outlet
-   `has_outlets`: Apakah user punya outlet (boolean)
-   `show_manage_button`: Apakah perlu menampilkan tombol manage outlet (boolean)

## Flutter Implementation

### Dart Model

```dart
class OutletFlutter {
  final int id;
  final String name;
  final String address;
  final String phone;
  final bool isActive;
  final String userRole;
  final bool canManage;
  final String joinedAt;

  OutletFlutter({
    required this.id,
    required this.name,
    required this.address,
    required this.phone,
    required this.isActive,
    required this.userRole,
    required this.canManage,
    required this.joinedAt,
  });

  factory OutletFlutter.fromJson(Map<String, dynamic> json) {
    return OutletFlutter(
      id: json['id'],
      name: json['name'],
      address: json['address'],
      phone: json['phone'],
      isActive: json['is_active'],
      userRole: json['user_role'],
      canManage: json['can_manage'],
      joinedAt: json['joined_at'],
    );
  }
}

class OutletFlutterResponse {
  final List<OutletFlutter> outlets;
  final int totalCount;
  final bool hasOutlets;
  final bool showManageButton;

  OutletFlutterResponse({
    required this.outlets,
    required this.totalCount,
    required this.hasOutlets,
    required this.showManageButton,
  });

  factory OutletFlutterResponse.fromJson(Map<String, dynamic> json) {
    return OutletFlutterResponse(
      outlets: (json['outlets'] as List)
          .map((outlet) => OutletFlutter.fromJson(outlet))
          .toList(),
      totalCount: json['total_count'],
      hasOutlets: json['has_outlets'],
      showManageButton: json['show_manage_button'],
    );
  }
}
```

### Usage Example

```dart
// Service class
class OutletService {
  static const String baseUrl = 'https://your-api.com/api/v1';

  Future<OutletFlutterResponse> getOutletsForFlutter() async {
    final response = await http.get(
      Uri.parse('$baseUrl/outlets/flutter'),
      headers: {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
    );

    if (response.statusCode == 200) {
      final jsonData = json.decode(response.body);
      return OutletFlutterResponse.fromJson(jsonData['data']);
    } else {
      throw Exception('Failed to load outlets');
    }
  }
}

// Widget usage
class OutletPage extends StatefulWidget {
  @override
  _OutletPageState createState() => _OutletPageState();
}

class _OutletPageState extends State<OutletPage> {
  OutletFlutterResponse? outletData;
  bool isLoading = true;

  @override
  void initState() {
    super.initState();
    loadOutlets();
  }

  Future<void> loadOutlets() async {
    try {
      final data = await OutletService().getOutletsForFlutter();
      setState(() {
        outletData = data;
        isLoading = false;
      });
    } catch (e) {
      setState(() {
        isLoading = false;
      });
      // Handle error
    }
  }

  @override
  Widget build(BuildContext context) {
    if (isLoading) {
      return Center(child: CircularProgressIndicator());
    }

    if (outletData?.showManageButton == true) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Text('Outlet belum dibuat'),
            SizedBox(height: 16),
            ElevatedButton(
              onPressed: () {
                // Navigate to create outlet page
              },
              child: Text('Manage Outlet'),
            ),
          ],
        ),
      );
    }

    return ListView.builder(
      itemCount: outletData?.outlets.length ?? 0,
      itemBuilder: (context, index) {
        final outlet = outletData!.outlets[index];
        return ListTile(
          title: Text(outlet.name),
          subtitle: Text(outlet.address),
          trailing: outlet.canManage
            ? Icon(Icons.settings)
            : Icon(Icons.work),
          onTap: () {
            // Navigate to outlet detail
          },
        );
      },
    );
  }
}
```

## Notes

-   Endpoint ini memberikan data minimal yang dibutuhkan Flutter untuk UI
-   `show_manage_button` otomatis `true` jika tidak ada outlet
-   `can_manage` adalah `true` hanya untuk role "owner"
-   Data sudah dioptimasi untuk mengurangi bandwidth dan meningkatkan performa Flutter
