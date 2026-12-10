> Phần này ghi lại API và schema bán hàng cũ. Web quản trị hiện tại và cách chạy danh bạ shop được mô tả trong [README dự án](../README.md).

# Măm Pet — Backend Laravel

REST API cho hệ thống quản lý bán hàng Măm Pet, dùng Laravel 12, PHP 8.2+, Laravel Sanctum 4 và MySQL. Web Admin Laravel Blade tại `/admin` dùng chung nghiệp vụ backend để quản lý danh mục, sản phẩm, tồn kho và đơn hàng.

[Tổng quan dự án](../README.md) · [Hướng dẫn web Admin](../docs/ADMIN.md)

## Cài đặt

Các lệnh bên dưới chạy từ thư mục `backend/` bằng PowerShell. Cần Composer, PHP 8.2+ có PDO MySQL và Fileinfo, cùng MySQL đang hoạt động. Kiểm thử cần PDO SQLite.

### Thiết lập lần đầu

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Với bản đã có cấu hình, sử dụng `.env` và APP_KEY hiện tại.

Tạo database qua phpMyAdmin hoặc MySQL client

```sql
CREATE DATABASE IF NOT EXISTS thltw_minh_an_24g
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Cập nhật các giá trị tương ứng trong `.env`

```dotenv
APP_NAME="Mam Pet"
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=thltw_minh_an_24g
DB_USERNAME=root
DB_PASSWORD=
```

Điền tài khoản MySQL theo cấu hình trên máy, rồi chạy

```powershell
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=8000
```

API có địa chỉ gốc `http://127.0.0.1:8000/api`. Các lần mở lại chỉ cần bật MySQL và chạy `php artisan serve` với địa chỉ/cổng tương ứng.

## Tài khoản và dữ liệu demo

| Email | Mật khẩu | Role |
| --- | --- | --- |
| `admin@mampet.test` | `Demo12345!` | admin |
| `staff@mampet.test` | `Demo12345!` | staff |

`SalesDemoSeeder` tạo tài khoản, 3 danh mục và 12 sản phẩm mẫu, sau đó gọi `SalesProductImagesSeeder` để gắn ảnh. Dữ liệu này phục vụ demo học tập.

Bổ sung ảnh còn thiếu cho các SKU mẫu bằng

```powershell
php artisan db:seed --class=SalesProductImagesSeeder
```

## Cấu trúc mã nguồn

```text
app/
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php
│   │   ├── Management/
│   │   │   ├── CatalogController.php
│   │   │   ├── OrderController.php
│   │   │   └── DashboardController.php
│   │   └── Admin/
│   ├── Middleware/UseVietnamese.php
│   ├── Requests/
│   └── Resources/
├── Models/
└── Providers/AppServiceProvider.php
database/
├── data/sales-product-images.json
├── migrations/
└── seeders/
lang/vi/validation.php
public/products/
├── mam-pet/
└── uploads/
routes/api.php
tests/Feature/
```

`Api/Management` phục vụ web Admin hiện tại. Các controller catalog công khai và nhóm `Api/Admin` thuộc các phần đã có trong repo. `AppServiceProvider` khai báo quyền `manage-sales` cho admin/staff. Middleware `UseVietnamese` áp dụng thông báo validation tiếng Việt cho API.

## Database

| Bảng | Vai trò |
| --- | --- |
| `users`, `personal_access_tokens` | Tài khoản và token Sanctum |
| `category`, `brands` | Danh mục, thương hiệu, xóa mềm |
| `products` | Sản phẩm, SKU, giá, tồn kho, ảnh, trạng thái, deleted_at |
| `orders` | Khách hàng, người tạo, phone, total_price, trạng thái, thời gian và request_key |
| `orders_detail` | Sản phẩm trong đơn, số lượng, đơn giá và thành tiền |
| `stocks` | Lịch sử kho từ các chức năng hiện có |

Database giữ các bảng bán hàng và bảng hạ tầng Laravel như session, cache và queue. Luồng bán hàng mới cập nhật `products.stock` trong transaction. Dùng migration trong repo để đồng bộ schema.

## Xác thực

