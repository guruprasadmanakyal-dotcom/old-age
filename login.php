<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) {
    $role = current_user()['role'];
    redirect($role === 'admin' ? 'admin/dashboard.php' : ($role === 'home_admin' ? 'home_admin/dashboard.php' : 'volunteer/dashboard.php'));
}
$pageTitle = 'Log in';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Email or password is incorrect.';
    } elseif ($user['status'] !== 'active') {
        $error = $user['role'] === 'home_admin' && $user['status'] === 'pending'
            ? 'Your home registration is awaiting super-admin approval.'
            : 'This account is currently unavailable. Please contact the portal administrator.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['full_name'], 'email' => $user['email'], 'role' => $user['role']];
        $destination = $user['role'] === 'admin' ? 'admin/dashboard.php' : ($user['role'] === 'home_admin' ? 'home_admin/dashboard.php' : 'volunteer/dashboard.php');
        redirect($destination);
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="container auth-wrap"><div class="auth-card"><div class="text-center mb-4"><div class="auth-icon"><i class="fa-solid fa-right-to-bracket"></i></div><h1 class="h2">Welcome back</h1><p class="text-secondary">Log in to continue to CareConnect.</p></div><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><form method="post"><?= csrf_field() ?><div class="mb-3"><label class="form-label" for="email">Email address</label><input id="email" class="form-control" type="email" name="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>"></div><div class="mb-3"><label class="form-label" for="password">Password</label><input id="password" class="form-control" type="password" name="password" required autocomplete="current-password"></div><button class="btn btn-success w-100 btn-lg">Log in</button></form><hr><p class="text-center mb-2">New volunteer? <a href="<?= e(url('register.php')) ?>">Create an account</a></p><p class="text-center mb-0 small"><a href="<?= e(url('home_register.php')) ?>">Register an old age home</a></p></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
