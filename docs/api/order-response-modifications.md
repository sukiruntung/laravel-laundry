# Order API Response Modifications

## Overview

Order API responses have been modified to include detailed customer information for WhatsApp notification purposes.

## Modified Endpoints

### 1. Get Order Details

```
GET /api/v1/outlets/{outlet}/orders/{order}
```

### 2. List Orders

```
GET /api/v1/outlets/{outlet}/orders
```

### 3. Create Order

```
POST /api/v1/outlets/{outlet}/orders
```

### 4. Update Order Status

```
POST /api/v1/outlets/{outlet}/orders/{order}/status
```

### 5. Process Payment

```
POST /api/v1/outlets/{outlet}/orders/{order}/pay
```

### 6. Order Pickup

```
POST /api/v1/outlets/{outlet}/orders/{order}/pickup
```

## New Endpoint

### 7. Get Order Status History

```
GET /api/v1/outlets/{outlet}/orders/{order}/history
```

## Modified Response Structure

### Order Response (All Order Endpoints)

```json
{
    "success": true,
    "message": "Success message",
    "data": {
        "id": 1,
        "outlet_id": 1,
        "customer_id": 123,
        "customer": {
            "id": 123,
            "name": "John Doe",
            "phone": "081234567890",
            "email": "john.doe@example.com",
            "address": "Jl. Contoh No. 123, Jakarta"
        },
        "invoice_no": "JL-2509290001",
        "status": "PROSES",
        "payment_status": "UNPAID",
        "payment_method_id": null,
        "perfume_id": null,
        "discount_id": null,
        "discount_value_snapshot": "0.00",
        "subtotal": "50000.00",
        "total": "50000.00",
        "notes": "Cuci cepat",
        "checkin_at": "2025-09-29T10:00:00.000000Z",
        "eta_at": "2025-09-30T10:00:00.000000Z",
        "finished_at": null,
        "canceled_at": null,
        "collected_at": null,
        "items": [
            {
                "id": 1,
                "service_variant_id": 1,
                "name": "Cuci Kering Reguler",
                "unit": "kg",
                "qty": "5.00",
                "price_per_unit_snapshot": "10000.00",
                "line_total": "50000.00",
                "note": null
            }
        ]
    },
    "errors": null,
    "meta": null
}
```

### Order Status History Response

```json
{
    "success": true,
    "message": "Riwayat status pesanan berhasil diambil",
    "data": [
        {
            "id": 1,
            "order_id": 1,
            "from_status": "ANTRIAN",
            "to_status": "PROSES",
            "by_user_id": 1,
            "notes": "Pesanan mulai diproses",
            "changed_at": "2025-09-29T10:30:00.000000Z",
            "created_at": "2025-09-29T10:30:00.000000Z",
            "updated_at": "2025-09-29T10:30:00.000000Z",
            "order": {
                "id": 1,
                "invoice_no": "JL-2509290001",
                "status": "PROSES",
                "payment_status": "UNPAID",
                "total": "50000.00",
                "checkin_at": "2025-09-29T10:00:00.000000Z",
                "eta_at": "2025-09-30T10:00:00.000000Z",
                "customer": {
                    "id": 123,
                    "name": "John Doe",
                    "phone": "081234567890",
                    "email": "john.doe@example.com",
                    "address": "Jl. Contoh No. 123, Jakarta"
                }
            },
            "by_user": {
                "id": 1,
                "name": "Admin User",
                "email": "admin@example.com"
            }
        }
    ],
    "errors": null,
    "meta": null
}
```

## Customer Information Fields

All order responses now include detailed customer information:

| Field              | Type    | Description                          |
| ------------------ | ------- | ------------------------------------ |
| `customer.id`      | integer | Unique customer ID                   |
| `customer.name`    | string  | Customer full name                   |
| `customer.phone`   | string  | Customer phone number (for WhatsApp) |
| `customer.email`   | string  | Customer email address               |
| `customer.address` | string  | Customer full address                |

## WhatsApp Integration Usage

The customer phone number can be directly used for WhatsApp notifications:

```javascript
// Example: Send WhatsApp notification
const sendWhatsAppNotification = (orderData) => {
    const customerPhone = orderData.customer.phone;
    const customerName = orderData.customer.name;
    const orderInvoice = orderData.invoice_no;
    const orderStatus = orderData.status;

    const message = `Halo ${customerName}, pesanan ${orderInvoice} sudah ${orderStatus}`;

    // Send WhatsApp message using customerPhone
    whatsappAPI.send(customerPhone, message);
};
```

## cURL Examples

### Get Order with Customer Info

```bash
curl -X GET "https://your-domain.com/api/v1/outlets/1/orders/123" \
  -H "Authorization: Bearer your_token_here" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json"
```

### Get Order Status History

```bash
curl -X GET "https://your-domain.com/api/v1/outlets/1/orders/123/history" \
  -H "Authorization: Bearer your_token_here" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json"
```

## Notes

1. **Backward Compatibility**: All existing fields remain unchanged
2. **Performance**: Customer data is loaded efficiently using Eloquent relationships
3. **Security**: Customer information is only included when the customer relationship is loaded
4. **WhatsApp Ready**: Phone numbers are formatted and ready for WhatsApp integration
5. **History Tracking**: Complete order status change history with customer information for notifications
