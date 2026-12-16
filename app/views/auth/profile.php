<section class="container auth-page"><div class="auth-card auth-card-wide">
  <span class="eyebrow">Tài khoản</span><h1>Thông tin của bạn</h1>
  <p class="muted"><?= e($user['email']) ?> · <?= e($user['role']) ?></p>
  <?php if ($error): ?><p class="alert alert-error"><?= e($error) ?></p><?php endif ?>
  <?php if ($message): ?><p class="alert alert-success"><?= e($message) ?></p><?php endif ?>
  <form method="post" action="index.php?r=profile">
    <?= csrf_field() ?>
    <label>Họ tên<input name="name" value="<?= e($user['name']) ?>" required></label>
    <label>Số điện thoại<input name="phone" value="<?= e($user['phone']) ?>"></label>
    <button class="button">Lưu thay đổi</button>
  </form>
  <?php if (has_role($user, 'admin')): ?><p><a class="text-link" href="index.php?r=users">Quản lý người dùng</a></p><?php endif ?>
</div></section>
