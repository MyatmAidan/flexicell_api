# Flexicell API Endpoints

Pure JSON backend — no HTML/UI in this project.

Base URL: `/api`  
Auth: `Authorization: Bearer <token>` or `X-API-Token: <token>` (token from login is base64-encoded; decode with `atob()` before use)

## Public (no auth)

| Method | Path | Description |
|--------|------|-------------|
| GET | `/health` | Health check |
| POST | `/login` | Admin/staff login |
| POST | `/register` | Customer registration |
| POST | `/forgot-password` | Send reset link |
| POST | `/reset-password` | Reset password |
| GET | `/public/categories` | Category list |
| GET | `/public/products/scroll` | Paginated products |
| GET | `/public/products/search` | Product search |
| GET | `/public/products/{id}` | Product detail |
| GET | `/public/blogs/scroll` | Paginated blogs |
| GET | `/public/blogs` | Blog list |
| GET | `/public/blogs/{id}` | Blog detail |
| POST | `/public/warranty-check` | IMEI warranty lookup |
| POST | `/public/contact` | Contact form submission |

## Authenticated — Core

| Method | Path | Permission |
|--------|------|------------|
| POST | `/logout` | — |
| GET | `/user` | — |
| GET | `/dashboard` | `dashboard.view` |
| GET/POST | `/profile`, `/profile/photo`, `/profile/change-password` | — |

## Catalog & Inventory

| Resource | CRUD paths | Excel |
|----------|------------|-------|
| Brands | `/brands` | — |
| Categories | `/categories` | — |
| Phone models | `/phone-models` | export, template, import |
| Products | `/products` | export, template, import |
| Devices | `/devices` | export, template, import |

List query params: `search`, `sort_by`, `sort_dir`, `per_page`, `no-pagination=true`

## People & Admin

| Resource | Path |
|----------|------|
| Customers | `/customers` |
| Suppliers | `/suppliers` |
| Users | `/users` |
| User permissions | `/users/{id}/permissions` |
| Roles | `/roles` |
| Installment rates | `/installment-rates` |

## Procurement & Sales

| Method | Path | Description |
|--------|------|-------------|
| * | `/supplier-purchases` | PO CRUD |
| POST | `/supplier-purchases/{id}/receive` | Receive stock |
| GET | `/supplier-purchases/search-variants` | Variant autocomplete |
| GET | `/orders` | Order list |
| GET | `/orders/{id}` | Order detail |
| GET | `/orders/{id}/receipt` | Receipt JSON |
| GET | `/installments` | Installment list |
| POST | `/installments/payments/{id}/mark-paid` | Mark payment paid |
| GET | `/warranty-details` | Warranty records |

## POS

| Prefix | Endpoints |
|--------|-----------|
| `/direct-sale` | bootstrap, products, customers, devices, variant-stock, products/{id}/variants, checkout |
| `/trade-in-sale` | bootstrap, customers, checkout |

## Content & Telegram

| Path | Description |
|------|-------------|
| `/admin/blogs` | Blog CMS |
| `/telegram/status` | Telegram config check |
| `/telegram/notify/daily-sales` | Manual sales report |
| `/telegram/notify/daily-stock` | Manual stock report |

## Conventions

- Updates use `POST /{id}` (multipart-friendly)
- Bulk delete: `POST /{resource}/bulk-delete` with `{ "ids": [...] }`
- Responses: `{ success, message, data, meta? }`
