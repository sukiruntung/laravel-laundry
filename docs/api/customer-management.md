# Customer Management API Documentation

## Overview

The Customer Management API provides comprehensive functionality for managing customers within specific outlets in the Laravel Laundry Multi-Outlet system. All customer operations are scoped to a specific outlet, ensuring data isolation and security.

## Base URL

```
Development: http://localhost:8000/api/v1
Production: https://api.yourdomain.com/api/v1
```

## Authentication

All customer endpoints require authentication using Laravel Sanctum bearer tokens.

```http
Authorization: Bearer {your-token}
```

## Customer Endpoints

### 1. List Customers

Get a paginated list of customers for a specific outlet.

**Endpoint:** `GET /outlets/{outlet}/customers`

**Query Parameters:**

-   `per_page` (integer, optional): Number of items per page (default: 15)
-   `search` (string, optional): Search by name, phone, or email
-   `is_active` (boolean, optional): Filter by active status

**Example Request:**

```http
GET /api/v1/outlets/1/customers?search=john&is_active=true&per_page=10
Authorization: Bearer your-token-here
Accept: application/json
```

**Example Response:**

```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "outlet_id": 1,
            "name": "John Doe",
            "phone": "081234567890",
            "email": "john.doe@example.com",
            "address": "Jl. Merdeka No. 123, Jakarta",
            "is_active": true,
            "created_at": "2025-09-04T10:30:00.000000Z",
            "updated_at": "2025-09-04T10:30:00.000000Z"
        }
    ],
    "meta": {
        "pagination": {
            "current_page": 1,
            "last_page": 1,
            "per_page": 15,
            "total": 1
        }
    }
}
```

### 2. Create Customer

Create a new customer for a specific outlet.

**Endpoint:** `POST /outlets/{outlet}/customers`

**Request Body:**

```json
{
    "name": "John Doe",
    "phone": "081234567890",
    "email": "john.doe@example.com",
    "address": "Jl. Merdeka No. 123, Jakarta",
    "is_active": true
}
```

**Validation Rules:**

-   `name`: required, string, max 255 characters
-   `phone`: required, string, max 20 characters, unique per outlet
-   `email`: optional, valid email, max 255 characters, unique per outlet
-   `address`: optional, string, max 500 characters
-   `is_active`: boolean (default: true)

**Example Response (201 Created):**

```json
{
    "success": true,
    "message": "Customer created successfully",
    "data": {
        "id": 2,
        "outlet_id": 1,
        "name": "John Doe",
        "phone": "081234567890",
        "email": "john.doe@example.com",
        "address": "Jl. Merdeka No. 123, Jakarta",
        "is_active": true,
        "created_at": "2025-09-04T11:00:00.000000Z",
        "updated_at": "2025-09-04T11:00:00.000000Z"
    }
}
```

### 3. Get Customer Details

Get detailed information about a specific customer including recent orders.

**Endpoint:** `GET /outlets/{outlet}/customers/{customer}`

**Example Response:**

```json
{
    "success": true,
    "data": {
        "id": 1,
        "outlet_id": 1,
        "name": "John Doe",
        "phone": "081234567890",
        "email": "john.doe@example.com",
        "address": "Jl. Merdeka No. 123, Jakarta",
        "is_active": true,
        "created_at": "2025-09-04T10:30:00.000000Z",
        "updated_at": "2025-09-04T10:30:00.000000Z",
        "orders": [
            {
                "id": 1,
                "invoice_number": "JL-25090401",
                "status": "SELESAI",
                "total_price": 50000,
                "created_at": "2025-09-04T09:00:00.000000Z"
            }
        ]
    }
}
```

### 4. Update Customer

Update customer information.

**Endpoint:** `PUT /outlets/{outlet}/customers/{customer}`

**Request Body (all fields optional):**

```json
{
    "name": "John Doe Updated",
    "phone": "081234567890",
    "email": "john.doe.updated@example.com",
    "address": "Jl. Merdeka No. 456, Jakarta",
    "is_active": false
}
```

**Example Response:**

```json
{
    "success": true,
    "message": "Customer updated successfully",
    "data": {
        "id": 1,
        "outlet_id": 1,
        "name": "John Doe Updated",
        "phone": "081234567890",
        "email": "john.doe.updated@example.com",
        "address": "Jl. Merdeka No. 456, Jakarta",
        "is_active": false,
        "created_at": "2025-09-04T10:30:00.000000Z",
        "updated_at": "2025-09-04T11:30:00.000000Z"
    }
}
```

### 5. Delete Customer

Delete a customer. Only customers without orders can be deleted.

