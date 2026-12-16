<section class="container page-section">
  <div class="page-heading"><span class="eyebrow">Khám phá nơi ở tiếp theo</span><h1>Danh sách phòng trọ</h1><p>Tìm kiếm và lọc phòng theo nhu cầu của bạn.</p></div>
  <form class="filter-panel" action="index.php" method="get">
    <input type="hidden" name="r" value="rooms">
    <label>Từ khóa<input name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Tên phòng, địa chỉ"></label>
    <label>Khu vực<input name="location" value="<?= e($filters['location'] ?? '') ?>" placeholder="Quận, thành phố"></label>
    <label>Giá từ<input type="number" min="0" name="min_price" value="<?= e($filters['min_price'] ?? '') ?>" placeholder="đ/tháng"></label>
    <label>Đến giá<input type="number" min="0" name="max_price" value="<?= e($filters['max_price'] ?? '') ?>" placeholder="đ/tháng"></label>
    <label>Diện tích từ<input type="number" min="0" step="0.1" name="min_area" value="<?= e($filters['min_area'] ?? '') ?>" placeholder="m²"></label>
    <label>Đến diện tích<input type="number" min="0" step="0.1" name="max_area" value="<?= e($filters['max_area'] ?? '') ?>" placeholder="m²"></label>
    <label>Sắp xếp<select name="sort">
      <option value="newest" <?= ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
      <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
      <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
    </select></label>
    <div class="filter-actions"><button class="button" type="submit">Áp dụng bộ lọc</button><a class="button button-light" href="index.php?r=rooms">Xóa lọc</a></div>
  </form>

  <div class="results-heading"><strong><?= (int) $result['total'] ?> phòng đang trống</strong></div>
  <?php if ($result['items']): ?>
    <div class="room-grid">
      <?php foreach ($result['items'] as $room): ?>
        <?php require __DIR__ . '/_card.php'; ?>
      <?php endforeach ?>
    </div>
    <?php if ($result['pages'] > 1): ?>
      <nav class="pagination" aria-label="Phân trang">
        <?php for ($page = 1; $page <= $result['pages']; $page++): ?>
          <?php $query = http_build_query(array_merge(['r' => 'rooms'], $filters, ['page' => $page])); ?>
          <a class="<?= $page === $result['page'] ? 'active' : '' ?>" href="index.php?<?= e($query) ?>"><?= $page ?></a>
        <?php endfor ?>
      </nav>
    <?php endif ?>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">⌕</div><h3>Không tìm thấy phòng phù hợp</h3><p>Hãy thử thay đổi từ khóa hoặc bộ lọc.</p></div>
  <?php endif ?>
</section>
