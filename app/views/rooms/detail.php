<section class="container page-section">
  <a class="back-link" href="index.php?r=rooms">← Quay lại danh sách</a>
  <div class="detail-layout">
    <div>
      <div class="gallery-main">
        <?php if (!empty($room['images'])): ?>
          <img id="gallery-main-image" src="<?= e($room['images'][0]['path']) ?>" alt="<?= e($room['title']) ?>">
        <?php else: ?>
          <div class="image-placeholder gallery-placeholder">Chủ trọ chưa cập nhật hình ảnh</div>
        <?php endif ?>
      </div>
      <?php if (count($room['images']) > 1): ?>
        <div class="gallery-thumbs">
          <?php foreach ($room['images'] as $image): ?>
            <button type="button" class="gallery-thumb" data-image="<?= e($image['path']) ?>" aria-label="Xem ảnh phòng">
              <img src="<?= e($image['path']) ?>" alt="">
            </button>
          <?php endforeach ?>
        </div>
      <?php endif ?>
      <article class="detail-panel">
        <h2>Mô tả phòng</h2>
        <p class="preserve-lines"><?= e($room['description'] ?: 'Chủ trọ chưa bổ sung mô tả.') ?></p>
      </article>
    </div>
    <aside class="detail-summary">
      <span class="status-badge status-available">Đang trống</span>
      <h1><?= e($room['title']) ?></h1>
      <p class="detail-address"><?= e($room['address']) ?></p>
      <p class="detail-price"><?= number_format((float) $room['price'], 0, ',', '.') ?> <small>đ/tháng</small></p>
      <div class="detail-facts"><span>Diện tích</span><strong><?= $room['area'] !== null ? e($room['area']) . ' m²' : 'Chưa cập nhật' ?></strong></div>
      <div class="detail-facts"><span>Ngày đăng</span><strong><?= e(date('d/m/Y', strtotime($room['created_at']))) ?></strong></div>
      <div class="landlord-box"><div class="avatar">NT</div><div><small>Chủ trọ</small><strong><?= e($room['landlord_name']) ?></strong></div></div>
      <?php if (current_user()): ?>
        <?php if (!empty($room['landlord_phone'])): ?>
          <a class="button button-full" href="tel:<?= e($room['landlord_phone']) ?>">Liên hệ chủ trọ</a>
        <?php else: ?>
          <p class="muted small">Chủ trọ chưa cập nhật số điện thoại.</p>
        <?php endif ?>
      <?php else: ?>
        <a class="button button-full" href="index.php?r=login">Đăng nhập để liên hệ</a>
      <?php endif ?>
      <?php if (current_user() && (int) current_user()['id'] === (int) $room['landlord_id']): ?>
        <a class="button button-light button-full" href="index.php?r=room-edit&id=<?= (int) $room['id'] ?>">Chỉnh sửa tin</a>
      <?php endif ?>
      <p class="privacy-note">Thông tin liên hệ chỉ hiển thị cho người dùng đã đăng nhập.</p>
    </aside>
  </div>
</section>
