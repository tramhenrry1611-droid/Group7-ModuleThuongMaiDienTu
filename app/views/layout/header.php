<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#166534">
  <title>Nhà Trọ Xanh - Thuê phòng trọ</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="index.php?r=home"><span class="brand-mark">N</span> Nhà Trọ Xanh</a>
    <nav class="main-nav" aria-label="Điều hướng chính">
      <a href="index.php?r=home">Trang chủ</a>
      <a href="index.php?r=rooms">Danh sách phòng</a>
      <?php if (has_role(current_user(), 'landlord')): ?>
        <a href="index.php?r=landlord-dashboard">Quản lý cho thuê</a>
      <?php endif ?>
    </nav>
    <div class="nav-actions">
      <?php if (current_user()): ?>
        <a class="nav-user" href="index.php?r=profile"><?= e(current_user()['name'] ?? 'Tài khoản') ?></a>
        <?php if (has_role(current_user(), 'landlord')): ?>
          <a class="button button-small" href="index.php?r=room-create">Đăng tin</a>
        <?php endif ?>
        <form class="inline-form" method="post" action="index.php?r=logout">
          <?= csrf_field() ?><button class="link-button" type="submit">Đăng xuất</button>
        </form>
      <?php else: ?>
        <a class="nav-login" href="index.php?r=login">Đăng nhập</a>
        <a class="button button-small" href="index.php?r=register">Đăng ký</a>
      <?php endif ?>
    </div>
  </div>
</header>
<main>
