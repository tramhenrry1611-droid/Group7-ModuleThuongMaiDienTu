# Rental E-commerce - Website quản lý và cho thuê phòng trọ

Website PHP 8.2 và MySQL giúp người thuê tìm phòng, xem thông tin và liên hệ chủ trọ. Chủ trọ có thể đăng tin, quản lý hình ảnh, cập nhật trạng thái và theo dõi thống kê phòng của mình.

## Thành phần hiện có

- Đăng ký, đăng nhập, phân quyền và quản lý hồ sơ người dùng.
- Trang chủ, danh sách và chi tiết phòng trọ.
- Tìm kiếm, lọc và phân trang kết quả phòng trống.
- Dashboard và CRUD phòng dành cho chủ trọ.
- Tải nhiều ảnh an toàn; từ chối xóa phòng đã có booking.
- Unit test chạy với SQLite trong bộ nhớ.

## Khởi động

Xem [HUONG_DAN_CHAY.md](HUONG_DAN_CHAY.md) để cài database, cấu hình MySQL, chạy website và unit test.

## Thành viên

- Lê Tấn Trình: Database và tài khoản.
- Nguyễn Bích Ngân: Giao diện và quản lý phòng trọ.
- Lê Thị Thúy Trâm: Đặt phòng và thanh toán VNPay.

Module booking và VNPay vẫn được giữ theo phạm vi của các nhánh phụ trách tương ứng; giao diện hiện tại chỉ liên kết các chức năng booking khi module đó được tích hợp.
