# Piovera Cosmatics — Laravel 12 Clean Layered Backend API

Complete REST API backend for **Piovera Cosmatics** built with **Laravel 12**, **PHP 8.2+**, and **Laravel Sanctum**, engineered with a strict **Clean Layered Architecture**.

---

## Architecture & Layer Structure

```text
backend/
├── app/
│   ├── Domain/                           # Layer 1 — Domain Rules, Types & Errors
│   │   ├── Enums/                        # UserRole, ProductStatus, OrderStatus, PaymentMethod, CouponType, ActivityEntity
│   │   └── Exceptions/                   # DomainException, ResourceNotFoundException, BusinessRuleException, InvalidCouponException, InsufficientStockException, InvalidOrderTransitionException, UnauthorizedActionException
│   │
│   ├── DTOs/                             # Immutable PHP 8.2 readonly Data Transfer Objects
│   │   ├── Auth/                         # LoginDTO
│   │   ├── Audit/                        # ActivityLogDTO
│   │   ├── Catalog/                      # CategoryDTO, ProductDTO, BundleDTO
│   │   ├── Content/                      # ReviewDTO, FaqDTO
│   │   ├── Marketing/                    # CouponDTO
│   │   ├── Orders/                       # CreateOrderDTO, OrderItemInputDTO, ConfirmDeliveryDTO
│   │   └── Settings/                     # PaymentSettingsDTO, ShippingSettingsDTO
│   │
│   ├── Repositories/                     # Layer 2 — Data Access Abstraction (Dependency Inversion)
│   │   ├── Contracts/                    # 12 Repository Interfaces
│   │   └── Eloquent/                     # 12 Eloquent Implementations (BaseRepository + specialized queries & locks)
│   │
│   ├── Services/                         # Layer 3 — Application / Business Logic Layer
│   │   ├── Analytics/                    # DashboardStatsService
│   │   ├── Audit/                        # ActivityLogService
│   │   ├── Auth/                         # AuthService (Sanctum tokens, role guards, password change)
│   │   ├── Catalog/                      # CategoryService, ProductService (atomic inventory), BundleService
│   │   ├── Content/                      # ReviewService, FaqService
│   │   ├── Marketing/                    # CouponService (validation + weighted Gift Box spin)
│   │   ├── Media/                        # MediaStorageService (multipart + base64 image handling)
│   │   ├── Orders/                       # OrderService (server-side pricing, workflow transitions, UTF-8 BOM CSV export)
│   │   └── Settings/                     # StoreSettingsService (Vodafone Cash, InstaPay, 24 Egypt governorates)
│   │
│   ├── Http/                             # Layer 4 — Presentation / HTTP Layer
│   │   ├── Controllers/Api/V1/
│   │   │   ├── Storefront/               # Public storefront controllers (thin, zero business logic)
│   │   │   └── Admin/                    # Protected Super Admin controllers (thin, zero business logic)
│   │   ├── Middleware/                   # ForceJsonResponse, EnsureAdminUser
│   │   ├── Requests/Api/V1/              # 24 FormRequest validators (Arabic errors + camelCase/snake_case normalization)
│   │   └── Resources/Api/V1/             # 10 API Resources matching Piovera React frontend contract
│   │
│   ├── Models/                           # 12 Eloquent Models with Enum casts & scopes
│   ├── Providers/                        # AppServiceProvider (rate limiters), RepositoryServiceProvider (DI bindings)
│   └── Support/                          # ApiResponse standardized JSON responder trait
│
├── database/
│   ├── migrations/                       # 11 domain migrations (+ Laravel/Sanctum tables)
│   └── seeders/                          # 11 seeders mirroring Piovera Go Smooth catalog, governorates & sample orders
├── routes/api.php                        # 62 versioned REST endpoints (/api/v1/...)
├── docs/piovera-postman-collection.json  # Ready-to-import Postman collection
└── tests/Feature/Api/V1/                 # Full automated PHPUnit test suite
```

---

## Quick Start

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve
```

API Base URL: `http://127.0.0.1:8000/api/v1`

### Switching to MySQL (XAMPP / Production)
Update `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=piovera_cosmatics
DB_USERNAME=root
DB_PASSWORD=
```
Then run:
```bash
php artisan migrate:fresh --seed
```

---

