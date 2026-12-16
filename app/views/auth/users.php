<h1>Người dùng</h1>
<table>
<?php foreach ($users as $u): ?>
  <tr>
    <td><?= e($u['name']) ?><br><small><?= e($u['email']) ?></small></td>
    <td><form method="post" action="index.php?r=role">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
      <select name="role">
        <?php foreach (User::ROLES as $r): ?>
          <option <?= $r === $u['role'] ? 'selected' : '' ?>><?= $r ?></option>
        <?php endforeach ?>
      </select>
      <button>Lưu</button>
    </form></td>
  </tr>
<?php endforeach ?>
</table>
<a href="index.php?r=profile">Về trang cá nhân</a>
