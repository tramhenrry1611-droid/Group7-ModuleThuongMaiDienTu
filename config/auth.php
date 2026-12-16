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

function e(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function view(string $name, array $data = []): void
{
    extract($data);
    require __DIR__ . '/../app/views/auth/header.php';
    require __DIR__ . "/../app/views/auth/$name.php";
    echo '</main></body></html>';
}
