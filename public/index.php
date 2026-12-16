<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../app/models/User.php';
require __DIR__ . '/../app/controllers/AuthController.php';
require __DIR__ . '/../app/controllers/UserController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(400);
    exit('Phiên đã hết hạn, hãy tải lại trang.');
}

// Admin đổi quyền có hiệu lực ngay ở lần tải trang sau
$users = new User(db());
if (current_user()) {
    $fresh = $users->findById((int) current_user()['id']);
    if ($fresh) { unset($fresh['password']); $_SESSION['user'] = $fresh; }
    else unset($_SESSION['user']);
}

$auth = new AuthController($users);
$userCtl = new UserController($users);
match ($_GET['r'] ?? 'login') {
    'register' => $auth->register(),
    'logout'   => $auth->logout(),
    'profile'  => $userCtl->profile(),
    'users'    => $userCtl->index(),
    'role'     => $userCtl->changeRole(),
    default    => $auth->login(),
};
