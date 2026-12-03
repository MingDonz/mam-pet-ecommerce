# Web Admin Măm Pet

Bản quản trị dùng React trên Next.js trong `frontend/`, Tailwind CSS 4, Axios, Radix Dialog, Lucide và Sonner. Backend Laravel 12, Sanctum và MySQL ở `backend/`. Giao diện tiếng Việt, nền xám nhạt, màu chính indigo, sidebar thu gọn trên màn hình hẹp.

Đợt này triển khai web Admin trước theo phạm vi đã chốt. App React Native cho khách hàng là phần tiếp theo.

## Cấu trúc triển khai

```text
backend/
  app/Http/Controllers/Api/AuthController.php
  app/Http/Controllers/Api/Management/
  app/Http/Middleware/UseVietnamese.php
  database/migrations/2026_12_03_000001_add_sales_fields.php
  database/seeders/SalesDemoSeeder.php
  tests/Feature/ManagementSalesTest.php
frontend/
  src/app/                    # Route Next.js và layout
  src/features/sales/         # Login, Dashboard, Catalog, Orders, CreateOrder
  src/components/             # Sidebar, Topbar, Modal, DataTable, Badge, StatCard
  src/api/                    # Axios Bearer token và hook tải dữ liệu
```

Các màn hình chức năng đặt trong `features/sales` vì `src/pages` có ý nghĩa route tự động trong Next.js. Token quản trị lưu trong sessionStorage và được thu hồi khi đăng xuất. Reload trang sẽ kiểm tra phiên qua `/api/user`.

## Dữ liệu và API

Tích hợp vào schema hiện có của repo. Danh mục dùng bảng `category`, chi tiết đơn dùng `orders_detail`, đơn dùng `phone` và `total_price`. Migration bổ sung `products.sku`, `products.status`, thời gian tạo/cập nhật đơn và khóa chống gửi trùng. Những đơn cũ thiếu ngày tạo hiển thị “Dữ liệu cũ” và không được phân bổ vào biểu đồ theo ngày.

API của web Admin có prefix `/api/management` để phân biệt với API catalog hiện có. Tất cả endpoint trong nhóm này yêu cầu Bearer token và role `admin` hoặc `staff`.

| Phương thức | Endpoint | Chức năng |
| --- | --- | --- |
| POST | `/api/login`, `/api/register`, `/api/logout` | Đăng nhập, đăng ký khách hàng và đăng xuất |
| GET | `/api/user` | Lấy tài khoản đang đăng nhập |
| GET | `/api/management/dashboard` | Số liệu và doanh thu 7 ngày |
| GET/POST | `/api/management/products` | Danh sách phân trang và thêm sản phẩm |
| GET | `/api/management/products/trashed` | Danh sách sản phẩm đã xóa mềm, tìm tên/SKU và phân trang |
| PATCH | `/api/management/products/{id}/restore` | Khôi phục sản phẩm |
| DELETE | `/api/management/products/{id}/force` | Xóa vĩnh viễn sản phẩm đã xóa mềm |
| GET/PUT/DELETE | `/api/management/products/{id}` | Chi tiết, cập nhật và xóa sản phẩm |
| GET/POST | `/api/management/categories` | Danh sách và thêm danh mục |
| GET/PUT/DELETE | `/api/management/categories/{id}` | Chi tiết, cập nhật và xóa danh mục |
| GET/POST | `/api/management/orders` | Danh sách và tạo đơn |
| GET | `/api/management/orders/{id}` | Chi tiết đơn |
| POST | `/api/management/orders/{id}/pay` | Ghi nhận thanh toán cho đơn pending |
| POST | `/api/management/orders/{id}/cancel` | Hủy đơn và hoàn kho |

Đăng ký công khai luôn tạo role `customer`. Admin/staff demo được tạo qua seeder. Hai role quản trị hiện cùng có quyền vận hành các màn hình bán hàng mới.

Tạo đơn kiểm tra toàn bộ sản phẩm trong transaction và khóa dòng theo thứ tự ID. Thiếu hàng trả 422, không tạo đơn hay trừ kho một phần. Web gửi `request_key` để lần gửi lại cùng yêu cầu không tạo đơn trùng. Hủy đơn khóa đơn và sản phẩm, chỉ hoàn kho một lần. Đơn `paid` bị hủy sẽ được loại khỏi doanh thu. Sản phẩm đã có chi tiết đơn bị chặn xóa với 409. Danh mục có sản phẩm hoặc danh mục con cũng bị chặn xóa với 409.

Giá tính theo `products.price` lúc tạo đơn và được lưu trong chi tiết đơn, nên thay giá sản phẩm sau đó không làm đổi tổng đơn cũ. Doanh thu và top sản phẩm tính trên đơn `paid`. Cảnh báo kho lấy sản phẩm `active` có tồn từ 0 đến 5.

## Cài đặt và chạy

