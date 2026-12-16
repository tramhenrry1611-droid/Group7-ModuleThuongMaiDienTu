<h1>Đăng nhập</h1>
<p class="error"><?= e($error) ?></p>
<form method="post" action="index.php?r=login">
  <?= csrf_field() ?>
  <label>Email <input type="email" name="email" required></label>
  <label>Mật khẩu <input type="password" name="password" required></label>
  <button>Đăng nhập</button>
</form>
<a href="index.php?r=register">Tạo tài khoản mới</a>
