# Tìm shop thức ăn mèo gần bạn

Backend Laravel 12, API Sanctum và trang quản trị Blade. Trang quản trị dùng phiên đăng nhập Laravel.

## Chạy dự án

Trong `backend/`, cài Composer dependencies nếu cần, tạo `.env` từ `.env.example`, đặt `APP_KEY` và cấu hình database. Sau đó chạy:

```powershell
php artisan migrate
php artisan db:seed --class=ShopCategorySeeder
php artisan serve
```

Để tạo quản trị viên mới, đặt `SHOP_ADMIN_EMAIL` và `SHOP_ADMIN_PASSWORD` (ít nhất 12 ký tự) trong môi trường hoặc `.env`, rồi chạy `php artisan db:seed --class=AdminUserSeeder`. Seeder chỉ tạo tài khoản mới và giữ mật khẩu của admin đã có. Đăng nhập tại [trang quản trị](http://127.0.0.1:8000/admin/login).

## Quản trị và luồng duyệt

- `/admin` hiển thị thống kê shop và tài khoản.
- `/admin/shops` lọc trạng thái và cho phép duyệt, từ chối, tạm ẩn.
- `/admin/users` lọc vai trò và cho phép khóa, mở khóa. Khóa tài khoản thu hồi token và chặn phiên đang có khi truy cập thao tác được bảo vệ.
- Đăng ký công khai chỉ chấp nhận `shop` hoặc `customer`. Chủ shop chỉ sửa và xóa shop của mình. Shop mới luôn chờ duyệt.

## API danh bạ shop

Các route dưới đây ngoài đăng ký và đăng nhập dùng `Authorization: Bearer <token>`.

| Phương thức | Endpoint | Quyền |
| --- | --- | --- |
| POST | `/api/register`, `/api/login` | Công khai |
| GET | `/api/me` | Đã đăng nhập |
| POST | `/api/logout` | Đã đăng nhập |
| GET | `/api/my-shops` | Chủ shop |
| POST | `/api/shops` | Chủ shop |
| PUT, DELETE | `/api/shops/{id}` | Chủ shop sở hữu dữ liệu |
| GET | `/api/admin/dashboard`, `/api/admin/shops?status=pending`, `/api/admin/users?role=shop` | Admin |
| POST | `/api/admin/shops/{id}/approve`, `/reject`, `/suspend` | Admin |
| POST | `/api/admin/users/{id}/ban`, `/unban` | Admin |

## Dữ liệu

Migration bổ sung hồ sơ shop, ảnh, đánh giá và yêu thích. Mỗi tài khoản có tối đa một đánh giá và một mục yêu thích cho cùng shop. Danh mục dùng bảng `category` hiện có để giữ khóa ngoại của sản phẩm cũ. Sản phẩm cũ có `shop_id` rỗng. Tên thương hiệu dạng văn bản dùng cột `brand_name` để giữ quan hệ `brand` hiện có. API bán hàng cũ vẫn có trong mã nguồn.


Chạy kiểm thử trong `backend/` bằng `php artisan test`.

## Tìm shop và dữ liệu demo

Trong backend, chạy các lệnh sau nếu muốn dùng 6 shop mẫu quanh TP.HCM trong môi trường local:

```powershell
php artisan db:seed --class=ShopSeeder
php artisan storage:link
```

Chủ shop demo dùng shop@example.com với mật khẩu password, chỉ tạo trong môi trường local hoặc testing. Quản trị viên cấu hình riêng theo hướng dẫn ở trên.

- GET /api/shops/nearby?lat=10.775&lng=106.7&radius=5 nhận bán kính theo km và hỗ trợ open_now, category_id, min_rating, sort=rating.
- GET /api/shops/{id}, GET /api/shops/{id}/reviews và GET /api/google-shops/{placeId} là API công khai.
- Chủ shop quản lý sản phẩm tại GET/POST /api/my-shops/{id}/products và PUT/DELETE /api/products/{id}; tải ảnh qua POST /api/my-shops/{id}/images bằng trường image và xóa qua DELETE /api/shop-images/{id}.
- Người dùng đăng nhập đánh giá qua POST /api/shops/{id}/reviews, xóa đánh giá qua DELETE /api/reviews/{id}, xem yêu thích qua GET /api/favorites và bật/tắt qua POST /api/shops/{id}/favorite.
- Admin quản lý danh mục tại /admin/categories hoặc /api/admin/categories.

Giờ mở cửa của shop nội bộ dùng múi giờ Asia/Ho_Chi_Minh. Google Places mặc định tắt. Để bật, đặt GOOGLE_PLACES_ENABLED=true và GOOGLE_PLACES_API_KEY trong .env của backend rồi xóa cache cấu hình nếu đang dùng. Google Places có tính phí. API gần vị trí dùng dữ liệu shop nội bộ khi Google bị tắt hoặc tạm thời không phản hồi. Kết quả Google không được ghi vào database.

## App khách hàng

Xem [hướng dẫn chạy app React Native](mobile/README.md) để tìm shop bằng bản đồ, lọc shop đang mở và xem chi tiết.
