
<?php

class Payment
{
    public function __construct(private PDO $db) {}

    /**
     * Tạo khoản thanh toán từ dữ liệu đơn đặt phòng.
     * Không nhận số tiền từ trình duyệt.
     */
    public function create(
        int $bookingId,
        int $tenantId,
        string $paymentType = 'deposit'
    ): int {
        if (!in_array($paymentType, ['deposit', 'full', 'remaining'], true)) {
            throw new InvalidArgumentException('Loại thanh toán không hợp lệ.');
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("
                SELECT
                    b.id,
                    b.tenant_id,
                    b.deposit_amount,
                    b.total,
                    b.status
                FROM bookings b
                WHERE b.id = ?
                FOR UPDATE
            ");
            $stmt->execute([$bookingId]);

            $booking = $stmt->fetch();

            if (!$booking || (int) $booking['tenant_id'] !== $tenantId) {
                throw new InvalidArgumentException('Không tìm thấy đơn đặt phòng.');
            }

            if ($booking['status'] === 'cancelled') {
                throw new InvalidArgumentException('Đơn đặt phòng đã bị hủy.');
            }

            $amount = match ($paymentType) {
                'deposit' => (float) $booking['deposit_amount'],
                'full' => (float) $booking['total'],
                'remaining' => $this->remainingAmount($bookingId, (float) $booking['total']),
            };

            if ($amount <= 0) {
                throw new InvalidArgumentException('Số tiền thanh toán không hợp lệ.');
            }

            // Không tạo thêm khoản thanh toán cùng loại nếu đang chờ hoặc đã trả.
            $stmt = $this->db->prepare("
                SELECT id
                FROM payments
                WHERE booking_id = ?
                  AND payment_type = ?
                  AND status IN ('pending', 'paid')
                LIMIT 1
            ");
            $stmt->execute([$bookingId, $paymentType]);

            if ($stmt->fetch()) {
                throw new InvalidArgumentException(
                    'Đơn đã có khoản thanh toán cùng loại đang chờ hoặc đã hoàn tất.'
                );
            }

            $stmt = $this->db->prepare("
                INSERT INTO payments (
                    booking_id,
                    amount,
                    payment_type,
                    payment_method,
                    status
                )
                VALUES (?, ?, ?, 'vnpay', 'pending')
            ");
            $stmt->execute([$bookingId, $amount, $paymentType]);

            $paymentId = (int) $this->db->lastInsertId();

            $this->db->commit();

            return $paymentId;

        } catch (Throwable $ex) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $ex;
        }
    }

    /**
     * Tính số tiền còn phải thanh toán.
     */
    private function remainingAmount(int $bookingId, float $total): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(amount), 0)
            FROM payments
            WHERE booking_id = ?
              AND status = 'paid'
        ");
        $stmt->execute([$bookingId]);

        return max(0, $total - (float) $stmt->fetchColumn());
    }

    /**
     * Lấy thông tin khoản thanh toán.
     */
    public function findById(int $paymentId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                p.*,
                b.tenant_id,
                b.status AS booking_status,
                b.total AS booking_total
            FROM payments p
            JOIN bookings b ON b.id = p.booking_id
            WHERE p.id = ?
            LIMIT 1
        ");

        $stmt->execute([$paymentId]);

        $payment = $stmt->fetch();

        return $payment ?: null;
    }

    /**
     * Lấy khoản thanh toán thuộc người thuê.
     */
    public function findForTenant(int $paymentId, int $tenantId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                p.*,
                b.tenant_id,
                b.status AS booking_status,
                b.total AS booking_total
            FROM payments p
            JOIN bookings b ON b.id = p.booking_id
            WHERE p.id = ?
              AND b.tenant_id = ?
            LIMIT 1
        ");

        $stmt->execute([$paymentId, $tenantId]);

        $payment = $stmt->fetch();

        return $payment ?: null;
    }

    /**
     * Tạo bản ghi giao dịch VNPay.
     */
    public function createTransaction(
        int $paymentId,
        string $txnRef
    ): int {
        if ($txnRef === '') {
            throw new InvalidArgumentException('Mã giao dịch không được để trống.');
        }

        $payment = $this->findById($paymentId);

        if (!$payment || $payment['status'] !== 'pending') {
            throw new InvalidArgumentException('Khoản thanh toán không hợp lệ.');
        }

        $stmt = $this->db->prepare("
            INSERT INTO transactions (
                payment_id,
                vnp_txn_ref,
                amount,
                status
            )
            VALUES (?, ?, ?, 'pending')
        ");

        $stmt->execute([
            $paymentId,
            $txnRef,
            $payment['amount']
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Lấy giao dịch theo mã tham chiếu VNPay.
     */
    public function findTransactionByRef(string $txnRef): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                t.*,
                p.booking_id,
                p.payment_type,
                p.status AS payment_status
            FROM transactions t
            JOIN payments p ON p.id = t.payment_id
            WHERE t.vnp_txn_ref = ?
            LIMIT 1
        ");

        $stmt->execute([$txnRef]);

        $transaction = $stmt->fetch();

        return $transaction ?: null;
    }

    /**
     * Lịch sử thanh toán của người thuê.
     */
    public function history(int $tenantId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                p.*,
                b.check_in_date,
                b.check_out_date,
                b.status AS booking_status,
                r.title AS room_title,
                t.vnp_txn_ref,
                t.vnp_transaction_no,
                t.vnp_bank_code,
                t.status AS transaction_status
            FROM payments p
            JOIN bookings b ON b.id = p.booking_id
            JOIN rooms r ON r.id = b.room_id
            LEFT JOIN transactions t ON t.payment_id = p.id
            WHERE b.tenant_id = ?
            ORDER BY p.created_at DESC, t.created_at DESC
        ");

        $stmt->execute([$tenantId]);

        return $stmt->fetchAll();
    }
}
