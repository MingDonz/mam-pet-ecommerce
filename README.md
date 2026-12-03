# Măm Pet — Quản lý bán hàng mini

Ứng dụng phục vụ đồ án môn học, mô phỏng hoạt động bán hàng cho cửa hàng thú cưng. Web Admin dùng React trên Next.js, kết nối REST API Laravel và MySQL để quản lý danh mục, sản phẩm, tồn kho và đơn hàng.

[Repository GitHub](https://github.com/MingDonz/mam-pet-ecommerce)

## 1. Trạng thái dự án

| Thành phần | Trạng thái |
| --- | --- |
| Web Admin React/Next.js | Đã triển khai |
| Laravel API, Sanctum và MySQL | Đã tích hợp với web Admin |
| App React Native dành cho khách hàng | Giai đoạn phát triển tiếp theo |

## 2. Công nghệ

| Thành phần | Công nghệ trong mã nguồn |
| --- | --- |
| Web Admin | React 19.3, Next.js 16.4, Tailwind CSS 4 |
| Gọi API | Axios, Bearer token |
| Giao diện | Radix Dialog, Lucide React, Sonner |
| Backend | Laravel 12, PHP 8.2+, Laravel Sanctum 4 |
| Database | MySQL |
| Kiểm thử backend | PHPUnit, SQLite trong bộ nhớ |
| Kiểm tra mã | ESLint, Laravel Pint |

## 3. Chức năng đã triển khai

### Đăng nhập và phân quyền

- Đăng nhập bằng email, mật khẩu và nhận token Sanctum.
- Web Admin dành cho tài khoản có role `admin` hoặc `staff`.
- Hai role này cùng có quyền vận hành nhóm API quản lý bán hàng.
- Đăng ký công khai tạo tài khoản `customer`.
- Token web lưu trong `sessionStorage`. Khi tải lại trang, ứng dụng xác minh tài khoản qua `/api/user`.
- Đăng xuất thu hồi token đang sử dụng.

### Dashboard

- Tổng doanh thu từ đơn đã thanh toán.
- Tổng số đơn và số đơn đang chờ xử lý.
- Số sản phẩm đang bán có tồn kho từ 0 đến 5.
- Biểu đồ doanh thu 7 ngày theo ngày tạo đơn.
- Top 5 sản phẩm bán chạy từ đơn đã thanh toán.
- Bảng cảnh báo tồn kho thấp.

### Danh mục và sản phẩm

- Thêm, xem, chỉnh sửa và xóa danh mục.
- Thêm, xem, chỉnh sửa sản phẩm với tên, SKU, danh mục, giá, tồn kho và trạng thái bán.
- Tìm sản phẩm theo tên/SKU, lọc danh mục/trạng thái và phân trang.
- Hiển thị ảnh thu nhỏ cạnh tên sản phẩm.
- Chọn ảnh từ máy và xem trước trong form thêm/sửa.
- Hỗ trợ JPG, PNG, WebP, tối đa 5 MB. Form hiển thị tên file cùng nút **Đổi ảnh**.
- Thông báo validation tiếng Việt, loading skeleton, trạng thái rỗng, toast và hộp xác nhận.
- Sidebar thu gọn trên màn hình hẹp.

### Xóa mềm, khôi phục và xóa vĩnh viễn

- Xóa mềm ghi `deleted_at` và đưa sản phẩm vào trang **Sản phẩm đã xóa**.
- Trang này có ảnh, tên, SKU, danh mục, giá, tồn kho, ngày xóa, tìm kiếm và phân trang.
- Khôi phục đưa sản phẩm trở lại danh sách cùng dữ liệu trước khi xóa.
- Danh mục và thương hiệu của sản phẩm phải tồn tại trước khi khôi phục.
- Xóa vĩnh viễn yêu cầu xác nhận và chỉ áp dụng cho sản phẩm đã xóa mềm.
- Sản phẩm đã có đơn hàng bị chặn xóa mềm. Sản phẩm có chi tiết đơn hoặc lịch sử kho bị chặn xóa vĩnh viễn.
- SKU của sản phẩm trong thùng rác vẫn được giữ để khôi phục.

### Đơn hàng

- Chọn sản phẩm, nhập số lượng, tên khách hàng và số điện thoại.
- Tính tổng tiền khi thay đổi sản phẩm hoặc số lượng.
- Kiểm tra tồn kho và tự động trừ kho khi tạo đơn.
- Xem danh sách, lọc trạng thái, tìm tên khách hàng và xem chi tiết đơn.
- Ghi nhận thanh toán cho đơn chờ xử lý.
- Hủy đơn và hoàn lại tồn kho.

## 4. Luồng nghiệp vụ

### Tạo đơn

1. Backend kiểm tra thông tin khách và danh sách sản phẩm.
2. Trong DB transaction, khóa dòng sản phẩm theo thứ tự ID bằng `lockForUpdate`.
3. Kiểm tra sản phẩm còn bán và đủ tồn kho cho toàn bộ đơn.
4. Tính giá từ `products.price`, lưu đơn và chi tiết đơn, sau đó trừ kho.
5. Đơn mới mang trạng thái `pending`.

Thiếu hàng trả HTTP 422 và rollback toàn bộ thao tác. Giá và thành tiền được lưu trong chi tiết đơn, nên việc đổi giá sản phẩm sau đó không làm đổi tổng đơn cũ.

Web gửi `request_key` để gửi lại cùng yêu cầu khi mất phản hồi. Backend kiểm tra khóa này để tránh tạo thêm đơn và trừ kho hai lần.

### Thanh toán và hủy đơn

| Thao tác | Trạng thái trước | Kết quả |
| --- | --- | --- |
| Tạo đơn | — | `pending`, trừ kho |
| Ghi nhận thanh toán | `pending` | `paid`, được tính vào doanh thu |
| Hủy đơn | `pending` hoặc `paid` | `cancelled`, hoàn kho |
| Hủy lần nữa | `cancelled` | HTTP 409 |

Hủy đơn khóa đơn và các sản phẩm trong transaction, hoàn kho một lần. Đơn đã thanh toán bị hủy sẽ được loại khỏi doanh thu và top sản phẩm.

### Ràng buộc xóa dữ liệu

| Trường hợp | Kết quả |
| --- | --- |
| Xóa mềm sản phẩm đã có chi tiết đơn | HTTP 409, gợi ý chuyển sang ngừng bán |
| Xóa danh mục có sản phẩm hoặc danh mục con | HTTP 409 |
| Xóa vĩnh viễn sản phẩm có chi tiết đơn hoặc lịch sử kho | HTTP 409 |
| Xóa vĩnh viễn sản phẩm đang hoạt động | HTTP 404, cần xóa mềm trước |
| Khôi phục khi danh mục hoặc thương hiệu đã xóa | HTTP 409 |

## 5. Cấu trúc thư mục

```text
mam-pet-ecommerce/
├── backend/
│   ├── app/
│   │   ├── Http/Controllers/Api/
│   │   │   ├── AuthController.php
│   │   │   ├── Management/          # API dùng cho web Admin
│   │   │   └── Admin/               # API quản trị từ các phần trước
│   │   ├── Http/Middleware/
│   │   └── Models/
│   ├── database/
│   │   ├── data/                    # Ánh xạ ảnh, SKU và nguồn sản phẩm
│   │   ├── migrations/
│   │   └── seeders/
│   ├── lang/vi/
│   ├── public/products/
│   │   ├── mam-pet/                 # 12 ảnh mẫu đã đóng gói
│   │   └── uploads/                 # Ảnh người dùng tải lên
│   ├── routes/api.php
│   └── tests/Feature/
├── frontend/
│   ├── src/
│   │   ├── app/                     # Route và layout Next.js
│   │   ├── api/                     # Axios client, hook tải dữ liệu
│   │   ├── components/              # Thành phần dùng chung
│   │   └── features/sales/          # Các màn hình quản lý bán hàng
│   └── next.config.mjs
├── docs/ADMIN.md
└── README.md
```

Các màn hình nằm trong `frontend/src/features/sales/`. Route được khai báo tại `src/app/`, phù hợp với cấu trúc Next.js đang dùng.

## 6. Database hiện tại

Dự án tích hợp schema có sẵn trong repo. Các bảng chính phục vụ luồng bán hàng gồm

| Bảng | Dữ liệu chính |
| --- | --- |
| `users` | Tên, email, mật khẩu đã hash, role |
| `personal_access_tokens` | Token xác thực Sanctum |
| `category` | Danh mục, slug, danh mục cha, trạng thái, xóa mềm |
| `brands` | Thương hiệu, trạng thái, xóa mềm |
| `products` | Danh mục, thương hiệu, tên, SKU, giá, tồn kho, ảnh, trạng thái, xóa mềm |
| `orders` | Người tạo, khách hàng, `phone`, `total_price`, trạng thái, thời gian tạo, `request_key` |
| `orders_detail` | Sản phẩm, số lượng, đơn giá, giảm giá, thành tiền |
| `stocks` | Lịch sử kho từ các chức năng hiện có |

Quan hệ chính là danh mục/thương hiệu có nhiều sản phẩm, người dùng có nhiều đơn, đơn có nhiều chi tiết, và sản phẩm có thể xuất hiện trong nhiều chi tiết đơn.

Repo còn có các bảng nội dung và bảng hạ tầng Laravel từ các phần trước. Luồng bán hàng mới cập nhật trực tiếp `products.stock` trong transaction. Biểu đồ theo ngày dùng các đơn có `created_at`; đơn cũ thiếu thời gian tạo được hiển thị là **Dữ liệu cũ** trong danh sách.

## 7. Cài đặt lần đầu

### Yêu cầu

- PHP 8.2+ và Composer.
- PHP có các extension Laravel cần, gồm PDO MySQL và Fileinfo cho xử lý ảnh.
- Node.js 20.9+ theo yêu cầu của phiên bản Next.js trong repo, cùng npm.
- MySQL đang chạy. Có thể dùng MySQL trong XAMPP.
- SQLite extension cho bộ kiểm thử backend.

### Lấy mã nguồn

```powershell
git clone https://github.com/MingDonz/mam-pet-ecommerce.git
cd mam-pet-ecommerce
```

### Chuẩn bị MySQL

Tạo database bằng phpMyAdmin hoặc MySQL client

```sql
CREATE DATABASE IF NOT EXISTS thltw_minh_an_24g
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Backend Laravel

Trong terminal thứ nhất

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Lệnh sao chép `.env` và tạo APP_KEY dành cho lần thiết lập đầu tiên. Với bản đã cấu hình, dùng file `.env` hiện tại.

Điền thông tin kết nối trong `backend/.env` theo MySQL trên máy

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

Tiếp tục chạy

```powershell
php artisan migrate
php artisan db:seed --class=SalesDemoSeeder
php artisan serve --host=127.0.0.1 --port=8000
```

Backend chạy tại `http://127.0.0.1:8000`. Migration tạo bảng và bổ sung trường dữ liệu mới. Seeder tạo tài khoản, 3 danh mục và 12 sản phẩm mẫu kèm ảnh.

### Frontend web Admin

Mở terminal thứ hai từ thư mục gốc dự án

```powershell
cd frontend
npm ci
npm run dev -- --hostname 127.0.0.1 --port 3000
```

Mở web Admin tại `http://127.0.0.1:3000`.

Next.js chuyển tiếp `/api/*` đến Laravel và `/product-media/*` đến file ảnh tại backend. Khi backend chạy ở địa chỉ khác, tạo `frontend/.env.local`

```dotenv
API_URL=http://127.0.0.1:8000
```

Khởi động lại Next.js sau khi thay đổi cấu hình này.

### Khởi động lại những lần sau

Bật MySQL, sau đó chạy hai terminal

```powershell
# Terminal backend
cd backend
php artisan serve --host=127.0.0.1 --port=8000

# Terminal frontend, mở từ thư mục gốc dự án
cd frontend
npm run dev -- --hostname 127.0.0.1 --port 3000
```

## 8. Tài khoản và dữ liệu demo

| Email | Mật khẩu | Vai trò |
| --- | --- | --- |
| `admin@mampet.test` | `Demo12345!` | admin |
| `staff@mampet.test` | `Demo12345!` | staff |

Các tài khoản trên được tạo bằng `SalesDemoSeeder`, phục vụ môi trường học tập và demo.

| Danh mục mẫu | Số sản phẩm |
| --- | --- |
| Hạt khô | 4 |
| Pate | 4 |
| Phụ kiện thú cưng | 4 |

Seeder gồm các mức tồn kho thấp để thử dashboard. Khi database mới chưa có đơn đã thanh toán, doanh thu bằng 0 và dashboard hiển thị trạng thái tương ứng.

## 9. Ảnh sản phẩm

- 12 ảnh mẫu được lấy lại từ bộ demo Măm Shop, đóng gói tại `backend/public/products/mam-pet/`.
- Ánh xạ ảnh, SKU, tên sản phẩm và URL nguồn được ghi trong `backend/database/data/sales-product-images.json`.
- Nguồn gốc là Paddy và Pet Things, được đối chiếu trong bộ dữ liệu gốc ngày 06/11/2026.
- Ảnh thuộc các trang nguồn. Giá và dữ liệu tồn kho trong dự án phục vụ trải nghiệm demo.

Cập nhật lại ảnh cho các SKU mẫu đã tồn tại bằng

```powershell
cd backend
php artisan db:seed --class=SalesProductImagesSeeder
```

Ảnh do người dùng chọn được tải lên khi bấm **Lưu sản phẩm**. Backend lưu file dưới `public/products/uploads/{uuid}/` để tránh trùng tên. File mới được dọn nếu lưu sản phẩm thất bại. Mở sửa và lưu mà không chọn ảnh mới sẽ giữ ảnh hiện tại.

Thư mục `uploads/` được bỏ qua bởi Git. Khi chuyển dữ liệu sản phẩm sang máy khác, sao chép cả thư mục ảnh tải lên tương ứng.

## 10. Các trang web Admin

| Đường dẫn | Màn hình |
| --- | --- |
| `/` | Dashboard |
| `/login` | Đăng nhập |
| `/products` | Danh sách, thêm và sửa sản phẩm |
| `/deleted-products` | Sản phẩm đã xóa, khôi phục, xóa vĩnh viễn |
| `/categories` | Quản lý danh mục |
| `/orders` | Danh sách và chi tiết đơn |
| `/create-order` | Tạo đơn hàng |

Các trang quản trị hiển thị form đăng nhập khi chưa có phiên hợp lệ.

## 11. REST API

### Xác thực

| Phương thức | Endpoint | Quyền truy cập |
| --- | --- | --- |
| POST | `/api/login` | Công khai, giới hạn số lần gọi |
| POST | `/api/register` | Công khai, tạo role customer |
| POST | `/api/logout` | Token hợp lệ |
| GET | `/api/user` | Token hợp lệ |

### API web Admin

Nhóm `/api/management` yêu cầu Sanctum token và role `admin` hoặc `staff`. Client gửi header

```http
Authorization: Bearer <token>
Accept: application/json
```

| Phương thức | Endpoint | Chức năng |
| --- | --- | --- |
| GET | `/api/management/dashboard` | Thống kê và doanh thu 7 ngày |
| GET | `/api/management/products` | Danh sách phân trang |
| POST | `/api/management/products` | Thêm sản phẩm |
| GET | `/api/management/products/{id}` | Chi tiết sản phẩm |
| PUT | `/api/management/products/{id}` | Cập nhật sản phẩm |
| DELETE | `/api/management/products/{id}` | Xóa mềm |
| GET | `/api/management/products/trashed` | Danh sách đã xóa mềm |
| PATCH | `/api/management/products/{id}/restore` | Khôi phục |
| DELETE | `/api/management/products/{id}/force` | Xóa vĩnh viễn |
| GET/POST | `/api/management/categories` | Danh sách và thêm danh mục |
| GET/PUT/DELETE | `/api/management/categories/{id}` | Chi tiết, sửa và xóa danh mục |
| GET/POST | `/api/management/orders` | Danh sách và tạo đơn |
| GET | `/api/management/orders/{id}` | Chi tiết đơn |
| POST | `/api/management/orders/{id}/pay` | Ghi nhận thanh toán |
| POST | `/api/management/orders/{id}/cancel` | Hủy đơn và hoàn kho |

Các danh sách sản phẩm, đơn và thùng rác dùng `page`, mỗi trang 10 bản ghi. Sản phẩm hỗ trợ `search`, `category_id`, `status`; đơn hỗ trợ `search` theo tên khách và `status`; thùng rác hỗ trợ `search` theo tên/SKU.

Form tải ảnh gửi `multipart/form-data` với trường `image_file`. Khi sửa kèm file, frontend gửi POST đến endpoint sản phẩm và thêm `_method=PUT` để Laravel xử lý cập nhật.

### Catalog công khai và API từ các phần trước

Repo có các endpoint đọc catalog công khai gồm `GET /api/products`, `GET /api/categories`, `GET /api/categories/{slug}`, `GET /api/brands` và `GET /api/brands/{slug}`. Các API quản trị từ phần trước dùng prefix `/api/admin`.

Web Admin mới sử dụng nhóm `/api/management`. Khai báo route đầy đủ nằm trong [routes/api.php](backend/routes/api.php).

## 12. Kiểm thử và kiểm tra mã

Backend

```powershell
cd backend
php artisan test --compact
```

Frontend

```powershell
cd frontend
npm run lint
npm run build
```

Bộ kiểm thử backend dùng SQLite trong bộ nhớ theo `backend/phpunit.xml`. Các ca kiểm thử bao gồm xác thực, phân quyền, CRUD, validation tiếng Việt, tải ảnh, thiếu kho, rollback toàn bộ đơn, chống tạo đơn trùng, doanh thu, hoàn kho, xóa mềm, khôi phục và ràng buộc xóa vĩnh viễn.

Lần kiểm tra trước khi tổng hợp tài liệu có **22 kiểm thử Laravel với 156 assertions** đều qua, cùng lint và production build của frontend. Luồng tạo đơn, thanh toán, hủy đơn và thu hồi sản phẩm cũng đã được thử với MySQL.

Chạy bản web đã build bằng `npm run start -- --hostname 127.0.0.1 --port 3000` trong thư mục frontend, đồng thời giữ backend và MySQL hoạt động.

## 13. Kịch bản demo báo cáo

1. Đăng nhập Admin, giới thiệu sidebar, dashboard và cảnh báo tồn kho.
2. Vào **Sản phẩm**, tìm kiếm, lọc danh mục/trạng thái và phân trang.
3. Thêm một sản phẩm, chọn ảnh từ máy, xem trước, lưu và mở lại để kiểm tra.
4. Sửa tên, giá hoặc tồn kho của sản phẩm vừa tạo.
5. Xóa mềm sản phẩm đó, mở **Sản phẩm đã xóa**, tìm kiếm và khôi phục.
6. Xóa mềm lại một sản phẩm thử chưa có giao dịch, xác nhận xóa vĩnh viễn.
7. Vào **Tạo đơn hàng**, chọn sản phẩm, chỉnh số lượng và nhập thông tin khách.
8. Xác nhận đơn, xem chi tiết và kiểm tra tồn kho đã giảm.
9. Ghi nhận thanh toán, quay về dashboard xem doanh thu và top sản phẩm.
10. Hủy đơn, kiểm tra kho được hoàn và doanh thu cập nhật.
11. Thử xóa sản phẩm đã có đơn hàng để minh họa ràng buộc dữ liệu.

## 14. Xử lý lỗi khi chạy demo

| Hiện tượng | Cách kiểm tra |
| --- | --- |
| `Unknown database` | Tạo database và đối chiếu `DB_DATABASE` trong backend/.env |
| `Connection refused` khi gọi database | Bật MySQL, kiểm tra host và cổng |
| Frontend báo không kết nối máy chủ | Kiểm tra Laravel đang chạy và `API_URL` của frontend |
| HTTP 401 | Đăng nhập lại để cấp token mới |
| HTTP 403 | Dùng tài khoản có role admin/staff |
| HTTP 422 khi tạo đơn | Xem lỗi validation và kiểm tra tồn kho hiện tại |
| HTTP 409 khi xóa/khôi phục | Đọc thông báo về đơn hàng, lịch sử kho hoặc danh mục/thương hiệu |
| Ảnh tải lên không hiện | Kiểm tra file trong backend/public/products/uploads và đường dẫn proxy |
| Thay đổi cấu hình chưa có hiệu lực | Chạy `php artisan config:clear` nếu backend dùng config cache, khởi động lại frontend khi đổi API_URL |

## 15. Tài liệu bổ sung

[Hướng dẫn chi tiết web Admin và các quyết định triển khai](docs/ADMIN.md)