## Default Seeded Super Admin
- **Email:** `admin@piovera.com`
- **Password:** `Piovera@2026`

---

## API Endpoints Summary (`/api/v1`)

### Public Storefront (`/api/v1/store`)
| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/v1/health` | API health check |
| `GET` | `/api/v1/store/bootstrap` | Single-request storefront payload (categories, approved products, active bundles, reviews, FAQs, settings) |
| `GET` | `/api/v1/store/settings` | Payment info + active shipping zones + free shipping threshold |
| `GET` | `/api/v1/store/categories` | Visible categories ordered |
| `GET` | `/api/v1/store/products` | Approved products (supports `category`, `search`, `featured`, `in_stock`, `sort_by`, `sort_dir`, `per_page`) |
| `GET` | `/api/v1/store/products/{id\|code\|slug}` | Single approved product details |
| `GET` | `/api/v1/store/bundles` | Active routine bundles |
| `GET` | `/api/v1/store/bundles/{id\|code\|slug}` | Single active bundle details |
| `GET` | `/api/v1/store/reviews` | Approved customer reviews |
| `POST` | `/api/v1/store/reviews` | Submit customer review (pending moderation) |
| `GET` | `/api/v1/store/faqs` | Active FAQs |
| `POST` | `/api/v1/store/coupons/validate` | Validate promo code against subtotal |
| `POST` | `/api/v1/store/gift-box/unbox` | Weighted random Gift Box coupon reward (`GIFT10`/`15`/`20`/`25`) |
| `POST` | `/api/v1/store/orders` | Create order (server-side pricing, coupon, shipping, stock check, receipt upload via multipart OR base64) |
| `GET` | `/api/v1/store/orders/track?q=&status=` | Track orders by order code, phone, name, or governorate |
| `GET` | `/api/v1/store/orders/{id\|orderCode}` | Single order tracking details |
| `POST` | `/api/v1/store/orders/{id\|orderCode}/confirm-delivery` | Customer confirms delivery with rating & note |

### Admin Authentication (`/api/v1/admin/auth`)
| Method | Endpoint | Description |
| --- | --- | --- |
| `POST` | `/api/v1/admin/auth/login` | Admin login → returns Sanctum Bearer token |
| `GET` | `/api/v1/admin/auth/me` | Current authenticated admin profile |
| `POST` | `/api/v1/admin/auth/logout` | Revoke current Bearer token |
| `PUT` | `/api/v1/admin/auth/password` | Change admin password |

### Protected Admin Dashboard (`/api/v1/admin`, `Authorization: Bearer <token>`)
| Group | Endpoints |
| --- | --- |
| **Dashboard** | `GET /dashboard/overview` |
| **Categories** | `GET /categories`, `POST /categories`, `PUT /categories/reorder`, `PUT\|PATCH /categories/{id}`, `DELETE /categories/{id}` |
| **Products** | `GET /products`, `POST /products`, `GET /products/{id}`, `PUT\|PATCH /products/{id}`, `PATCH /products/{id}/price`, `PATCH /products/{id}/status`, `DELETE /products/{id}` |
| **Bundles** | `GET /bundles`, `POST /bundles`, `GET /bundles/{id}`, `PUT\|PATCH /bundles/{id}`, `DELETE /bundles/{id}` |
| **Orders** | `GET /orders`, `GET /orders/export` (UTF-8 BOM Excel CSV), `GET /orders/{id}`, `PATCH /orders/{id}/approve`, `PATCH /orders/{id}/ship`, `PATCH /orders/{id}/deliver`, `PATCH /orders/{id}/reject` |
| **Coupons** | `GET /coupons`, `POST /coupons`, `PUT\|PATCH /coupons/{id}`, `DELETE /coupons/{id}` |
| **Settings** | `GET /settings`, `PUT /settings/payment`, `PUT /settings/shipping` |
| **Reviews** | `GET /reviews`, `POST /reviews`, `PUT\|PATCH /reviews/{id}`, `DELETE /reviews/{id}` |
| **FAQs** | `GET /faqs`, `POST /faqs`, `PUT\|PATCH /faqs/{id}`, `DELETE /faqs/{id}` |
| **Audit Logs** | `GET /activity-logs?entity=&search=&per_page=` |

---

## Running Automated Tests

```bash
cd backend
php artisan test
```
