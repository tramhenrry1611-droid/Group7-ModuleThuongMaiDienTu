
<?php

session_start();

// ==========================================
// 1. NẠP CẤU HÌNH
// ==========================================

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';

// ==========================================
// 2. NẠP MODEL
// ==========================================

require __DIR__ . '/../app/models/User.php';
require __DIR__ . '/../app/models/Booking.php';
require __DIR__ . '/../app/models/Payment.php';

// ==========================================
// 3. NẠP SERVICE
// ==========================================

require __DIR__ . '/../app/services/VNPayService.php';

// ==========================================
// 4. NẠP CONTROLLER
// ==========================================

require __DIR__ . '/../app/controllers/AuthController.php';
require __DIR__ . '/../app/controllers/UserController.php';
require __DIR__ . '/../app/controllers/BookingController.php';
require __DIR__ . '/../app/controllers/PaymentController.php';

// ==========================================
// 5. XÁC ĐỊNH ĐƯỜNG DẪN
// ==========================================

$route = $_GET['r'] ?? 'login';

// ==========================================
// 6. KIỂM TRA CSRF
// ==========================================

// IPN là endpoint do VNPay gọi,
// không yêu cầu CSRF token.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && $route !== 'payment-ipn'
    && !hash_equals(
        $_SESSION['csrf'] ?? '',
        $_POST['csrf'] ?? ''
    )
) {
    http_response_code(400);
    exit('Phiên đã hết hạn, hãy tải lại trang.');
}

// ==========================================
// 7. KẾT NỐI DATABASE
// ==========================================

$pdo = db();

// ==========================================
// 8. CẬP NHẬT SESSION NGƯỜI DÙNG
// ==========================================

$users = new User($pdo);

if (current_user()) {
    $fresh = $users->findById(
        (int) current_user()['id']
    );

    if ($fresh) {
        unset($fresh['password']);
        $_SESSION['user'] = $fresh;
    } else {
        unset($_SESSION['user']);
    }
}

// ==========================================
// 9. KHỞI TẠO CONTROLLER
// ==========================================

$auth = new AuthController($users);

$userCtl = new UserController($users);

$bookingCtl = new BookingController(
    new Booking($pdo)
);

// ==========================================
// 10. KHỞI TẠO PAYMENT CONTROLLER
// ==========================================

$paymentRoutes = [
    'payment-checkout',
    'payment-return',
    'payment-ipn',
    'payment-history'
];

$paymentCtl = null;

if (in_array($route, $paymentRoutes, true)) {

    $vnpayConfigPath = __DIR__
        . '/../config/vnpay.local.php';

    if (!is_file($vnpayConfigPath)) {
        http_response_code(500);
        exit('Chưa tìm thấy file cấu hình VNPay.');
    }

    $vnpayConfig = require $vnpayConfigPath;

    if (!is_array($vnpayConfig)) {
        http_response_code(500);
        exit('Cấu hình VNPay không hợp lệ.');
    }

    $paymentModel = new Payment($pdo);

    $vnpayService = new VNPayService($vnpayConfig);

    $paymentCtl = new PaymentController(
        $pdo,
        $paymentModel,
        $vnpayService
    );
}

// ==========================================
// 11. ĐIỀU HƯỚNG WEBSITE
// ==========================================

match ($route) {

    // ĐĂNG NHẬP VÀ TÀI KHOẢN

    'login'    => $auth->login(),
    'register' => $auth->register(),
    'logout'   => $auth->logout(),

    'profile' => $userCtl->profile(),
    'users'   => $userCtl->index(),
    'role'    => $userCtl->changeRole(),

    // ĐẶT PHÒNG

    'bookings' => $bookingCtl->index(),

    'booking-create' => $bookingCtl->create(),

    'my-bookings' => $bookingCtl->mine(),

    'landlord-bookings' => $bookingCtl->landlord(),

    'booking-status' => $bookingCtl->updateStatus(),

    // THANH TOÁN VNPAY

    'payment-checkout' => $paymentCtl->checkout(),

    'payment-return' => $paymentCtl->paymentReturn(),

    'payment-ipn' => $paymentCtl->paymentIpn(),

    'payment-history' => $paymentCtl->history(),

    // ĐƯỜNG DẪN KHÔNG TỒN TẠI

    default => $auth->login(),
};
