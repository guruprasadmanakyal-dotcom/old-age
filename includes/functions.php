<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . ($path === '' ? '/' : '/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(400);
        exit('Invalid form token. Please go back, refresh the page, and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $notice = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $allowed = ['success', 'danger', 'warning', 'info'];
    $type = in_array($notice['type'], $allowed, true) ? $notice['type'] : 'info';
    echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">'
        . e($notice['message']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_role(string|array $roles): array
{
    $user = current_user();
    $allowed = (array)$roles;
    if (!$user) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
    if (!in_array($user['role'], $allowed, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
    return $user;
}

function notify(int $userId, string $title, string $message, ?string $link = null): void
{
    $statement = db()->prepare('INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)');
    $statement->execute([$userId, $title, $message, $link]);
}

function home_for_user(int $userId): ?array
{
    $statement = db()->prepare('SELECT * FROM old_age_homes WHERE user_id = ? LIMIT 1');
    $statement->execute([$userId]);
    $home = $statement->fetch();
    return $home ?: null;
}

function date_label(?string $date, string $format = 'M j, Y'): string
{
    if (!$date) {
        return '—';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : '—';
}

function status_badge(string $status): string
{
    $colors = [
        'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger',
        'completed' => 'primary', 'cancelled' => 'secondary', 'active' => 'success',
        'suspended' => 'secondary', 'approved_home' => 'success', 'pending_home' => 'warning',
    ];
    $display = str_replace('_', ' ', ucfirst($status));
    return '<span class="badge text-bg-' . e($colors[$status] ?? 'secondary') . '">' . e($display) . '</span>';
}

function upload_home_image(string $field): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024) {
        throw new RuntimeException('Image upload failed or exceeds the 3 MB limit.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Please upload a JPG, PNG, or WebP image.');
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('The home image upload folder could not be created.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . DIRECTORY_SEPARATOR . $name)) {
        throw new RuntimeException('The uploaded image could not be saved.');
    }
    return 'uploads/homes/' . $name;
}

function home_image(?string $image): string
{
    return $image ? url($image) : 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&w=900&q=80';
}

function page_title(string $title): string
{
    return e($title) . ' | CareConnect';
}
