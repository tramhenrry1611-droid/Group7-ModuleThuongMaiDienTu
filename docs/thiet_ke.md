# Requirement & Design: Database và tài khoản
## Yêu cầu
- Đăng ký (Tenant hoặc Landlord), đăng nhập, đăng xuất.
- Sửa họ tên, số điện thoại.
- Admin xem danh sách người dùng và đổi quyền.
- Mật khẩu được băm; form có chống CSRF.
## Quan hệ dữ liệu
- users (landlord) 1-n rooms
- users (tenant) 1-n bookings
- rooms 1-n bookings
- bookings 1-n payments
