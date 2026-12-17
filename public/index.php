
<?php
session_start();

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';

// Model
require __DIR__ . '/../app/models/User.php';
require __DIR__ . '/../app/models/Booking.php';

// Controller
require __DIR__ . '/../app/controllers/AuthController.php';
require __DIR__ . '/../app/controllers/UserController.php';
require __DIR__ . '/../app/controllers/BookingController.php';

// Kiểm tra CSRF cho các yêu cầu POST
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')
) {
    http_response_code(400);
    exit('Phiên đã hết hạn, hãy tải lại trang.');
}

// Cập nhật thông tin người dùng trong session
$users = new User(db());

if (current_user()) {
    $fresh = $users->findById((int) current_user()['id']);

    if ($fresh) {
        unset($fresh['password']);
        $_SESSION['user'] = $fresh;
    } else {
        unset($_SESSION['user']);
    }
}

// Khởi tạo Controller
$auth = new AuthController($users);
$userCtl = new UserController($users);
$bookingCtl = new BookingController(new Booking(db()));

// Điều hướng
match ($_GET['r'] ?? 'login') {
    // Đăng nhập và tài khoản
    'register' => $auth->register(),
    'logout'   => $auth->logout(),
    'profile'  => $userCtl->profile(),
    'users'    => $userCtl->index(),
    'role'     => $userCtl->changeRole(),

    // Đặt phòng
    'bookings'          => $bookingCtl->index(),
    'booking-create'    => $bookingCtl->create(),
    'my-bookings'       => $bookingCtl->mine(),
    'landlord-bookings' => $bookingCtl->landlord(),
    'booking-status'    => $bookingCtl->updateStatus(),

    default => $auth->login(),
};
