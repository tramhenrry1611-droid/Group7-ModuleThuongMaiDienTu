<h1>Đăng ký</h1>
<p class="error"><?= e($error) ?></p>
<form method="post" action="index.php?r=register">
  <?= csrf_field() ?>
  <label>Họ tên <input name="name" required></label>
  <label>Email <input type="email" name="email" required></label>
  <label>Mật khẩu (từ 8 ký tự) <input type="password" name="password" minlength="8" required></label>
  <label>Bạn là <select name="role">
    <option value="tenant">Người thuê</option>
    <option value="landlord">Chủ nhà</option>
  </select></label>
  <button>Đăng ký</button>
</form>
<a href="index.php?r=login">Đã có tài khoản? Đăng nhập</a>
