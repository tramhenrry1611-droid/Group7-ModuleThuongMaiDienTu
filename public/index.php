<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../app/models/User.php';
require __DIR__ . '/../app/models/Room.php';
require __DIR__ . '/../app/services/RoomImageUploader.php';
require __DIR__ . '/../app/controllers/AuthController.php';
require __DIR__ . '/../app/controllers/UserController.php';
require __DIR__ . '/../app/controllers/RoomController.php';
require __DIR__ . '/../app/controllers/LandlordController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $storedToken = $_SESSION['csrf'] ?? null;
    $submittedToken = $_POST['csrf'] ?? null;
    if (!is_string($storedToken) || !is_string($submittedToken)
        || !hash_equals($storedToken, $submittedToken)) {
        http_response_code(400);
        exit('Phiên đã hết hạn, hãy tải lại trang.');
    }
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
$rooms = new Room(db());
$uploader = new RoomImageUploader(__DIR__ . '/uploads/rooms');
$roomCtl = new RoomController($rooms, $uploader);
$landlordCtl = new LandlordController($rooms);

match ($_GET['r'] ?? 'home') {
    'home' => $roomCtl->home(),
    'rooms' => $roomCtl->index(),
    'room' => $roomCtl->detail(),
    'room-create' => $roomCtl->create(),
    'room-store' => $roomCtl->store(),
    'room-edit' => $roomCtl->edit(),
    'room-update' => $roomCtl->update(),
    'room-delete' => $roomCtl->delete(),
    'landlord-dashboard' => $landlordCtl->dashboard(),
    'landlord-rooms' => $landlordCtl->rooms(),
    'register' => $auth->register(),
    'logout'   => $auth->logout(),
    'profile'  => $userCtl->profile(),
    'users'    => $userCtl->index(),
    'role'     => $userCtl->changeRole(),
    default    => $auth->login(),
};
