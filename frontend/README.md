# Măm Pet — Frontend web Admin

Web quản trị tiếng Việt dùng React 19.3 trên Next.js 16.4, Tailwind CSS 4, kết nối Laravel API trong thư mục `backend/`. Giao diện gồm sidebar, topbar, dashboard, bảng dữ liệu, modal và thông báo thao tác.

[Tổng quan dự án](../README.md) · [Hướng dẫn backend](../backend/README.md)

## Công nghệ

| Công cụ | Vai trò |
| --- | --- |
| React, Next.js App Router | Component và định tuyến |
| Tailwind CSS 4, globals.css | Giao diện và các token màu |
| Axios | Gọi API cùng Bearer token |
| Radix Dialog | Modal và quản lý focus |
| Lucide React | Icon |
| Sonner | Toast thành công/lỗi |
| ESLint | Kiểm tra mã |

## Cài đặt và chạy

Cần Node.js 20.9+ cùng npm. Các lệnh bên dưới chạy từ thư mục `frontend/`.

Khởi động MySQL và Laravel theo [hướng dẫn backend](../backend/README.md), rồi chạy

```powershell
npm ci
npm run dev -- --hostname 127.0.0.1 --port 3000
```

Mở `http://127.0.0.1:3000`.

Backend mặc định chạy ở `http://127.0.0.1:8000`. Nếu dùng địa chỉ khác, tạo `.env.local`

```dotenv
API_URL=http://127.0.0.1:8000
```

Khởi động lại Next.js sau khi đổi cấu hình.

### Build và chạy bản đã build

```powershell
npm run lint
npm run build
npm run start -- --hostname 127.0.0.1 --port 3000
```

Lệnh start dùng kết quả build, đồng thời cần Laravel và MySQL đang hoạt động.

## Tài khoản demo

| Email | Mật khẩu | Role |
| --- | --- | --- |
| `admin@mampet.test` | `Demo12345!` | admin |
| `staff@mampet.test` | `Demo12345!` | staff |

Backend tạo các tài khoản trên khi chạy `php artisan db:seed --class=SalesDemoSeeder`.

Web Admin kiểm tra tài khoản thuộc role admin/staff. Token nằm trong `sessionStorage` và được gửi qua header Authorization. Khi tải lại trang, ứng dụng xác minh phiên qua `GET /api/user`. Backend kiểm tra quyền độc lập trên từng request.

## Các trang

| Route | Chức năng |
| --- | --- |
| `/` | Dashboard |
| `/login` | Đăng nhập |
| `/products` | Quản lý sản phẩm |
| `/deleted-products` | Danh sách đã xóa, khôi phục và xóa vĩnh viễn |
| `/categories` | Quản lý danh mục |
| `/orders` | Danh sách và chi tiết đơn |
| `/create-order` | Tạo đơn hàng |

Khi chưa có phiên hợp lệ, các trang quản trị hiển thị form đăng nhập.

### Dashboard

Hiển thị doanh thu, tổng đơn, đơn pending, số sản phẩm sắp hết, biểu đồ 7 ngày, top 5 sản phẩm và bảng cảnh báo kho. Số liệu lấy từ API. Đơn paid tạo doanh thu, và tồn kho từ 0 đến 5 được đưa vào cảnh báo.

### Sản phẩm và danh mục

Danh sách sản phẩm có ảnh, tên, SKU, danh mục, giá, tồn kho, trạng thái và thao tác. Hỗ trợ tìm kiếm, lọc và phân trang. Thêm/sửa dùng modal có lỗi validation dưới từng trường.

Ảnh sản phẩm được chọn từ máy qua nút **Chọn ảnh từ máy** hoặc **Đổi ảnh**. Form có ảnh xem trước và chỉ hiển thị tên file. Chấp nhận JPG, PNG, WebP tối đa 5 MB. File được tải lên khi bấm lưu.

### Sản phẩm đã xóa

Trang có tìm theo tên/SKU, ảnh thu nhỏ, ngày xóa và phân trang. Nút **Khôi phục** đưa sản phẩm về danh sách. Nút xóa vĩnh viễn mở dialog xác nhận và hiển thị thông báo backend nếu dữ liệu có ràng buộc.

### Đơn hàng

Danh sách hỗ trợ tìm tên khách và lọc trạng thái. Modal chi tiết hiển thị các sản phẩm, số lượng, giá và tổng tiền. Ghi nhận thanh toán hoặc hủy đơn cần xác nhận.

Trang tạo đơn cho phép chọn sản phẩm, thay số lượng, nhập khách hàng và xem tổng tiền. Khi xác nhận, backend kiểm tra lại tồn kho. Nếu request bị mất phản hồi, giao diện giữ dữ liệu đơn để gửi lại cùng `request_key`.

## Cấu trúc mã nguồn

