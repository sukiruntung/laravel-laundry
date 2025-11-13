# Delete Service API

Menghapus layanan dari outlet. Service akan di-soft delete (mark as inactive) beserta semua variantnya.

## Endpoint

```
DELETE /api/v1/outlets/{outlet}/services/{service}
```

## Parameters

-   `outlet`: ID outlet (integer)
-   `service`: ID service yang akan dihapus (integer)

## Headers

```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

## Response Success (200)

```json
{
    "success": true,
    "message": "Layanan berhasil dihapus",
    "data": null,
    "errors": null,
    "meta": null
}
```

## Response Errors

### Service Not Found (404)

```json
{
    "success": false,
    "message": "Layanan tidak ditemukan",
    "data": null,
    "errors": null,
    "meta": null
}
```

### Unauthorized (401)

```json
{
    "message": "Unauthenticated."
}
```

### Forbidden (403)

```json
{
    "success": false,
    "message": "Forbidden",
    "data": null,
    "errors": null,
    "meta": null
}
```

### Bad Request (400)

```json
{
    "success": false,
    "message": "Gagal menghapus layanan: [error message]",
    "data": null,
    "errors": null,
    "meta": null
}
```

## Business Logic

1. **Soft Delete**: Service tidak dihapus permanen, hanya di-mark sebagai `is_active = false`
2. **Cascade Deactivation**: Semua variant yang aktif dari service ini juga akan di-mark sebagai `is_active = false`
3. **Authorization**: Hanya member outlet yang bisa menghapus service
4. **Validation**: Service harus milik outlet yang diminta

## cURL Example

```bash
curl -X DELETE "https://your-domain.com/api/v1/outlets/1/services/5" \
  -H "Authorization: Bearer your_token_here" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json"
```

## Notes

-   Service yang sudah dihapus tidak akan muncul di listing API
-   Variant yang terkait juga akan otomatis tidak aktif
-   Data service tetap ada di database untuk keperluan reporting
-   Operasi ini tidak bisa di-undo melalui API (perlu manual update database)

## Security

-   Memerlukan authentication token yang valid
-   User harus menjadi member dari outlet yang diminta
-   Service harus benar-benar milik outlet yang diminta (tidak bisa delete service outlet lain)
