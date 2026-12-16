<?php
class LandlordController
{
    public function __construct(private Room $rooms) {}

    public function dashboard(): void
    {
        require_role('landlord');
        $landlordId = (int) current_user()['id'];
        $stats = $this->rooms->countByStatus($landlordId);
        $result = $this->rooms->listForLandlord($landlordId, 1, 5);
        view('landlord/dashboard', ['stats' => $stats, 'rooms' => $result['items']]);
    }

    public function rooms(): void
    {
        require_role('landlord');
        $landlordId = (int) current_user()['id'];
        $status = $_GET['status'] ?? '';
        $filters = is_string($status) && $status !== '' ? ['status' => $status] : [];
        $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
        $result = $this->rooms->listForLandlord(
            $landlordId,
            max(1, $page ?: 1),
            20,
            $filters
        );
        view('landlord/rooms', [
            'result' => $result,
            'status' => $filters['status'] ?? '',
            'notice' => $this->notice(),
        ]);
    }

    private function notice(): ?string
    {
        foreach (['created' => 'Đã đăng phòng mới.', 'updated' => 'Đã cập nhật thông tin phòng.', 'deleted' => 'Đã xóa phòng.'] as $key => $message) {
            if (isset($_GET[$key])) {
                return $message;
            }
        }
        return null;
    }
}
