
<?php

class BookingController
{
    public function __construct(private Booking $bookings) {}

    // Người thuê xem danh sách phòng
    public function index(): void
    {
        require_role('tenant');

        view('bookings/index', [
            'rooms' => $this->bookings->availableRooms(),
            'bookings' => [],
            'error' => null,
            'message' => null
        ]);
    }

    // Người thuê gửi yêu cầu đặt phòng
    public function create(): void
    {
        require_role('tenant');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Phương thức không được hỗ trợ.');
        }

        try {
            $this->bookings->create(
                (int) current_user()['id'],
                (int) ($_POST['room_id'] ?? 0),
                $_POST['check_in_date'] ?? '',
                $_POST['check_out_date'] ?? null,
                trim($_POST['note'] ?? '')
            );

            redirect('my-bookings');

        } catch (InvalidArgumentException $ex) {
            view('bookings/index', [
                'rooms' => $this->bookings->availableRooms(),
                'bookings' => [],
                'error' => $ex->getMessage(),
                'message' => null
            ]);

        } catch (PDOException $ex) {
            error_log($ex->getMessage());

            view('bookings/index', [
                'rooms' => $this->bookings->availableRooms(),
                'bookings' => [],
                'error' => 'Không thể lưu yêu cầu đặt phòng. Vui lòng thử lại.',
                'message' => null
            ]);
        }
    }

    // Người thuê xem đơn đã đặt
    public function mine(): void
    {
        require_role('tenant');

        view('bookings/index', [
            'bookings' => $this->bookings->tenantBookings(
                (int) current_user()['id']
            ),
            'rooms' => [],
            'error' => null,
            'message' => null
        ]);
    }

    // Chủ trọ xem các yêu cầu đặt phòng
    public function landlord(): void
    {
        require_role('landlord');

        view('bookings/landlord', [
            'bookings' => $this->bookings->landlordBookings(
                (int) current_user()['id']
            ),
            'error' => null
        ]);
    }

    // Chủ trọ xác nhận hoặc từ chối
    public function updateStatus(): void
    {
        require_role('landlord');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Phương thức không được hỗ trợ.');
        }

        try {
            $this->bookings->updateStatus(
                (int) ($_POST['booking_id'] ?? 0),
                (int) current_user()['id'],
                $_POST['status'] ?? ''
            );

            redirect('landlord-bookings');

        } catch (InvalidArgumentException $ex) {
            http_response_code(400);
            exit($ex->getMessage());

        } catch (PDOException $ex) {
            error_log($ex->getMessage());

            http_response_code(500);
            exit('Có lỗi khi cập nhật yêu cầu đặt phòng.');
        }
    }
}
