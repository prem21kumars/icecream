# Mountain Enterprises Ice Cream BMS – REST API Documentation

**Application:** Mountain Enterprises (Chillmount) Business Management System  
**Backend:** PHP 8.2+ with PDO MySQL  
**Base URL:** `http://localhost:8000/api` (or `/icecream/backend/api` on Apache)  
**Data Format:** JSON (`application/json; charset=UTF-8`)

---

## Standard Response Structure

All responses conform to a unified JSON format:

```json
{
  "success": true,
  "message": "Operation completed successfully",
  "data": {}
}
```

Error responses:

```json
{
  "success": false,
  "message": "Detailed error message",
  "data": null
}
```

---

## 1. Authentication (`/api/auth`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `POST` | `/api/auth/login` | Authenticate user with email and password |
| `GET` | `/api/auth/me` | Get currently authenticated user details |

### Request: `POST /api/auth/login`
```json
{
  "email": "admin@mountainenterprises.com",
  "password": "password123"
}
```

---

## 2. Customer Management (`/api/customers`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/customers` | List all customers (optional: `?status=ACTIVE`) |
| `GET` | `/api/customers/{id}` | Get customer details by ID |
| `POST` | `/api/customers` | Create a new customer |
| `PUT` | `/api/customers/{id}` | Update existing customer |
| `DELETE` | `/api/customers/{id}` | Delete a customer |

### Request: `POST /api/customers`
```json
{
  "name": "Veera Agencies",
  "contactPerson": "Ramesh Kumar",
  "phone": "+91 94440 12345",
  "email": "veera.agencies@gmail.com",
  "address": "No.5, Surapet main road, kathirvedu, kolathur, Chennai - 600 099",
  "gstStatus": "REGISTERED",
  "gstin": "33AHZPD6371R3ZD",
  "billingAddress": "No.5, Surapet main road, kathirvedu, kolathur, Chennai - 600 099",
  "shippingAddress": "No.5, Surapet main road, kathirvedu, kolathur, Chennai - 600 099",
  "creditLimit": 150000.00,
  "paymentTerms": "NET_30"
}
```

---

## 3. Vendor / Supplier Management (`/api/vendors` or `/api/suppliers`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/vendors` | List all suppliers (optional: `?status=ACTIVE`) |
| `GET` | `/api/vendors/{id}` | Get vendor details by ID |
| `POST` | `/api/vendors` | Add a new vendor |
| `PUT` | `/api/vendors/{id}` | Update vendor details |
| `DELETE` | `/api/vendors/{id}` | Delete vendor |

---

## 4. Master Data (`/api/...`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/raw-materials` | List raw materials with current stock |
| `POST` | `/api/raw-materials` | Create or update raw material |
| `DELETE` | `/api/raw-materials/{id}` | Delete raw material |
| `GET` | `/api/finished-products` | List finished goods with current stock |
| `POST` | `/api/finished-products` | Create or update finished product |
| `DELETE` | `/api/finished-products/{id}` | Delete finished product |
| `GET` | `/api/flavors` | List flavor ingredients and essences |
| `POST` | `/api/flavors` | Save flavor ingredient |
| `GET` | `/api/uom` | List units of measurement |
| `POST` | `/api/uom` | Save unit of measurement |
| `GET` | `/api/locations` | List cold storage and warehouse locations |
| `GET` | `/api/recipes` | List standard production recipes with ingredients |
| `POST` | `/api/recipes` | Save recipe |

---

## 5. Purchasing & Goods Receipts (`/api/purchases/...`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/purchases/quotations` | List vendor quotations |
| `POST` | `/api/purchases/quotations` | Create vendor quotation |
| `GET` | `/api/purchases/rate-histories` | List material rate variation histories |
| `POST` | `/api/purchases/rate-histories` | Record material price change |
| `GET` | `/api/purchases/orders` | List purchase orders |
| `GET` | `/api/purchases/orders/{id}` | Get PO by ID with line items |
| `POST` | `/api/purchases/orders` | Create purchase order |
| `PUT` | `/api/purchases/orders/{id}` | Update PO status (`ORDERED`, `RECEIVED`, etc.) |
| `GET` | `/api/purchases/goods-receipts` | List Goods Receipts (GRN) |
| `POST` | `/api/purchases/goods-receipts` | Record GRN receipt (auto-increments raw stock) |