Cần PHP 8.2+, Composer, Node.js và MySQL đang chạy. Tạo database MySQL phù hợp và điền `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` trong `backend/.env` từ `.env.example`. Cấu hình có sẵn trên máy hiện dùng database `thltw_minh_an_24g`.

Trong terminal backend chạy lần đầu

```powershell
cd D:\Codex\THLTUD\pet-ecomerce\backend
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed --class=SalesDemoSeeder
php artisan serve --host=127.0.0.1 --port=8000
```

Chỉ tạo APP_KEY lần đầu khi chưa có khóa. Khi khởi động lại, chỉ cần bật MySQL và chạy `php artisan serve`.

Trong terminal frontend

```powershell
cd D:\Codex\THLTUD\pet-ecomerce\frontend
npm install
npm run dev -- --hostname 127.0.0.1 --port 3000
```

Mở `http://127.0.0.1:3000`. Next.js chuyển tiếp `/api/*` đến `http://127.0.0.1:8000/api/*`. Đổi địa chỉ backend qua `API_URL` trong `frontend/.env.local`, sau đó khởi động lại Next.js.

| Tài khoản demo | Mật khẩu | Vai trò |
| --- | --- | --- |
| `admin@mampet.test` | `Demo12345!` | admin |
| `staff@mampet.test` | `Demo12345!` | staff |

Seeder bổ sung 3 danh mục thú cưng và 12 sản phẩm để thử tìm kiếm, phân trang và cảnh báo kho. Tài khoản và số liệu này phục vụ demo. Biểu đồ lấy dữ liệu API thực tế, hiển thị trạng thái rỗng khi chưa có đơn đã thanh toán.

Ảnh của 12 sản phẩm mẫu được lấy lại từ `D:/CV/react-native-04092026/mamshop_app` và lưu cục bộ tại `backend/public/products/mam-pet/`. Mỗi danh mục có 4 ảnh đúng loại chó/mèo. File `backend/database/data/sales-product-images.json` ghi tên sản phẩm, SKU và liên kết nguồn Paddy/Pet Things của bộ ảnh gốc, đối chiếu ngày 06/11/2026. Ảnh thuộc các trang nguồn và được dùng cho demo. Chạy `php artisan db:seed --class=SalesProductImagesSeeder` để cập nhật ảnh cho các SKU mẫu đã có. Seeder chỉ thay tên placeholder tự sinh, giữ tên người dùng đã chỉnh sửa cùng giá và tồn kho hiện tại.

Trang `/deleted-products` có trong sidebar và nút Sản phẩm đã xóa tại trang sản phẩm. Xóa từ danh sách chuyển bản ghi vào thùng rác bằng `deleted_at`. Khôi phục giữ nguyên ảnh, SKU, giá, tồn kho và trạng thái bán, đồng thời yêu cầu danh mục và thương hiệu còn tồn tại. Xóa vĩnh viễn cần xác nhận và chỉ áp dụng cho sản phẩm đã xóa mềm, không có chi tiết đơn hay lịch sử kho. Sản phẩm có đơn hàng vẫn bị chặn xóa mềm theo quy tắc bán hàng đã chốt. Không cần chạy migration mới vì repo đã có cột `deleted_at` và model dùng `SoftDeletes`.

Form thêm/sửa sản phẩm hỗ trợ chọn file JPG, PNG hoặc WebP tối đa 5 MB và xem trước ảnh. Chỉ tên file hiển thị trong form. Khi lưu, ảnh được tải lên `backend/public/products/uploads/{uuid}/` để tránh trùng tên. File mới bị xóa nếu transaction lưu sản phẩm thất bại. Mở sửa rồi lưu mà không chọn ảnh mới sẽ giữ ảnh hiện tại.

## Kịch bản demo

1. Đăng nhập tài khoản admin, xem dashboard và cảnh báo tồn kho.
2. Vào Sản phẩm, lọc theo danh mục/trạng thái, thêm và sửa một sản phẩm.
3. Vào Tạo đơn, chọn sản phẩm, nhập tên khách và số điện thoại, thay đổi số lượng để xem tổng tiền.
4. Xác nhận tạo đơn rồi xem chi tiết ở Đơn hàng. Kho đã giảm.
5. Chọn Đã nhận thanh toán và xác nhận. Dashboard cập nhật doanh thu cùng top sản phẩm.
6. Hủy đơn và xác nhận. Kho được hoàn và doanh thu đã thanh toán giảm tương ứng.
7. Thử xóa sản phẩm đã thuộc đơn để xem thông báo chuyển sang ngừng bán.

## Kiểm tra

```powershell
cd backend
php artisan test --compact
cd ../frontend
npm run lint
npm run build
```

PHPUnit dùng SQLite trong bộ nhớ, tách khỏi database demo MySQL. Bộ kiểm thử bao gồm thiếu kho, hoàn kho một lần, doanh thu, chống tạo đơn trùng, phân quyền, CRUD và validation tiếng Việt. Đã thử luồng đăng nhập, tạo đơn, ghi nhận thanh toán và xem dashboard qua web với MySQL.
