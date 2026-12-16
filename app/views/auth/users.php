<section class="container page-section"><div class="table-panel">
  <div class="section-heading"><div><span class="eyebrow">Quản trị</span><h1>Người dùng</h1></div><a class="text-link" href="index.php?r=profile">Về trang cá nhân</a></div>
  <div class="table-scroll"><table><thead><tr><th>Tài khoản</th><th>Vai trò</th></tr></thead><tbody>
  <?php foreach ($users as $u): ?>
    <tr><td><?= e($u['name']) ?><br><small><?= e($u['email']) ?></small></td>
      <td><form class="role-form" method="post" action="index.php?r=role">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <select name="role"><?php foreach (User::ROLES as $r): ?><option value="<?= e($r) ?>" <?= $r === $u['role'] ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach ?></select>
        <button class="button button-small">Lưu</button>
      </form></td></tr>
  <?php endforeach ?>
  </tbody></table></div>
</div></section>
