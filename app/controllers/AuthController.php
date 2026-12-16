<?php
class AuthController
{
    public function __construct(private User $users) {}

    public function register(): void
    {
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->users->create($_POST['name'] ?? '', $_POST['email'] ?? '', $_POST['password'] ?? '', $_POST['role'] ?? '');
                redirect('login');
            } catch (InvalidArgumentException $ex) {
                $error = $ex->getMessage();
            }
        }
        view('register', ['error' => $error]);
    }

    public function login(): void
    {
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $user = $this->users->verify($_POST['email'] ?? '', $_POST['password'] ?? '');
            if ($user) {
                session_regenerate_id(true);
                $_SESSION['user'] = $user;
                redirect('profile');
            }
            $error = 'Email hoặc mật khẩu không đúng.';
        }
        view('login', ['error' => $error]);
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $_SESSION = [];
            session_destroy();
        }
        redirect('login');
    }
}