**Endpoint:** `DELETE /outlets/{outlet}/customers/{customer}`

**Example Response (200 OK):**

```json
{
    "success": true,
    "message": "Customer deleted successfully"
}
```

**Example Response (400 Bad Request) - Has Orders:**

```json
{
    "success": false,
    "message": "Cannot delete customer with existing orders. Set inactive instead."
}
```

### 6. Get Customer Orders

Get paginated list of orders for a specific customer.

**Endpoint:** `GET /outlets/{outlet}/customers/{customer}/orders`

**Query Parameters:**

-   `per_page` (integer, optional): Number of items per page (default: 15)
-   `status` (string, optional): Filter by order status (ANTRIAN, PROSES, SIAP_DIAMBIL, SELESAI)
-   `from_date` (date, optional): Filter orders from date (YYYY-MM-DD)
-   `to_date` (date, optional): Filter orders to date (YYYY-MM-DD)

**Example Request:**

```http
GET /api/v1/outlets/1/customers/1/orders?status=SELESAI&from_date=2025-01-01&to_date=2025-12-31
```

**Example Response:**

```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "invoice_number": "JL-25090401",
            "status": "SELESAI",
            "payment_status": "PAID",
            "total_price": 50000,
            "notes": "Handle with care",
            "created_at": "2025-09-04T09:00:00.000000Z",
            "items": [
                {
                    "id": 1,
                    "service_variant_id": 1,
                    "qty": 2,
                    "unit_price": 25000,
                    "total_price": 50000,
                    "variant": {
                        "id": 1,
                        "name": "Express Cuci Kering",
                        "price": 25000,
                        "unit": "KG"
                    }
                }
            ]
        }
    ],
    "meta": {
        "pagination": {
            "current_page": 1,
            "last_page": 1,
            "per_page": 15,
            "total": 1
        }
    }
}
```

## Error Responses

### Validation Error (422)

```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "name": ["The name field is required."],
        "phone": ["The phone has already been taken."],
        "email": ["The email must be a valid email address."]
    }
}
```

### Customer Not Found (404)

```json
{
    "success": false,
    "message": "Customer not found in this outlet"
}
```

### Unauthorized (401)

```json
{
    "message": "Unauthenticated."
}
```

## Business Rules

### Customer Uniqueness

-   Phone numbers must be unique within each outlet
-   Email addresses must be unique within each outlet
-   Same phone/email can exist across different outlets

### Customer Deletion

-   Customers with existing orders cannot be deleted
-   Use the `is_active` field to deactivate customers instead
-   Inactive customers are still visible but marked as inactive

### Search Functionality

-   Search works across name, phone, and email fields
-   Search is case-insensitive
-   Partial matches are supported

### Data Scoping

-   All customer operations are scoped to the specified outlet
-   Users can only access customers from outlets they have access to
-   Outlet membership validation is enforced via middleware

## Usage Examples

### Complete Customer Lifecycle

1. **Create a customer:**

```bash
curl -X POST "http://localhost:8000/api/v1/outlets/1/customers" \
  -H "Authorization: Bearer your-token" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Jane Smith",
    "phone": "089876543210",
    "email": "jane@example.com",
    "address": "Jl. Sudirman No. 789"
  }'
```

2. **Search customers:**

```bash
curl "http://localhost:8000/api/v1/outlets/1/customers?search=jane" \
  -H "Authorization: Bearer your-token"
```

3. **Update customer:**

```bash
curl -X PUT "http://localhost:8000/api/v1/outlets/1/customers/2" \
  -H "Authorization: Bearer your-token" \
  -H "Content-Type: application/json" \
  -d '{
    "address": "Jl. Sudirman No. 456, Updated Address"
  }'
```

4. **View customer orders:**

```bash
curl "http://localhost:8000/api/v1/outlets/1/customers/2/orders" \
  -H "Authorization: Bearer your-token"
```

5. **Deactivate customer:**

```bash
curl -X PUT "http://localhost:8000/api/v1/outlets/1/customers/2" \
  -H "Authorization: Bearer your-token" \
  -H "Content-Type: application/json" \
  -d '{"is_active": false}'
```

## Integration with Orders

When creating orders, the customer must exist and belong to the same outlet. The order creation endpoint accepts a `customer_id` parameter that references an existing customer.

For more information about order management, see the [Order API Documentation](./orders.md).

## Rate Limiting

All customer endpoints are subject to the standard API rate limits:

-   60 requests per minute for authenticated users
-   Rate limiting is applied per user, not per outlet

## Support

For technical support or questions about the Customer Management API, please refer to the main API documentation or contact the development team.
