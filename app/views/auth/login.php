<section class="container auth-page"><div class="auth-card">
  <span class="eyebrow">Chào mừng trở lại</span><h1>Đăng nhập</h1>
  <?php if ($error): ?><p class="alert alert-error"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="index.php?r=login">
    <?= csrf_field() ?>
    <label>Email<input type="email" name="email" autocomplete="email" required></label>
    <label>Mật khẩu<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="button button-full">Đăng nhập</button>
  </form>
  <p class="auth-alt">Chưa có tài khoản? <a href="index.php?r=register">Tạo tài khoản mới</a></p>
</div></section>
