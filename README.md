# Flexicell API

**Pure JSON REST API backend** for the Flexicell phone retail system.  
No Blade views, no admin UI, no storefront HTML — only API endpoints for clients (Vue SPA, mobile, etc.).

Architecture follows **inventory_POS_api**:

- `Controller → Service → Repository → Model`
- Laravel Sanctum token auth
- Spatie permissions
- `ApiResponse` JSON envelope

## Requirements

- PHP 8.2+
- MySQL
- Composer

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed   # optional, fresh install
php artisan serve
```

- API base: `http://localhost:8000/api`
- Swagger UI: `http://localhost:8000/api/documentation`
- Health: `GET /api/health`

## Authentication

```http
POST /api/login
Content-Type: application/json

{ "email": "admin@example.com", "password": "secret" }
```

Response token is **base64-encoded**. Decode before use:

```javascript
const token = atob(response.data.data.token);
// Authorization: Bearer <token>
```

## API modules (all JSON)

| Module | Path prefix |
|--------|-------------|
| Auth & profile | `/login`, `/register`, `/profile`, … |
| Dashboard | `/dashboard` |
| Catalog | `/brands`, `/categories`, `/phone-models`, `/products`, `/devices` |
| People | `/customers`, `/suppliers`, `/users`, `/roles` |
| Procurement | `/supplier-purchases` |
| Sales | `/orders`, `/installments`, `/warranty-details` |
| POS | `/direct-sale`, `/trade-in-sale` |
| CMS | `/admin/blogs` |
| Telegram | `/telegram/*` |
| Public data (no auth) | `/public/*` — catalog, blogs, warranty, contact |

Full route list: [docs/api-endpoints.md](docs/api-endpoints.md)

## Adding endpoints

```bash
php artisan make:repository Product/ProductRepository cruda
php artisan make:service Product/ProductService cruda
```

Register bindings in `app/Providers/RepositoryAndServiceProvider.php`.

## Project split

| flexicell_api (this repo) | flexicell_web (Vue) |
|---------------------------|---------------------|
| JSON API only | UI, routing, forms |
| Models, migrations, services | Axios client |
| Sanctum tokens | Token storage |
# flexicell_api


composer require --dev laravel-uml/uml
