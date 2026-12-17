
<?php

class Booking
{
    public function __construct(private PDO $db) {}

    // Lấy danh sách phòng còn trống
    public function availableRooms(): array
    {
        $sql = "
            SELECT
                r.*,
                u.full_name AS landlord_name
            FROM rooms r
            JOIN users u ON u.id = r.landlord_id
            WHERE r.status = 'available'
            ORDER BY r.created_at DESC
        ";

        return $this->db->query($sql)->fetchAll();
    }

    // Người thuê tạo yêu cầu đặt phòng
    public function create(
        int $tenantId,
        int $roomId,
        string $checkIn,
        ?string $checkOut,
        string $note = ''
    ): int {
        $start = DateTime::createFromFormat('!Y-m-d', $checkIn);

        if (!$start || $start->format('Y-m-d') !== $checkIn) {
            throw new InvalidArgumentException(
                'Ngày nhận phòng không hợp lệ.'
            );
        }

        $today = new DateTime('today');

        if ($start < $today) {
            throw new InvalidArgumentException(
                'Ngày nhận phòng không được ở trong quá khứ.'
            );
        }

        if ($checkOut !== null && $checkOut !== '') {
            $end = DateTime::createFromFormat('!Y-m-d', $checkOut);

            if (
                !$end ||
                $end->format('Y-m-d') !== $checkOut ||
                $end <= $start
            ) {
                throw new InvalidArgumentException(
                    'Ngày trả phòng phải sau ngày nhận phòng.'
                );
            }
        } else {
            $checkOut = null;
        }

        $this->db->beginTransaction();

        try {
            // Khóa phòng để tránh hai yêu cầu cùng kiểm tra đồng thời
            $stmt = $this->db->prepare("
                SELECT id, price, deposit, status
                FROM rooms
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$roomId]);
            $room = $stmt->fetch();

            if (!$room || $room['status'] !== 'available') {
                throw new InvalidArgumentException(
                    'Phòng hiện không còn khả dụng.'
                );
            }

            // Kiểm tra yêu cầu đang chờ hoặc đã xác nhận bị trùng ngày
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM bookings
                WHERE room_id = ?
                  AND status IN ('pending', 'confirmed')
                  AND (
                      check_out_date IS NULL
                      OR check_out_date > ?
                  )
                  AND (
                      ? IS NULL
                      OR check_in_date < ?
                  )
            ");

            $stmt->execute([
                $roomId,
                $checkIn,
                $checkOut,
                $checkOut
            ]);

            if ((int) $stmt->fetchColumn() > 0) {
                throw new InvalidArgumentException(
                    'Phòng đã có yêu cầu đặt trong khoảng thời gian này.'
                );
            }

            // Lưu yêu cầu đặt phòng
            $stmt = $this->db->prepare("
                INSERT INTO bookings (
                    tenant_id,
                    room_id,
                    check_in_date,
                    check_out_date,
                    deposit_amount,
                    total,
                    status,
                    note
                )
                VALUES (?, ?, ?, ?, ?, ?, 'pending', ?)
            ");

            $stmt->execute([
                $tenantId,
                $roomId,
                $checkIn,
                $checkOut,
                $room['deposit'],
                $room['price'],
                $note
            ]);

            $bookingId = (int) $this->db->lastInsertId();

            $this->db->commit();

            return $bookingId;

        } catch (Throwable $ex) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $ex;
        }
    }

    // Danh sách đơn đặt phòng của người thuê
    public function tenantBookings(int $tenantId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                b.*,
                r.title,
                r.address,
                r.price
            FROM bookings b
            JOIN rooms r ON r.id = b.room_id
            WHERE b.tenant_id = ?
            ORDER BY b.created_at DESC
        ");

        $stmt->execute([$tenantId]);

        return $stmt->fetchAll();
    }

    // Danh sách đơn đặt phòng thuộc các phòng của chủ trọ
    public function landlordBookings(int $landlordId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                b.*,
                r.title,
                r.address,
                u.full_name AS tenant_name,
                u.email AS tenant_email,
                u.phone AS tenant_phone
            FROM bookings b
            JOIN rooms r ON r.id = b.room_id
            JOIN users u ON u.id = b.tenant_id
            WHERE r.landlord_id = ?
            ORDER BY b.created_at DESC
        ");

        $stmt->execute([$landlordId]);

        return $stmt->fetchAll();
    }

    // Chủ trọ xác nhận hoặc từ chối đơn
    public function updateStatus(
        int $bookingId,
        int $landlordId,
        string $status
    ): void {
        if (!in_array($status, ['confirmed', 'cancelled'], true)) {
            throw new InvalidArgumentException(
                'Trạng thái không hợp lệ.'
            );
        }

        $stmt = $this->db->prepare("
            UPDATE bookings b
            JOIN rooms r ON r.id = b.room_id
            SET b.status = ?
            WHERE b.id = ?
              AND r.landlord_id = ?
              AND b.status = 'pending'
        ");

        $stmt->execute([
            $status,
            $bookingId,
            $landlordId
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new InvalidArgumentException(
                'Không tìm thấy đơn hoặc đơn đã được xử lý.'
            );
        }
    }
}
