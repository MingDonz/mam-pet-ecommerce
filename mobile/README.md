# Măm Pet mobile

App React Native / Expo cho khách tìm shop thức ăn mèo. Bản đồ và danh sách dùng API công khai của Laravel, không yêu cầu tài khoản.

## Chạy thử

Trong `backend/`, cấu hình database và chạy:

```powershell
php artisan migrate
php artisan db:seed --class=ShopSeeder
php artisan storage:link
php artisan serve --host=0.0.0.0 --port=8000
```

Trong `mobile/`:

```powershell
npm ci
npx expo start
```

Mở bằng Expo Go tương thích SDK 58 hoặc emulator. Với điện thoại thật, tạo `.env.local` từ `.env.example` và thay IP ví dụ bằng IPv4 Wi-Fi của máy chạy Laravel. Điện thoại và máy phải truy cập được nhau. Android Emulator mặc định dùng `10.0.2.2:8000`, iOS Simulator dùng `127.0.0.1:8000`. Bản phát hành nên trỏ tới API HTTPS.

Bản đồ Android dùng Google Maps. Expo Go có sẵn cấu hình để thử. Nếu tự build Android, đặt `ANDROID_GOOGLE_MAPS_KEY` với khóa Maps SDK for Android giới hạn theo package và chữ ký ứng dụng. iOS dùng Apple Maps và hiển thị shop xác thực. Khi backend bật nguồn Google Places, app Android có thể hiển thị các kết quả Google trên bản đồ Google. Khóa Google Places Web Service vẫn nằm ở backend.

## Luồng sử dụng

- Mở app để xem shop quanh trung tâm TP.HCM. Bấm **Gần tôi** để xin vị trí hoặc kéo bản đồ rồi bấm **Tìm ở khu vực này**.
- **Đang mở** lọc trên API trong bán kính 5 km. Dùng **Danh sách** nếu muốn tìm bằng danh sách.
- Chạm ghim để xem tóm tắt, rồi mở chi tiết để xem địa chỉ, giờ mở cửa và dữ liệu shop có đăng. **Chỉ đường** mở Google Maps bên ngoài app.

Chạy `npm run typecheck` để kiểm tra TypeScript.
