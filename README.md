# Quản lý bán hàng mini

> Web Admin hiện đã triển khai bằng React trên Next.js, kết nối Laravel 12 và MySQL. Xem [hướng dẫn Admin](docs/ADMIN.md) để chạy, đăng nhập demo và xem API mới. Bản triển khai tích hợp schema hiện có của repo, dùng API quản trị bán hàng tại /api/management. Phần mô tả 5 bảng bên dưới là phác thảo ban đầu.

Đồ án demo — hệ thống quản lý bán hàng nhỏ bằng Laravel + ReactJS, mục đích qua môn báo cáo.

## Tính năng

- Đăng nhập / đăng ký (Laravel Sanctum)
- Quản lý danh mục, sản phẩm (CRUD)
- Tạo đơn hàng, tự động trừ tồn kho, hủy đơn hoàn kho
- Dashboard: doanh thu, đơn hàng, top sản phẩm, cảnh báo sắp hết hàng

## Công nghệ

- Backend: Laravel 11+, MySQL, Laravel Sanctum
- Frontend: React + Tailwind CSS, axios

## Cấu trúc

```
backend/  (Laravel API)
  database/migrations/        # 5 migration
  app/Models/                 # Category, Product, Order, OrderItem
  app/Http/Controllers/Api/   # Auth, Category, Product, Order, Dashboard
  routes/api.php
frontend/ (React + Vite)
  src/pages/                  # Login, Dashboard, Products, Orders, CreateOrder
  src/components/             # Sidebar, Topbar, StatCard, DataTable, Modal, Badge, Toast
  src/api/                    # axios client (gửi kèm Bearer token)
```

## Database (5 bảng)

- users: id, name, email, password, role (admin/staff)
- categories: id, name
- products: id, category_id, name, sku, price, stock, status
- orders: id, user_id, customer_name, customer_phone, total, status (pending/paid/cancelled)
- order_items: id, order_id, product_id, quantity, price, subtotal

Quan hệ: Category 1–n Product, Order 1–n OrderItem, Order n–1 User, Product 1–n OrderItem.

## API

| Method | Endpoint | Mô tả |
|---|---|---|
| POST | /api/register | Đăng ký |
| POST | /api/login | Đăng nhập, trả token |
| POST | /api/logout | Đăng xuất |
| GET/POST | /api/categories | Danh sách / thêm danh mục |
| GET/PUT/DELETE | /api/categories/{id} | Chi tiết / sửa / xóa danh mục |
| GET/POST | /api/products | Danh sách / thêm sản phẩm |
| GET/PUT/DELETE | /api/products/{id} | Chi tiết / sửa / xóa sản phẩm |
| GET/POST | /api/orders | Danh sách / tạo đơn |
| GET | /api/orders/{id} | Chi tiết đơn |
| POST | /api/orders/{id}/cancel | Hủy đơn (hoàn kho) |
| GET | /api/dashboard | Thống kê tổng quan |

Tất cả endpoint (trừ register/login) yêu cầu header `Authorization: Bearer <token>`.

## Cài đặt & chạy

### Backend (Laravel)

```bash
composer require laravel/sanctum
php artisan install:api   # Laravel 11+, tạo sẵn Sanctum
php artisan migrate
php artisan serve
```

### Frontend (React)

```bash
npm install
npm run dev
```

Đặt base URL của API trong axios client (mặc định `http://localhost:8000/api`).

## Code mẫu backend đã viết sẵn (02–03/12/2026)

Theo đúng phác thảo đã chốt: 5 bảng, API Laravel + Sanctum, 5 trang React.
Chỉ việc copy file vào project, không cần viết lại từ đầu.

### Copy file vào đâu

| Thư mục này | Copy vào project Laravel |
|---|---|
| `migrations/` (5 file) | `database/migrations/` |
| `app/Models/` (4 file) | `app/Models/` |
| `app/Http/Controllers/Api/` (5 file) | `app/Http/Controllers/Api/` |
| `routes/api.php` | `routes/api.php` (ghi đè hoặc ghép vào file hiện có) |

Bảng `users` đã có sẵn trong Laravel — chỉ thêm cột `role` bằng migration
`000005_add_role_to_users_table`. Nhớ thêm `'role'` vào `$fillable` của
`App\Models\User` (mặc định đã có `HasApiTokens` nếu dùng Sanctum).

React gọi API với header `Authorization: Bearer <token>` lấy từ `/api/login`.

### Logic chính đã có sẵn

- Tạo đơn chạy trong `DB::transaction`, khóa dòng sản phẩm (`lockForUpdate`)
  rồi mới trừ kho — hết hàng thì báo 422, không tạo đơn dở dang.
- Hủy đơn hoàn kho lại. Sản phẩm/danh mục đã có đơn thì không xóa được (409),
  chuyển sang `inactive` thay vì xóa.
- Dashboard: doanh thu đơn đã thanh toán, tổng số đơn, đơn chờ xử lý,
  top 5 sản phẩm bán chạy, sản phẩm sắp hết hàng (tồn ≤ 5).
