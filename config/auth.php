<?php
// Hàm dùng chung cho cả nhóm: phiên đăng nhập, phân quyền, CSRF, hiển thị view
function current_user(): ?array { return $_SESSION['user'] ?? null; }

function has_role(?array $user, string ...$roles): bool
{
    return $user !== null && in_array($user['role'], $roles, true);
}

function redirect(string $route): void
{
    header('Location: index.php?r=' . $route);
    exit;
}

// Gọi require_role('landlord') ở đầu trang cần phân quyền
function require_role(string ...$roles): void
{
    if (current_user() === null) redirect('login');
    if ($roles && !has_role(current_user(), ...$roles)) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập trang này.');
    }
}

function e(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function view(string $name, array $data = []): void
{
    $viewFile = __DIR__ . '/../app/views/' . $name . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException('Không tìm thấy giao diện được yêu cầu.');
    }

    extract($data, EXTR_SKIP);
    require __DIR__ . '/../app/views/layout/header.php';
    require $viewFile;
    require __DIR__ . '/../app/views/layout/footer.php';
}
