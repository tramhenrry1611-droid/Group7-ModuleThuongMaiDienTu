# Hướng dẫn chạy Rental E-commerce

## Yêu cầu

- PHP 8.2 trở lên, bật `pdo_mysql` và `fileinfo`.
- MySQL 8.0 trở lên.
- Composer (để cài PHPUnit và chạy test).
- Bật `pdo_sqlite` nếu muốn chạy test dùng SQLite trong bộ nhớ.

## Cài đặt lần đầu

1. Tạo database và các bảng bằng cách import `database/schema.sql` trong phpMyAdmin. Script này tạo database `rental_ecommerce`.
2. Mở `config/database.php` và chỉnh host, tên database, username/password MySQL cho đúng máy của bạn.
3. Với XAMPP, đặt dự án trong `C:\xampp\htdocs\rental-ecommerce`, bật Apache và MySQL, rồi mở:
   `http://localhost/rental-ecommerce/public/`
4. Đăng ký tài khoản với vai trò **Chủ trọ** để vào dashboard, đăng phòng và quản lý tin.

## Cập nhật database đang có

Không import lại toàn bộ schema vào database đã có dữ liệu. Chạy riêng migration bổ sung thư viện ảnh:

```sql
USE rental_ecommerce;
SOURCE database/migrations/001_room_images.sql;
```

Hoặc mở `database/migrations/001_room_images.sql` trong phpMyAdmin và thực thi nội dung SQL.

## Chạy bằng PHP built-in server

Từ thư mục dự án:

```powershell
php -S localhost:8000 -t public
```

Sau đó mở `http://localhost:8000/`. MySQL vẫn cần được khởi động và cấu hình đúng.

## Unit test

```powershell
composer install
composer test
```

Các bài test dùng SQLite `:memory:`, không đọc hoặc ghi dữ liệu MySQL thật.

## Các route chính

- `index.php?r=home`: Trang chủ.
- `index.php?r=rooms`: Danh sách, tìm kiếm và lọc phòng.
- `index.php?r=room&id=1`: Chi tiết phòng.
- `index.php?r=landlord-dashboard`: Dashboard chủ trọ.
- `index.php?r=landlord-rooms`: Danh sách phòng của chủ trọ.
- `index.php?r=room-create`: Đăng phòng mới.

Thao tác tạo, sửa và xóa yêu cầu đăng nhập bằng tài khoản chủ trọ. Ảnh phòng được lưu trong `public/uploads/rooms/`.
