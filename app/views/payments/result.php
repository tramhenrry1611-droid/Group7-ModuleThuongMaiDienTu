
<?php
$success = $success ?? false;
$message = $message ?? 'Chưa có thông tin kết quả thanh toán.';
$txnRef = $txnRef ?? '';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết quả thanh toán</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f8f5;
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            background: white;
            width: 90%;
            max-width: 480px;
            padding: 35px;
            border-radius: 14px;
            text-align: center;
            box-shadow: 0 4px 18px rgba(0,0,0,.08);
        }
        h2 { color: <?= $success ? '#198754' : '#dc3545' ?>; }
        p { color: #555; line-height: 1.6; }
        .txn { font-size: 13px; color: #777; }
        a {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 22px;
            background: #198754;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>
            <?= $success ? 'Thanh toán thành công' : 'Thanh toán chưa thành công' ?>
        </h2>

        <p>
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <?php if ($txnRef !== ''): ?>
            <p class="txn">
                Mã giao dịch:
                <?= htmlspecialchars($txnRef, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <a href="index.php?r=my-bookings">Quay lại đơn đặt phòng</a>
    </div>
</body>
</html>
