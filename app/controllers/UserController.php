<?php
class UserController
{
    public function __construct(private User $users) {}

    public function profile(): void
    {
        require_role();
        $id = (int) current_user()['id'];
        $error = $message = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->users->updateProfile($id, $_POST['name'] ?? '', $_POST['phone'] ?? '');
                $message = 'Đã lưu thông tin.';
            } catch (InvalidArgumentException $ex) {
                $error = $ex->getMessage();
            }
        }
        view('profile', ['user' => $this->users->findById($id), 'error' => $error, 'message' => $message]);
    }

    public function index(): void
    {
        require_role('admin');
        view('users', ['users' => $this->users->all()]);
    }

    public function changeRole(): void
    {
        require_role('admin');
        $id = (int) ($_POST['id'] ?? 0);
        // Admin không tự hạ quyền của chính mình
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id !== (int) current_user()['id']) {
            $this->users->updateRole($id, $_POST['role'] ?? '');
        }
        redirect('users');
    }
}