---

## 6. Inventory & Stock Control (`/api/inventory/...`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/inventory/transactions` | Query full inventory audit ledger |
| `POST` | `/api/inventory/transactions` | Manual transaction record |
| `GET` | `/api/inventory/adjustments` | List stock adjustments |
| `POST` | `/api/inventory/adjustments` | Record stock adjustment (auto-updates stock) |
| `GET` | `/api/inventory/low-stock` | Get low stock warning alerts |
| `GET` | `/api/inventory/valuation` | Calculate real-time inventory balance valuation |

---

## 7. Production & Aging (`/api/production`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/production` | List batches (`?stage=AGING`, etc.) |
| `GET` | `/api/production/{id}` | Get batch details with consumed materials |
| `POST` | `/api/production` | Create batch (deducts raw material stock) |
| `POST` | `/api/production/{id}?action=update-stage` | Advance batch stage (`AGED`, etc.) |
| `POST` | `/api/production/{id}?action=allocate-flavors` | Allocate flavors and produce finished stock |

---

## 8. Sales & Delivery Challans (`/api/sales/...`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/sales/orders` | List sales orders |
| `GET` | `/api/sales/orders/{id}` | Get sales order with line items |
| `POST` | `/api/sales/orders` | Create sales order |
| `PUT` | `/api/sales/orders/{id}` | Update order status |
| `DELETE` | `/api/sales/orders/{id}` | Delete sales order |
| `GET` | `/api/sales/challans` | List delivery challans |
| `GET` | `/api/sales/challans/{id}` | Get delivery challan details |
| `POST` | `/api/sales/challans` | Generate DC (deducts finished goods inventory) |

---

## 9. Invoices (`/api/invoices`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/invoices` | List invoices (`?status=UNPAID`, `?customerId=...`) |
| `GET` | `/api/invoices/{id}` | Get invoice with line items (includes `ME/INV/26-27/0340`) |
| `POST` | `/api/invoices` | Generate new GST or Non-GST invoice |
| `PUT` | `/api/invoices/{id}` | Edit current invoice without altering payment status |
| `DELETE` | `/api/invoices/{id}` | Delete invoice and line items |

---

## 10. Customer Payments (`/api/payments`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/payments` | List customer payment receipts |
| `GET` | `/api/payments/{id}` | Get payment allocation breakdown |
| `POST` | `/api/payments` | Record payment & auto-adjust invoice balances |
| `GET` | `/api/payments?action=ledger&customerId={id}` | Customer debit/credit statement ledger |

---

## 11. Customer Job Works (`/api/job-works`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/job-works` | List job work receipts |
| `POST` | `/api/job-works` | Record incoming customer dairy cream/mix |
| `POST` | `/api/job-works/{id}?action=record-processing` | Record pasteurizing/homogenizing processing |

---

## 12. Settings & System (`/api/settings/...`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/settings/company` | Get Mountain enterprises company profile & bank details |
| `POST` | `/api/settings/company` | Update company profile |
| `GET` | `/api/settings/users` | List users (`M. John Bosco`, `B. Jayaraman`) |
| `POST` | `/api/settings/users` | Create user |
| `GET` | `/api/settings/numbering` | List document numbering series (INV, PO, DC) |
| `GET` | `/api/settings/numbering/{type}` | Get next sequential document code |

---

## 13. Dashboard & Reports (`/api/dashboard` & `/api/reports`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/dashboard` | Aggregated executive KPIs (Revenue, Outstanding, Inventory, Batches, Monthly Sales, Top Flavors) |
| `GET` | `/api/reports/{type}` | Specialized report dataset (`invoices`, `customers`, `stock`, `production`, `payments`) |