```text
src/
├── app/
│   ├── layout.js
│   ├── page.js
│   ├── [section]/page.js
│   └── globals.css
├── api/
│   ├── client.js
│   └── use-query.js
├── components/
│   ├── sales-app.jsx
│   ├── admin-shell.jsx
│   ├── admin-ui.jsx
│   ├── product-thumbnail.jsx
│   └── product-image-picker.jsx
└── features/sales/
    ├── login.jsx
    ├── dashboard.jsx
    ├── catalog.jsx
    ├── deleted-products.jsx
    ├── orders.jsx
    └── create-order.jsx
```

| File hoặc nhóm | Trách nhiệm |
| --- | --- |
| `src/app/` | Layout và route Next.js |
| `sales-app.jsx` | Khởi tạo phiên, chọn màn hình và đăng xuất |
| `admin-shell.jsx` | Sidebar, Topbar và khung nội dung |
| `admin-ui.jsx` | Badge, Modal, Field, DataTable, QueryState, Pagination, StatCard |
| `product-thumbnail.jsx` | Ảnh danh sách và trạng thái ảnh lỗi/thiếu |
| `product-image-picker.jsx` | Chọn file, kiểm tra và xem trước ảnh |
| `api/client.js` | Axios, token, lỗi API và định dạng tiền |
| `api/use-query.js` | Tải dữ liệu, loading, lỗi và tải lại |
| `features/sales/` | Các màn hình nghiệp vụ |

Các màn hình nghiệp vụ nằm trong `features/sales/` để App Router định nghĩa route qua `src/app/`.

## Kết nối backend

`src/api/client.js` sử dụng base URL `/api`. Cấu hình rewrite trong `next.config.mjs` xử lý

| Đường dẫn trên web | Đích mặc định |
| --- | --- |
| `/api/*` | `http://127.0.0.1:8000/api/*` |
| `/product-media/*` | `http://127.0.0.1:8000/*` |

Nhóm quản trị bán hàng dùng `/api/management`. Danh sách endpoint và nghiệp vụ được mô tả trong [README backend](../backend/README.md).

Tải ảnh dùng FormData với `image_file`. Cập nhật kèm ảnh gửi POST và `_method=PUT`. Nếu người dùng không chọn file mới, form giữ ảnh đang có.

## Giao diện và trải nghiệm

- Màu primary indigo `#4f46e5`, nền `#f5f7fa`, panel trắng.
- Các token màu và style dùng chung nằm trong `src/app/globals.css`.
- Màu trạng thái giúp phân biệt pending, paid, cancelled và trạng thái bán.
- Sidebar thu gọn thành menu trên màn hình hẹp.
- Bảng rộng cuộn trong vùng bảng.
- Loading skeleton, empty state, toast và nút thử lại khi tải lỗi.
- Modal quản lý focus, nút có nhãn, thao tác xóa/hủy có xác nhận.
- Trạng thái xử lý khóa nút để hạn chế thao tác trùng.

## Kiểm tra

```powershell
npm run lint
npm run build
```

Đã kiểm tra trực tiếp các luồng đăng nhập, tạo đơn, ghi nhận thanh toán, tải ảnh và trang sản phẩm đã xóa. Phần nghiệp vụ API được kiểm thử trong bộ PHPUnit ở backend.

## Kịch bản thử nhanh

1. Đăng nhập và xem dashboard.
2. Thêm sản phẩm kèm ảnh, mở lại form để kiểm tra ảnh đã lưu.
3. Thử tìm kiếm, lọc và chuyển trang danh sách sản phẩm.
4. Xóa mềm một sản phẩm chưa có đơn, vào **Sản phẩm đã xóa** rồi khôi phục.
5. Tạo đơn từ sản phẩm còn tồn kho.
6. Xem chi tiết, ghi nhận thanh toán và kiểm tra doanh thu.
7. Hủy đơn, kiểm tra tồn kho được hoàn.
8. Thu hẹp màn hình để kiểm tra menu và bảng dữ liệu.

## Xử lý lỗi

| Hiện tượng | Cách kiểm tra |
| --- | --- |
| Không gọi được API | Laravel đang chạy, API_URL đúng và Next.js đã khởi động lại sau khi đổi cấu hình |
| Đăng nhập lỗi | Đã chạy SalesDemoSeeder và nhập đúng tài khoản |
| HTTP 401 | Đăng nhập lại |
| HTTP 403 | Kiểm tra role của tài khoản |
| Ảnh cũ/ảnh mới không tải | Kiểm tra file ở backend/public/products và rewrite product-media |
| Không lưu được sản phẩm | Xem lỗi từng trường và toast phản hồi |
| Trang chưa có thay đổi mới | Tải lại trang và kiểm tra terminal Next.js |

Ứng dụng React Native cho khách hàng thuộc giai đoạn phát triển tiếp theo. Thư mục này chứa web Admin.
