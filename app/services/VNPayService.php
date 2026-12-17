
<?php

class VNPayService
{
    private array $config;

    public function __construct(array $config)
    {
        $required = [
            'tmn_code',
            'hash_secret',
            'payment_url',
            'return_url'
        ];

        foreach ($required as $key) {
            if (empty($config[$key])) {
                throw new InvalidArgumentException(
                    "Thiếu cấu hình VNPay: {$key}"
                );
            }
        }

        $this->config = $config;
    }

    /**
     * Tạo URL thanh toán VNPay.
     * Số tiền đầu vào tính bằng VND.
     */
    public function createPaymentUrl(
        string $txnRef,
        float $amount,
        string $orderInfo,
        string $ipAddress
    ): string {
        if ($txnRef === '' || $amount <= 0) {
            throw new InvalidArgumentException(
                'Thông tin thanh toán không hợp lệ.'
            );
        }

        date_default_timezone_set('Asia/Ho_Chi_Minh');

        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $this->config['tmn_code'],
            'vnp_Amount' => (int) round($amount * 100),
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $txnRef,
            'vnp_OrderInfo' => $orderInfo,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => $this->config['return_url'],
            'vnp_IpAddr' => $ipAddress,
            'vnp_CreateDate' => date('YmdHis'),
            'vnp_ExpireDate' => date(
                'YmdHis',
                strtotime('+15 minutes')
            )
        ];

        ksort($params);

        $hashData = http_build_query(
            $params,
            '',
            '&',
            PHP_QUERY_RFC3986
        );

        $secureHash = hash_hmac(
            'sha512',
            $hashData,
            $this->config['hash_secret']
        );

        return $this->config['payment_url']
            . '?'
            . $hashData
            . '&vnp_SecureHash='
            . $secureHash;
    }

    /**
     * Xác minh chữ ký VNPay.
     * Chỉ sử dụng các tham số bắt đầu bằng vnp_.
     */
    public function verifySignature(array $data): bool
    {
        if (
            empty($data['vnp_SecureHash']) ||
            !is_string($data['vnp_SecureHash'])
        ) {
            return false;
        }

        $receivedHash = $data['vnp_SecureHash'];

        $vnpData = [];

        foreach ($data as $key => $value) {
            if (str_starts_with((string) $key, 'vnp_')) {
                $vnpData[$key] = $value;
            }
        }

        unset(
            $vnpData['vnp_SecureHash'],
            $vnpData['vnp_SecureHashType']
        );

        ksort($vnpData);

        $hashData = http_build_query(
            $vnpData,
            '',
            '&',
            PHP_QUERY_RFC3986
        );

        $calculatedHash = hash_hmac(
            'sha512',
            $hashData,
            $this->config['hash_secret']
        );

        return hash_equals(
            $calculatedHash,
            $receivedHash
        );
    }

    /**
     * Kiểm tra mã website VNPay.
     */
    public function verifyMerchantCode(array $data): bool
    {
        return isset($data['vnp_TmnCode'])
            && hash_equals(
                (string) $this->config['tmn_code'],
                (string) $data['vnp_TmnCode']
            );
    }

    /**
     * Kiểm tra giao dịch thành công.
     */
    public function isPaymentSuccess(array $data): bool
    {
        return isset(
            $data['vnp_ResponseCode'],
            $data['vnp_TransactionStatus']
        )
            && $data['vnp_ResponseCode'] === '00'
            && $data['vnp_TransactionStatus'] === '00';
    }

    public function getResponseCode(array $data): string
    {
        return (string) ($data['vnp_ResponseCode'] ?? '');
    }

    public function getTransactionNo(array $data): ?string
    {
        return isset($data['vnp_TransactionNo'])
            ? (string) $data['vnp_TransactionNo']
            : null;
    }

    public function getBankCode(array $data): ?string
    {
        return isset($data['vnp_BankCode'])
            ? (string) $data['vnp_BankCode']
            : null;
    }

    public function getTxnRef(array $data): string
    {
        return (string) ($data['vnp_TxnRef'] ?? '');
    }

    public function getAmount(array $data): float
    {
        return isset($data['vnp_Amount'])
            ? ((float) $data['vnp_Amount'] / 100)
            : 0;
    }

    public function getPayDate(array $data): ?string
    {
        if (empty($data['vnp_PayDate'])) {
            return null;
        }

        return (string) $data['vnp_PayDate'];
    }

    public function getReturnUrl(): string
    {
        return $this->config['return_url'];
    }
}
