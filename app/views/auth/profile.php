<h1>Thông tin của bạn</h1>
<p><?= e($user['email']) ?> (<?= e($user['role']) ?>)</p>
<p class="error"><?= e($error) ?></p><p class="ok"><?= e($message) ?></p>
<form method="post" action="index.php?r=profile">
  <?= csrf_field() ?>
  <label>Họ tên <input name="name" value="<?= e($user['name']) ?>" required></label>
  <label>Số điện thoại <input name="phone" value="<?= e($user['phone']) ?>"></label>
  <button>Lưu thay đổi</button>
</form>
<?php if (has_role($user, 'admin')): ?><p><a href="index.php?r=users">Quản lý người dùng</a></p><?php endif ?>
<form method="post" action="index.php?r=logout"><?= csrf_field() ?><button>Đăng xuất</button></form>
