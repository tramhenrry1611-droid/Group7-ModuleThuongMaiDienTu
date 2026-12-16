<article class="room-card">
  <a class="room-image" href="index.php?r=room&id=<?= (int) $room['id'] ?>">
    <?php if (!empty($room['image'])): ?>
      <img src="<?= e($room['image']) ?>" alt="<?= e($room['title']) ?>" loading="lazy">
    <?php else: ?>
      <span class="image-placeholder">Chưa có hình ảnh</span>
    <?php endif ?>
    <span class="status-badge status-available">Đang trống</span>
  </a>
  <div class="room-card-body">
    <p class="room-price"><?= number_format((float) $room['price'], 0, ',', '.') ?> <small>đ/tháng</small></p>
    <h3><a href="index.php?r=room&id=<?= (int) $room['id'] ?>"><?= e($room['title']) ?></a></h3>
    <p class="room-address"><?= e($room['address']) ?></p>
    <div class="room-meta"><span>⌂ <?= $room['area'] !== null ? e($room['area']) . ' m²' : 'Chưa cập nhật diện tích' ?></span></div>
    <a class="card-link" href="index.php?r=room&id=<?= (int) $room['id'] ?>">Xem chi tiết <span aria-hidden="true">→</span></a>
  </div>
</article>
