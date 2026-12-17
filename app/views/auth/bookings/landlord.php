
<?php
$bookings = $bookings ?? [];
$error = $error ?? null;
?>

<style>
.landlord-bookings {
    max-width: 1150px;
    margin: 30px auto;
    padding: 20px;
}
.landlord-bookings h2 {
    color: #198754;
    margin-bottom: 8px;
}
.landlord-subtitle {
    color: #666;
    margin-bottom: 25px;
}
.booking-list {
    display: grid;
    gap: 18px;
}
.booking-item {
    padding: 20px;
    border: 1px solid #e5e5e5;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}
.booking-item h3 {
    color: #198754;
    margin-top: 0;
}
.booking-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 10px;
}
.booking-info p {
    margin: 5px 0;
}
.booking-status {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 20px;
    background: #fff3cd;
    color: #664d03;
    font-weight: bold;
}
.booking-actions {
    display: flex;
    gap: 10px;
    margin-top: 18px;
}
.booking-actions form {
    margin: 0;
}
.booking-actions button {
    padding: 10px 18px;
    border: none;
    border-radius: 7px;
    color: white;
    cursor: pointer;
    font-weight: bold;
}
.btn-confirm {
    background: #198754;
}
.btn-reject {
    background: #dc3545;
}
.booking-empty {
    padding: 30px;
    text-align: center;
    background: #f8f9fa;
    border-radius: 10px;
}
@media(max-width: 600px) {
    .landlord-bookings {
        padding: 12px;
    }
    .booking-actions {
        flex-wrap: wrap;
    }
}
</style>

<div class="landlord-bookings">
    <h2>Quản lý yêu cầu đặt phòng</h2>

    <p class="landlord-subtitle">
        Theo dõi và xử lý yêu cầu thuê phòng từ người thuê.
    </p>

    <?php if ($error): ?>
        <p style="color: #dc3545;">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <?php if (empty($bookings)): ?>
        <div class="booking-empty">
            Hiện chưa có yêu cầu đặt phòng nào.
        </div>
    <?php else: ?>
        <div class="booking-list">
            <?php foreach ($bookings as $booking): ?>
                <div class="booking-item">
                    <h3><?= e($booking['title']) ?></h3>

                    <div class="booking-info">
                        <p>
                            <strong>Người thuê:</strong>
                            <?= e($booking['tenant_name']) ?>
                        </p>

                        <p>
                            <strong>Email:</strong>
                            <?= e($booking['tenant_email']) ?>
                        </p>

                        <p>
                            <strong>Điện thoại:</strong>
                            <?= e($booking['tenant_phone'] ?? 'Chưa cập nhật') ?>
                        </p>

                        <p>
                            <strong>Địa chỉ phòng:</strong>
                            <?= e($booking['address']) ?>
                        </p>

                        <p>
                            <strong>Ngày nhận phòng:</strong>
                            <?= e($booking['check_in_date']) ?>
                        </p>

                        <p>
                            <strong>Ngày trả phòng:</strong>
                            <?= e($booking['check_out_date'] ?? 'Chưa xác định') ?>
                        </p>

                        <p>
                            <strong>Tiền cọc:</strong>
                            <?= number_format((float) $booking['deposit_amount'], 0, ',', '.') ?>
                            VNĐ
                        </p>

                        <p>
                            <strong>Tổng tiền:</strong>
                            <?= number_format((float) $booking['total'], 0, ',', '.') ?>
                            VNĐ
                        </p>
                    </div>

                    <p>
                        <strong>Ghi chú:</strong>
                        <?= nl2br(e($booking['note'] ?? 'Không có')) ?>
                    </p>

                    <p>
                        <strong>Trạng thái:</strong>
                        <span class="booking-status">
                            <?= e($booking['status']) ?>
                        </span>
                    </p>

                    <?php if ($booking['status'] === 'pending'): ?>
                        <div class="booking-actions">
                            <form method="POST" action="index.php?r=booking-status">
                                <?= csrf_field() ?>
                                <input
                                    type="hidden"
                                    name="booking_id"
                                    value="<?= (int) $booking['id'] ?>"
                                >
                                <input
                                    type="hidden"
                                    name="status"
                                    value="confirmed"
                                >
                                <button class="btn-confirm" type="submit">
                                    Xác nhận đặt phòng
                                </button>
                            </form>

                            <form method="POST" action="index.php?r=booking-status"
                                  onsubmit="return confirm('Bạn có chắc muốn từ chối yêu cầu này?');">
                                <?= csrf_field() ?>
                                <input
                                    type="hidden"
                                    name="booking_id"
                                    value="<?= (int) $booking['id'] ?>"
                                >
                                <input
                                    type="hidden"
                                    name="status"
                                    value="cancelled"
                                >
                                <button class="btn-reject" type="submit">
                                    Từ chối yêu cầu
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
