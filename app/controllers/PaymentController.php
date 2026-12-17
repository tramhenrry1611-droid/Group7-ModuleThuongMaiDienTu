
<?php

class PaymentController
{
    public function __construct(
        private PDO $db,
        private Payment $payments,
        private VNPayService $vnpay
    ) {}

    /**
     * Người thuê bắt đầu thanh toán VNPay.
     */
    public function checkout(): void
    {
        require_role('tenant');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Phương thức không được hỗ trợ.');
        }

        try {
            $bookingId = (int) ($_POST['booking_id'] ?? 0);
            $paymentType = $_POST['payment_type'] ?? 'deposit';

            if ($bookingId <= 0) {
                throw new InvalidArgumentException(
                    'Đơn đặt phòng không hợp lệ.'
                );
            }

            $paymentId = $this->payments->create(
                $bookingId,
                (int) current_user()['id'],
                $paymentType
            );

            $payment = $this->payments->findById($paymentId);

            if (!$payment) {
                throw new RuntimeException(
                    'Không tìm thấy khoản thanh toán.'
                );
            }

            $txnRef = 'PAY'
                . $paymentId
                . '_'
                . date('YmdHis')
                . '_'
                . bin2hex(random_bytes(4));

            $this->payments->createTransaction(
                $paymentId,
                $txnRef
            );

            $paymentUrl = $this->vnpay->createPaymentUrl(
                $txnRef,
                (float) $payment['amount'],
                'Thanh toan don dat phong #' . $bookingId,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            );

            header('Location: ' . $paymentUrl);
            exit;

        } catch (InvalidArgumentException $ex) {
            http_response_code(400);

            view('payments/error', [
                'message' => $ex->getMessage()
            ]);

        } catch (Throwable $ex) {
            error_log($ex->getMessage());

            http_response_code(500);

            view('payments/error', [
                'message' => 'Không thể khởi tạo thanh toán. Vui lòng thử lại.'
            ]);
        }
    }

    /**
     * VNPay chuyển người dùng về Return URL.
     * Không cập nhật trạng thái thanh toán tại đây.
     */
    public function paymentReturn(): void
    {
        $data = $_GET;

        if (!$this->vnpay->verifySignature($data)) {
            http_response_code(400);

            view('payments/result', [
                'success' => false,
                'message' => 'Chữ ký phản hồi VNPay không hợp lệ.'
            ]);

            return;
        }

        if (!$this->vnpay->verifyMerchantCode($data)) {
            http_response_code(400);

            view('payments/result', [
                'success' => false,
                'message' => 'Mã website VNPay không hợp lệ.'
            ]);

            return;
        }

        $txnRef = $this->vnpay->getTxnRef($data);

        if ($txnRef === '') {
            http_response_code(400);

            view('payments/result', [
                'success' => false,
                'message' => 'Thiếu mã giao dịch.'
            ]);

            return;
        }

        $transaction = $this->payments->findTransactionByRef($txnRef);

        if (!$transaction) {
            http_response_code(404);

            view('payments/result', [
                'success' => false,
                'message' => 'Không tìm thấy giao dịch thanh toán.'
            ]);

            return;
        }

        $returnedAmount = (int) ($data['vnp_Amount'] ?? 0);
        $expectedAmount = (int) round(
            (float) $transaction['amount'] * 100
        );

        if (
            $returnedAmount <= 0
            || $returnedAmount !== $expectedAmount
        ) {
            http_response_code(400);

            view('payments/result', [
                'success' => false,
                'message' => 'Số tiền giao dịch không khớp.'
            ]);

            return;
        }

        $success = $this->vnpay->isPaymentSuccess($data);

        view('payments/result', [
            'success' => $success,
            'message' => $success
                ? 'VNPay đã ghi nhận kết quả thành công. Hệ thống đang xác nhận giao dịch.'
                : 'Giao dịch chưa thành công hoặc đã bị hủy.',
            'txnRef' => $txnRef
        ]);
    }

    /**
     * VNPay gọi IPN bằng GET để thông báo kết quả.
     * Không yêu cầu đăng nhập và không dùng CSRF token.
     */
    public function paymentIpn(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $data = $_GET;

        // 1. Xác minh chữ ký.
        if (!$this->vnpay->verifySignature($data)) {
            $this->ipnResponse('97', 'Invalid signature');
        }

        // 2. Kiểm tra mã website.
        if (!$this->vnpay->verifyMerchantCode($data)) {
            $this->ipnResponse('97', 'Invalid merchant');
        }

        // 3. Kiểm tra mã giao dịch.
        $txnRef = $this->vnpay->getTxnRef($data);

        if ($txnRef === '') {
            $this->ipnResponse('01', 'Order not found');
        }

        $transaction = $this->payments->findTransactionByRef($txnRef);

        if (!$transaction) {
            $this->ipnResponse('01', 'Order not found');
        }

        // 4. Kiểm tra số tiền.
        $returnedAmount = (int) ($data['vnp_Amount'] ?? 0);

        $expectedAmount = (int) round(
            (float) $transaction['amount'] * 100
        );

        if (
            $returnedAmount <= 0
            || $returnedAmount !== $expectedAmount
        ) {
            $this->ipnResponse('04', 'Invalid amount');
        }

        // 5. Khóa giao dịch và cập nhật dữ liệu.
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT
                    t.id,
                    t.status,
                    t.amount,
                    t.payment_id,
                    p.status AS payment_status
                FROM transactions t
                JOIN payments p ON p.id = t.payment_id
                WHERE t.vnp_txn_ref = ?
                FOR UPDATE
            ");

            $stmt->execute([$txnRef]);
            $locked = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$locked) {
                $this->db->rollBack();
                $this->ipnResponse('01', 'Order not found');
            }

            // IPN đã được xử lý trước đó.
            if (
                $locked['status'] !== 'pending'
                || $locked['payment_status'] !== 'pending'
            ) {
                $this->db->rollBack();
                $this->ipnResponse('02', 'Order already processed');
            }

            // Kiểm tra lại số tiền trên bản ghi đã khóa.
            $lockedAmount = (int) round(
                (float) $locked['amount'] * 100
            );

            if ($returnedAmount !== $lockedAmount) {
                $this->db->rollBack();
                $this->ipnResponse('04', 'Invalid amount');
            }

            $isSuccess = $this->vnpay->isPaymentSuccess($data);

            $transactionStatus = $isSuccess ? 'success' : 'failed';
            $paymentStatus = $isSuccess ? 'paid' : 'failed';

            // 6. Cập nhật giao dịch VNPay.
            $stmt = $this->db->prepare("
                UPDATE transactions
                SET
                    vnp_transaction_no = ?,
                    vnp_bank_code = ?,
                    vnp_response_code = ?,
                    vnp_pay_date = ?,
                    vnp_order_info = ?,
                    status = ?,
                    raw_response = ?
                WHERE id = ?
                  AND status = 'pending'
            ");

            $rawResponse = json_encode(
                $data,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            $stmt->execute([
                $this->vnpay->getTransactionNo($data),
                $this->vnpay->getBankCode($data),
                $this->vnpay->getResponseCode($data),
                $this->vnpay->getPayDate($data),
                $data['vnp_OrderInfo'] ?? null,
                $transactionStatus,
                $rawResponse,
                $locked['id']
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'Không thể cập nhật giao dịch.'
                );
            }

            // 7. Cập nhật trạng thái khoản thanh toán.
            $stmt = $this->db->prepare("
                UPDATE payments
                SET
                    status = ?,
                    paid_at = CASE
                        WHEN ? = 'paid' THEN NOW()
                        ELSE NULL
                    END
                WHERE id = ?
                  AND status = 'pending'
            ");

            $stmt->execute([
                $paymentStatus,
                $paymentStatus,
                $locked['payment_id']
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'Không thể cập nhật khoản thanh toán.'
                );
            }

            $this->db->commit();

            $this->ipnResponse('00', 'Confirm Success');

        } catch (Throwable $ex) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log($ex->getMessage());

            $this->ipnResponse('99', 'Unknown error');
        }
    }

    /**
     * Người thuê xem lịch sử thanh toán.
     */
    public function history(): void
    {
        require_role('tenant');

        $history = $this->payments->history(
            (int) current_user()['id']
        );

        view('payments/history', [
            'payments' => $history
        ]);
    }

    /**
     * Phản hồi JSON cho VNPay.
     */
    private function ipnResponse(
        string $code,
        string $message
    ): void {
        echo json_encode([
            'RspCode' => $code,
            'Message' => $message
        ]);

        exit;
    }
}
