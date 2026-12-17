
<?php
$payments = $payments ?? [];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử thanh toán</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f8f5;
            margin: 0;
            padding: 30px 15px;
        }
        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(0,0,0,.06);
        }
        h2 { color: #198754; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        th {
            background: #eaf5ee;
            color: #246b45;
        }
        .paid { color: #198754; font-weight: bold; }
        .failed { color: #dc3545; font-weight: bold; }
        .pending { color: #d18b00; font-weight: bold; }
        .other { color: #666; font-weight: bold; }
        .empty {
            padding: 25px;
            text-align: center;
            color: #777;
        }
        a {
            display: inline-block;
            margin-top: 20px;
            padding: 11px 18px;
            background: #198754;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }
        @media (max-width: 650px) {
            .table-wrap { overflow-x: auto; }
            table { min-width: 700px; }
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Lịch sử thanh toán</h2>

    <?php if (empty($payments)): ?>
        <div class="empty">
            Bạn chưa có giao dịch thanh toán nào.
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mã thanh toán</th>
                        <th>Mã đặt phòng</th>
                        <th>Loại thanh toán</th>
                        <th>Số tiền</th>
                        <th>Phương thức</th>
                        <th>Trạng thái</th>
                        <th>Ngày tạo</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($payments as $payment): ?>
                    <?php
                    $status = $payment['status'] ?? '';
                    $statusLabels = [
                        'pending' => 'Đang xử lý',
                        'paid' => 'Đã thanh toán',
                        'failed' => 'Thất bại',
                        'refunded' => 'Đã hoàn tiền'
                    ];
                    $typeLabels = [
                        'deposit' => 'Tiền cọc',
                        'full' => 'Thanh toán toàn bộ',
                        'remaining' => 'Thanh toán còn lại'
                    ];
                    $statusClass = in_array($status, ['paid', 'failed', 'pending'], true)
                        ? $status
                        : 'other';
                    ?>
                    <tr>
                        <td><?= (int) ($payment['id'] ?? 0) ?></td>
                        <td><?= (int) ($payment['booking_id'] ?? 0) ?></td>
                        <td>
                            <?= htmlspecialchars(
                                $typeLabels[$payment['payment_type'] ?? ''] ?? 'Khác',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                        <td>
                            <?= number_format((float) ($payment['amount'] ?? 0), 0, ',', '.') ?> VNĐ
                        </td>
                        <td>
                            <?= htmlspecialchars(
                                $payment['payment_method'] ?? 'VNPay',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                        <td class="<?= $statusClass ?>">
                            <?= htmlspecialchars(
                                $statusLabels[$status] ?? $status,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars(
                                $payment['created_at'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <a href="index.php?r=my-bookings">Quay lại đơn đặt phòng</a>
</div>
</body>
</html>
