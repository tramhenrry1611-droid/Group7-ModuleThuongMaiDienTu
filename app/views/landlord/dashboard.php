<section class="container page-section dashboard-page">
  <div class="dashboard-title">
    <div><span class="eyebrow">Khu vực chủ trọ</span><h1>Tổng quan</h1><p>Xin chào <?= e(current_user()['name'] ?? '') ?>, đây là tình hình phòng của bạn.</p></div>
    <a class="button" href="index.php?r=room-create">+ Đăng phòng mới</a>
  </div>
  <div class="stats-grid">
    <article class="stat-card"><span>Tổng số phòng</span><strong><?= (int) $stats['total'] ?></strong><small>Phòng bạn đang quản lý</small></article>
    <article class="stat-card stat-green"><span>Đang trống</span><strong><?= (int) $stats['available'] ?></strong><small>Có thể nhận người thuê</small></article>
    <article class="stat-card stat-blue"><span>Đã cho thuê</span><strong><?= (int) $stats['rented'] ?></strong><small>Đang có người ở</small></article>
    <article class="stat-card stat-muted"><span>Đang ẩn</span><strong><?= (int) $stats['hidden'] ?></strong><small>Tin chưa hiển thị công khai</small></article>
  </div>
  <div class="table-panel">
    <div class="section-heading"><div><h2>Phòng mới cập nhật</h2><p>Danh sách phòng thuộc tài khoản của bạn.</p></div><a class="text-link" href="index.php?r=landlord-rooms">Quản lý tất cả →</a></div>
    <?php if ($rooms): ?>
      <div class="table-scroll"><table><thead><tr><th>Phòng</th><th>Giá thuê</th><th>Trạng thái</th><th>Ngày đăng</th><th></th></tr></thead><tbody>
      <?php foreach ($rooms as $room): ?>
        <tr><td><div class="table-room"><?php if (!empty($room['image'])): ?><img src="<?= e($room['image']) ?>" alt=""><?php else: ?><span class="table-image-empty">⌂</span><?php endif ?><div><strong><?= e($room['title']) ?></strong><small><?= e($room['address']) ?></small></div></div></td>
          <td><?= number_format((float) $room['price'], 0, ',', '.') ?> đ</td><td><span class="status-badge status-<?= e($room['status']) ?>"><?= $room['status'] === 'available' ? 'Đang trống' : ($room['status'] === 'rented' ? 'Đã thuê' : 'Đang ẩn') ?></span></td>
          <td><?= e(date('d/m/Y', strtotime($room['created_at']))) ?></td><td><a class="table-action" href="index.php?r=room-edit&id=<?= (int) $room['id'] ?>">Sửa</a></td></tr>
      <?php endforeach ?>
      </tbody></table></div>
    <?php else: ?><div class="empty-state compact"><h3>Bạn chưa đăng phòng nào</h3><a class="button" href="index.php?r=room-create">Đăng phòng đầu tiên</a></div><?php endif ?>
  </div>
</section>