| Phương thức | Endpoint | Chức năng |
| --- | --- | --- |
| POST | `/api/login` | Đăng nhập, trả user và token |
| POST | `/api/register` | Đăng ký role customer |
| POST | `/api/logout` | Thu hồi token hiện tại |
| GET | `/api/user` | Lấy tài khoản của token |

Login nhận `email`, `password`. Register nhận `name`, `email`, `password`, `password_confirmation`, với mật khẩu tối thiểu 8 ký tự. Login/register có giới hạn số lần gọi.

Logout, lấy user và nhóm quản lý dùng header

```http
Authorization: Bearer <token>
Accept: application/json
```

Nhóm `/api/management` còn kiểm tra role admin/staff.

## API quản lý bán hàng

| Phương thức | Endpoint | Chức năng |
| --- | --- | --- |
| GET | `/api/management/dashboard` | Thống kê, biểu đồ và cảnh báo kho |
| GET/POST | `/api/management/products` | Danh sách và thêm sản phẩm |
| GET/PUT/DELETE | `/api/management/products/{id}` | Xem, sửa, xóa mềm |
| GET | `/api/management/products/trashed` | Sản phẩm đã xóa mềm |
| PATCH | `/api/management/products/{id}/restore` | Khôi phục |
| DELETE | `/api/management/products/{id}/force` | Xóa vĩnh viễn |
| GET/POST | `/api/management/categories` | Danh sách và thêm danh mục |
| GET/PUT/DELETE | `/api/management/categories/{id}` | Xem, sửa, xóa danh mục |
| GET/POST | `/api/management/orders` | Danh sách và tạo đơn |
| GET | `/api/management/orders/{id}` | Chi tiết đơn |
| POST | `/api/management/orders/{id}/pay` | Ghi nhận thanh toán |
| POST | `/api/management/orders/{id}/cancel` | Hủy và hoàn kho |

Danh sách sản phẩm, thùng rác và đơn dùng `page`, 10 bản ghi mỗi trang. Sản phẩm hỗ trợ `search` theo tên/SKU, `category_id`, `status`. Thùng rác hỗ trợ tìm tên/SKU. Đơn hỗ trợ `search` theo tên khách và `status`.

### Dữ liệu sản phẩm và ảnh

Các trường chính gồm `name`, `sku`, `category_id`, `price`, `stock` và `status` nhận `active` hoặc `inactive`.

Ảnh tải lên dùng trường `image_file`, định dạng JPG/PNG/WebP, tối đa 5 MB. Khi sửa kèm ảnh, client gửi POST dạng multipart đến `/api/management/products/{id}` với `_method=PUT`.

Ảnh nằm tại `public/products/uploads/{uuid}/`. Backend lưu đường dẫn trong trường `image`, còn giao diện hiển thị tên file. Lưu thất bại sẽ dọn file vừa tải. Cập nhật thiếu file mới giữ ảnh hiện tại.

Ảnh mẫu đã nằm trong `public/products/mam-pet/`. Nguồn ảnh và ánh xạ SKU được ghi tại `database/data/sales-product-images.json`. Ảnh tải lên được Git bỏ qua, nên khi chuyển database sang máy khác cần sao chép cả các file tương ứng.

### Ví dụ tạo đơn

```json
{
  "customer_name": "Khách demo",
  "customer_phone": "0901234567",
  "request_key": "9d513aae-540c-4ad9-9eba-ff8f834ef890",
  "items": [
    { "product_id": 1, "quantity": 2 }
  ]
}
```

Chọn ID và số lượng phù hợp với sản phẩm trong database. Backend lấy giá từ database để tính tổng. Web gửi cùng `request_key` khi cần thử lại yêu cầu chưa nhận được phản hồi.

## Quy tắc nghiệp vụ

- Tạo đơn chạy trong transaction, khóa người tạo và các dòng sản phẩm, kiểm tra toàn bộ tồn kho trước khi tạo đơn và trừ kho.
- Sản phẩm thiếu hàng, ngừng bán hoặc đã xóa trả 422. Toàn bộ đơn được rollback.
- Đơn mới là `pending`. Chỉ đơn pending được ghi nhận thanh toán thành `paid`.
- Hủy đơn pending/paid chuyển thành `cancelled`, hoàn kho một lần. Hủy lại trả 409.
- Doanh thu và top sản phẩm tính từ đơn paid. Biểu đồ 7 ngày dùng ngày tạo đơn.
- Cảnh báo kho lấy sản phẩm active có tồn từ 0 đến 5.
- Sản phẩm có chi tiết đơn bị chặn xóa mềm với 409.
- Xóa vĩnh viễn chỉ áp dụng cho sản phẩm đã xóa mềm, không có chi tiết đơn hay lịch sử kho.
- Khôi phục yêu cầu danh mục và thương hiệu còn tồn tại.
- Danh mục có sản phẩm hoặc danh mục con bị chặn xóa với 409.

