<section class="container auth-page"><div class="auth-card">
  <span class="eyebrow">Bắt đầu sử dụng</span><h1>Tạo tài khoản</h1>
  <?php if ($error): ?><p class="alert alert-error"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="index.php?r=register">
    <?= csrf_field() ?>
    <label>Họ tên<input name="name" autocomplete="name" required></label>
    <label>Email<input type="email" name="email" autocomplete="email" required></label>
    <label>Mật khẩu (từ 8 ký tự)<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
    <label>Bạn là<select name="role"><option value="tenant">Người thuê</option><option value="landlord">Chủ trọ</option></select></label>
    <button class="button button-full">Đăng ký</button>
  </form>
  <p class="auth-alt">Đã có tài khoản? <a href="index.php?r=login">Đăng nhập</a></p>
</div></section>
