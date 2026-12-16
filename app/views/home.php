<section class="hero">
  <div class="container hero-content">
    <span class="eyebrow">Tìm chốn ở phù hợp với bạn</span>
    <h1>Phòng trọ tốt,<br><span>an tâm mỗi ngày.</span></h1>
    <p>Khám phá phòng trọ theo khu vực, mức giá và diện tích. Kết nối trực tiếp với chủ trọ.</p>
    <form class="search-panel" action="index.php" method="get">
      <input type="hidden" name="r" value="rooms">
      <label class="search-field"><span>Từ khóa</span><input name="q" placeholder="Tên phòng, đường phố..."></label>
      <label class="search-field"><span>Khu vực</span><input name="location" placeholder="Quận, thành phố..."></label>
      <label class="search-field"><span>Giá tối đa</span><input type="number" min="0" name="max_price" placeholder="VD: 5000000"></label>
      <button class="button" type="submit">Tìm phòng</button>
    </form>
    <div class="hero-hints"><span>✓ Thông tin rõ ràng</span><span>✓ Tìm kiếm linh hoạt</span><span>✓ Kết nối chủ trọ</span></div>
  </div>
</section>

<section class="section container">
  <div class="section-heading">
    <div><span class="eyebrow">Lựa chọn dành cho bạn</span><h2>Phòng trọ mới nhất</h2></div>
    <a class="text-link" href="index.php?r=rooms">Xem tất cả <span aria-hidden="true">→</span></a>
  </div>
  <?php if ($rooms): ?>
    <div class="room-grid">
      <?php foreach ($rooms as $room): ?>
        <?php require __DIR__ . '/rooms/_card.php'; ?>
      <?php endforeach ?>
    </div>
  <?php else: ?>
    <div class="empty-state"><div class="empty-icon">⌂</div><h3>Chưa có phòng được đăng</h3><p>Hãy quay lại sau để xem các tin mới.</p></div>
  <?php endif ?>
</section>

<section class="benefits" id="benefits">
  <div class="container">
    <div class="section-heading"><div><span class="eyebrow">Nhà Trọ Xanh</span><h2>Tìm phòng dễ dàng hơn</h2></div></div>
    <div class="benefit-grid">
      <article class="benefit-card"><span>⌕</span><h3>Tìm kiếm linh hoạt</h3><p>Lọc phòng theo địa điểm, giá thuê và diện tích phù hợp.</p></article>
      <article class="benefit-card"><span>✓</span><h3>Thông tin minh bạch</h3><p>Chi tiết phòng và trạng thái được cập nhật bởi chủ trọ.</p></article>
      <article class="benefit-card"><span>♡</span><h3>Kết nối trực tiếp</h3><p>Liên hệ chủ trọ để hỏi thêm thông tin trước khi quyết định.</p></article>
    </div>
  </div>
</section>
