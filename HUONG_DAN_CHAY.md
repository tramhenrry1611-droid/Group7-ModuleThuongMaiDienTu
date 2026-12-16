# Cách chạy
1. Chép toàn bộ vào C:\xampp\htdocs\rental-ecommerce
2. Bật Apache và MySQL trong XAMPP Control Panel.
3. Vào http://localhost/phpmyadmin, chọn Import, chọn database/schema.sql.
4. Mở http://localhost/rental-ecommerce/public/
5. Tạo admin: đăng ký một tài khoản, rồi chạy trong tab SQL:
   UPDATE rental_ecommerce.users SET role='admin' WHERE email='email-cua-ban';

# Chạy Unit Test
Tải https://phar.phpunit.de/phpunit-9.6.phar vào thư mục dự án, rồi chạy:
C:\xampp\php\php.exe phpunit-9.6.phar tests/AuthTest.php