## Migration và seeder

Chạy cài đặt hoặc cập nhật database bằng

```powershell
php artisan migrate --seed
```

Luồng seed mặc định gồm

| Seeder | Dữ liệu |
| --- | --- |
| UserSeeder | admin, staff và customer, mật khẩu demo Demo12345! |
| CategorySeeder | Hạt khô, Pate, Phụ kiện thú cưng |
| BrandSeeder | Thương hiệu Măm Pet |
| ProductSeeder | 12 sản phẩm theo SKU ổn định |
| SalesProductImagesSeeder | Gắn ảnh mẫu cho sản phẩm chưa có ảnh |
| SalesOrderSeeder | 3 đơn pending, paid, cancelled cùng chi tiết đơn |

Seeder chạy lại sẽ giữ giá, tồn kho, ảnh đã tải lên và sản phẩm đã xóa mềm. Các đơn mẫu chỉ tạo một lần và chỉ trừ kho ở lần tạo đó. `SalesDemoSeeder` có thể chạy riêng khi chỉ cần tài khoản và catalog, còn `DatabaseSeeder` bổ sung cả đơn mẫu.

7 migration của posts, posts_category, banner, menus, pages, contacts và promotions đã được chuyển sang `database/legacy-migrations/`. Laravel chỉ chạy migration trong `database/migrations/` theo luồng mặc định. Các migration bổ sung cột của danh mục, thương hiệu, sản phẩm và đơn vẫn được giữ để cập nhật database đang dùng.

Migration `2026_12_03_000002_remove_unused_content_tables` gỡ các bảng nội dung rỗng trên database cũ. Nó kiểm tra tất cả các bảng trước khi gỡ và dừng nếu bất kỳ bảng nào còn dữ liệu để người quản trị sao lưu và xử lý. Khi rollback migration này, schema cũ được dựng lại từ bản lưu nếu lịch sử database cho biết module đó từng được cài.

Để rollback các batch lịch sử có migration đã chuyển thư mục, cung cấp cả hai đường dẫn

```powershell
php artisan migrate:rollback --path=database/migrations --path=database/legacy-migrations
```

Dữ liệu điện thoại và nội dung của bộ test cũ đã được tách vào `tests/Fixtures/CatalogFixtureSeeder.php`. Seeder mặc định chỉ phục vụ cửa hàng thú cưng.

## Kiểm thử

```powershell
php artisan test --compact
```

PHPUnit dùng SQLite trong bộ nhớ theo `phpunit.xml`. Các bài kiểm thử bao phủ API hiện có cùng xác thực, CRUD, tải ảnh, transaction tồn kho, gửi lại đơn, thanh toán, hủy, xóa mềm, khôi phục và xóa vĩnh viễn.

Kết quả gần nhất trước khi tổng hợp tài liệu là **26 bài kiểm thử với 199 assertions** đều qua. Các luồng bán hàng và thu hồi sản phẩm cũng đã được thử với MySQL.

## Xử lý lỗi

| Hiện tượng | Kiểm tra |
| --- | --- |
| Unknown database | Tạo database, đối chiếu DB_DATABASE |
| Connection refused | Bật MySQL, kiểm tra host/cổng |
| HTTP 401 | Token thiếu hoặc không hợp lệ |
| HTTP 403 | Role chưa có quyền manage-sales |
| HTTP 422 | Đọc errors theo từng trường |
| HTTP 409 | Kiểm tra ràng buộc đơn, kho, danh mục hoặc thương hiệu |
| Upload ảnh thất bại | Định dạng/dung lượng ảnh và quyền ghi public/products/uploads |
| Cấu hình cũ còn hiệu lực | Chạy `php artisan config:clear` |
