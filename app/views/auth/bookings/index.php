
<?php
$rooms = $rooms ?? [];
$bookings = $bookings ?? [];
$error = $error ?? null;
$message = $message ?? null;
?>

<style>
.booking-container {
    max-width: 1100px;
    margin: 30px auto;
    padding: 20px;
}
.booking-title {
    color: #198754;
    margin-bottom: 8px;
}
.booking-subtitle {
    color: #666;
    margin-bottom: 25px;
}
.room-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 20px;
}
.room-card {
    border: 1px solid #e5e5e5;
    border-radius: 12px;
    padding: 20px;
    background: #fff;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}
.room-card h3 {
    color: #198754;
    margin-top: 0;
}
.room-price {
    font-size: 21px;
    font-weight: bold;
    color: #dc3545;
}
.booking-form {
    margin-top: 18px;
    border-top: 1px solid #eee;
    padding-top: 15px;
}
.booking-form label {
    display: block;
    margin: 10px 0 5px;
    font-weight: 600;
}
.booking-form input,
.booking-form textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 7px;
}
.booking-button {
    width: 100%;
    margin-top: 15px;
    padding: 11px;
    border: none;
    border-radius: 7px;
    background: #198754;
    color: white;
    font-weight: bold;
    cursor: pointer;
}
.booking-button:hover {
    background: #146c43;
}
.notice {
    padding: 12px;
    margin-bottom: 18px;
    border-radius: 7px;
}
.notice-error {
    background: #f8d7da;
    color: #842029;
}
.notice-success {
    background: #d1e7dd;
    color: #0f5132;
}
.empty-message {
    padding: 25px;
    background: #f8f9fa;
    border-radius: 10px;
    text-align: center;
}
.booking-history {
    margin-top: 40px;
}
.booking-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}
.booking-table th,
.booking-table td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: left;
}
.booking-table th {
    background: #198754;
    color: white;
}
@media(max-width:600px) {
    .booking-container {
        padding: 12px;
    }
    .booking-table {
        font-size: 13px;
    }
}
</style>

<div class="booking-container">
    <h2 class="booking-title">Tìm phòng trọ</h2>
    <p class="booking-subtitle">
        Khám phá phòng trọ phù hợp và gửi yêu cầu đặt phòng.
    </p>

    <?php if ($error): ?>
        <div class="notice notice-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="notice notice-success">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($rooms)): ?>
        <div class="room-grid">
            <?php foreach ($rooms as $room): ?>
                <div class="room-card">
                    <h3><?= e($room['title']) ?></h3>

                    <p>
                        <strong>Địa chỉ:</strong>
                        <?= e($room['address']) ?>
                    </p>

                    <p>
                        <strong>Diện tích:</strong>
                        <?= e((string) ($room['area'] ?? 'Chưa cập nhật')) ?>
                        m²
                    </p>

                    <p>
                        <strong>Tiền cọc:</strong>
                        <?= number_format((float) $room['deposit'], 0, ',', '.') ?>
                        VNĐ
                    </p>

                    <p class="room-price">
                        <?= number_format((float) $room['price'], 0, ',', '.') ?>
                        VNĐ/tháng
                    </p>

                    <p><?= nl2br(e($room['description'] ?? '')) ?></p>

                    <form
                        class="booking-form"
                        method="POST"
                        action="index.php?r=booking-create"
                    >
                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="room_id"
                            value="<?= (int) $room['id'] ?>"
                        >

                        <label>Ngày nhận phòng</label>
                        <input
                            type="date"
                            name="check_in_date"
                            min="<?= date('Y-m-d') ?>"
                            required
                        >

                        <label>Ngày trả phòng (nếu có)</label>
                        <input
                            type="date"
                            name="check_out_date"
                        >

                        <label>Ghi chú</label>
                        <textarea
                            name="note"
                            rows="3"
                            placeholder="Nhập yêu cầu của bạn..."
                        ></textarea>

                        <button class="booking-button" type="submit">
                            Gửi yêu cầu đặt phòng
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-message">
            Hiện chưa có phòng trọ nào đang sẵn sàng cho thuê.
        </div>
    <?php endif; ?>

    <?php if (!empty($bookings)): ?>
        <div class="booking-history">
            <h2>Phòng trọ đã đặt</h2>

            <table class="booking-table">
                <thead>
                    <tr>
                        <th>Phòng</th>
                        <th>Ngày nhận</th>
                        <th>Ngày trả</th>
                        <th>Tiền cọc</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><?= e($booking['title']) ?></td>
                            <td><?= e($booking['check_in_date']) ?></td>
                            <td><?= e($booking['check_out_date'] ?? 'Chưa xác định') ?></td>
                            <td>
                                <?= number_format((float) $booking['deposit_amount'], 0, ',', '.') ?>
                                VNĐ
                            </td>
                            <td><?= e($booking['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
