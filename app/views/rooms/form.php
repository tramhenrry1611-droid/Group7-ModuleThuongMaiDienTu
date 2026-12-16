<?php
$isEdit = is_array($room) && isset($room['id']);
$action = $isEdit ? 'room-update' : 'room-store';
$value = static fn (string $key, mixed $default = ''): mixed => $room[$key] ?? $default;
$status = $value('status', 'available');
?>
<section class="container page-section form-page">
  <a class="back-link" href="index.php?r=landlord-rooms">← Quay lại quản lý phòng</a>
  <div class="form-heading"><span class="eyebrow">Quản lý tin cho thuê</span><h1><?= $isEdit ? 'Cập nhật phòng trọ' : 'Đăng phòng trọ mới' ?></h1><p>Nhập thông tin chính xác để người thuê dễ dàng tìm thấy phòng.</p></div>
  <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif ?>
  <form class="room-form" method="post" action="index.php?r=<?= e($action) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $room['id'] ?>"><?php endif ?>
    <div class="form-section"><h2>Thông tin phòng</h2>
      <label>Tên phòng <span class="required">*</span><input name="title" maxlength="200" value="<?= e($value('title')) ?>" required></label>
      <label>Địa chỉ đầy đủ <span class="required">*</span><input name="address" maxlength="255" value="<?= e($value('address')) ?>" required></label>
      <div class="form-row">
        <label>Giá thuê mỗi tháng (đ) <span class="required">*</span><input type="number" min="0" max="999999999999" step="1000" name="price" value="<?= e($value('price')) ?>" required></label>
        <label>Diện tích (m²)<input type="number" min="0" max="99999.9" step="0.1" name="area" value="<?= e($value('area')) ?>"></label>
      </div>
      <label>Mô tả<textarea name="description" rows="6" maxlength="10000" placeholder="Mô tả tiện ích, nội thất, quy định..."><?= e($value('description')) ?></textarea></label>
      <label>Trạng thái<select name="status">
        <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Đang trống</option>
        <option value="rented" <?= $status === 'rented' ? 'selected' : '' ?>>Đã cho thuê</option>
        <option value="hidden" <?= $status === 'hidden' ? 'selected' : '' ?>>Ẩn tin</option>
      </select></label>
    </div>
    <div class="form-section"><h2>Hình ảnh</h2>
      <?php if ($isEdit && !empty($room['images'])): ?>
        <div class="existing-images">
          <?php foreach ($room['images'] as $image): ?>
            <label class="existing-image">
              <img src="<?= e($image['path']) ?>" alt="Ảnh hiện tại">
              <?php if (!empty($image['id'])): ?><span><input type="checkbox" name="remove_images[]" value="<?= (int) $image['id'] ?>"> Xóa ảnh</span><?php endif ?>
            </label>
          <?php endforeach ?>
        </div>
      <?php endif ?>
      <label>Thêm ảnh mới (tối đa 8 ảnh, JPG/PNG/WEBP, 5 MB mỗi ảnh)
        <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
      </label>
    </div>
    <div class="form-actions"><button class="button" type="submit"><?= $isEdit ? 'Lưu thay đổi' : 'Đăng phòng' ?></button><a class="button button-light" href="index.php?r=landlord-rooms">Hủy</a></div>
  </form>
</section>
