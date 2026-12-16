<section class="container page-section dashboard-page">
  <div class="dashboard-title"><div><span class="eyebrow">Khu vực chủ trọ</span><h1>Quản lý phòng trọ</h1><p>Cập nhật, ẩn hoặc xóa các tin thuộc tài khoản của bạn.</p></div><a class="button" href="index.php?r=room-create">+ Đăng phòng mới</a></div>
  <?php if ($notice): ?><div class="alert alert-success"><?= e($notice) ?></div><?php endif ?>
  <form class="status-filter" method="get" action="index.php"><input type="hidden" name="r" value="landlord-rooms"><label>Lọc trạng thái<select name="status"><option value="">Tất cả</option><option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Đang trống</option><option value="rented" <?= $status === 'rented' ? 'selected' : '' ?>>Đã thuê</option><option value="hidden" <?= $status === 'hidden' ? 'selected' : '' ?>>Đang ẩn</option></select></label><button class="button button-small" type="submit">Lọc</button></form>
  <div class="table-panel">
    <?php if ($result['items']): ?>
      <div class="table-scroll"><table><thead><tr><th>Phòng</th><th>Giá thuê</th><th>Trạng thái</th><th>Ngày đăng</th><th>Thao tác</th></tr></thead><tbody>
      <?php foreach ($result['items'] as $room): ?>
        <tr><td><div class="table-room"><?php if (!empty($room['image'])): ?><img src="<?= e($room['image']) ?>" alt=""><?php else: ?><span class="table-image-empty">⌂</span><?php endif ?><div><strong><?= e($room['title']) ?></strong><small><?= e($room['address']) ?></small></div></div></td>
          <td><?= number_format((float) $room['price'], 0, ',', '.') ?> đ/tháng</td><td><span class="status-badge status-<?= e($room['status']) ?>"><?= $room['status'] === 'available' ? 'Đang trống' : ($room['status'] === 'rented' ? 'Đã thuê' : 'Đang ẩn') ?></span></td>
          <td><?= e(date('d/m/Y', strtotime($room['created_at']))) ?></td><td><div class="table-actions"><a class="table-action" href="index.php?r=room-edit&id=<?= (int) $room['id'] ?>">Sửa</a><?php if ($room['status'] === 'available'): ?><a class="table-action" href="index.php?r=room&id=<?= (int) $room['id'] ?>">Xem</a><?php endif ?>
            <form method="post" action="index.php?r=room-delete" data-confirm="Bạn có chắc muốn xóa phòng này?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $room['id'] ?>"><button class="table-action danger-link" type="submit">Xóa</button>
            </form></div></td></tr>
      <?php endforeach ?>
      </tbody></table></div>
      <?php if ($result['pages'] > 1): ?><nav class="pagination" aria-label="Phân trang"><?php for ($page = 1; $page <= $result['pages']; $page++): ?><a class="<?= $page === $result['page'] ? 'active' : '' ?>" href="index.php?r=landlord-rooms&amp;status=<?= e($status) ?>&amp;page=<?= $page ?>"><?= $page ?></a><?php endfor ?></nav><?php endif ?>
    <?php else: ?><div class="empty-state compact"><h3>Chưa có phòng trong mục này</h3><a class="button" href="index.php?r=room-create">Đăng phòng mới</a></div><?php endif ?>
  </div>
</section>
