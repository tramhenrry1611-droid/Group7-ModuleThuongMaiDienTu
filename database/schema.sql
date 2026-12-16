CREATE DATABASE IF NOT EXISTS booking_vnpay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE booking_vnpay;

-- 1. Bảng người dùng (Tenant, Landlord, Admin)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('tenant', 'landlord', 'admin') NOT NULL DEFAULT 'tenant',
    status ENUM('active', 'locked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Bảng phòng cho thuê (Đã bổ sung rooms.deposit)
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    landlord_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    address VARCHAR(255) NOT NULL,
    price DECIMAL(12, 2) NOT NULL,
    deposit DECIMAL(12, 2) NOT NULL DEFAULT 0.00 COMMENT 'Tiền cọc mặc định của phòng',
    area FLOAT,
    status ENUM('available', 'occupied', 'maintenance') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_rooms_landlord FOREIGN KEY (landlord_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Bảng đặt phòng (Đã bổ sung bookings.deposit_amount và total)
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in_date DATE NOT NULL,
    check_out_date DATE,
    deposit_amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00 COMMENT 'Tiền cọc chốt tại thời điểm đặt',
    total DECIMAL(12, 2) NOT NULL DEFAULT 0.00 COMMENT 'Tổng giá trị đơn đặt phòng',
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_tenant FOREIGN KEY (tenant_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Bảng thanh toán tổng hợp
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    payment_type ENUM('deposit', 'full', 'remaining') NOT NULL DEFAULT 'deposit',
    payment_method ENUM('vnpay', 'cash', 'bank_transfer') NOT NULL DEFAULT 'vnpay',
    status ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    paid_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Bảng chi tiết giao dịch VNPay (Liên kết với payments)
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_id INT NOT NULL,
    vnp_txn_ref VARCHAR(100) NOT NULL UNIQUE COMMENT 'Mã tham chiếu giao dịch gửi sang VNPay',
    vnp_transaction_no VARCHAR(100) NULL COMMENT 'Mã giao dịch ghi nhận tại hệ thống VNPay',
    vnp_bank_code VARCHAR(50) NULL,
    vnp_card_type VARCHAR(50) NULL,
    vnp_order_info VARCHAR(255) NULL,
    vnp_response_code VARCHAR(10) NULL COMMENT '00 là thành công',
    vnp_pay_date VARCHAR(20) NULL,
    amount DECIMAL(12, 2) NOT NULL,
    status ENUM('pending', 'success', 'failed') NOT NULL DEFAULT 'pending',
    raw_response TEXT NULL COMMENT 'Lưu log chuỗi callback/IPN từ VNPay',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_transactions_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Bảng hoàn tiền / hoàn cọc
CREATE TABLE IF NOT EXISTS refunds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    payment_id INT NOT NULL,
    transaction_id INT NULL,
    refund_amount DECIMAL(12, 2) NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'completed') NOT NULL DEFAULT 'pending',
    processed_by INT NULL COMMENT 'Admin hoặc Landlord duyệt hoàn tiền',
    processed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_refunds_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
    CONSTRAINT fk_refunds_transaction FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL,
    CONSTRAINT fk_refunds_processor FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- DỮ LIỆU MẪU KHỞI TẠO (Mật khẩu mặc định của tất cả tài khoản: 123456)
-- =====================================================================
INSERT INTO users (full_name, email, password, phone, role, status) VALUES
('Quản trị viên Hệ thống', 'admin@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0901000001', 'admin', 'active'),
('Chủ trọ Đà Nẵng', 'landlord@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0901000002', 'landlord', 'active'),
('Sinh viên Thuê phòng', 'tenant@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0901000003', 'tenant', 'active');

INSERT INTO rooms (landlord_id, title, description, address, price, deposit, area, status) VALUES
(2, 'Phòng trọ khép kín gần ĐH Sư Phạm Đà Nẵng', 'Phòng mới xây, có điều hòa, nóng lạnh, wifi miễn phí, giờ giấc tự do.', '459 Tôn Đức Thắng, Liên Chiểu, Đà Nẵng', 2500000.00, 1000000.00, 25.0, 'available'),
(2, 'Căn hộ mini đầy đủ nội thất Hòa Khánh', 'Có gác lửng, máy giặt riêng, bãi để xe rộng có camera an ninh.', '120 Nguyễn Lương Bằng, Liên Chiểu, Đà Nẵng', 3500000.00, 1500000.00, 32.0, 'available');