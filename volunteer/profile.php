<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('volunteer');
$uid = (int)$user['id'];
$stmt = db()->prepare('SELECT u.full_name,u.email,u.phone,v.* FROM users u JOIN volunteers v ON v.user_id=u.id WHERE u.id=?');
$stmt->execute([$uid]); $profile = $stmt->fetch();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['full_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $gender = trim((string)($_POST['gender'] ?? ''));
    $age = filter_var($_POST['age'] ?? null, FILTER_VALIDATE_INT);
    $interests = trim((string)($_POST['interests'] ?? ''));
    $availability = trim((string)($_POST['availability'] ?? ''));
    $newPassword = (string)($_POST['new_password'] ?? '');
    if ($name === '' || !preg_match('/^[0-9+() .-]{7,30}$/', $phone) || !$age || $age < 18 || $age > 100 || $address === '' || $city === '' || $gender === '' || $interests === '' || $availability === '') $errors[] = 'Please complete all fields with valid values.';
    if ($newPassword !== '' && strlen($newPassword) < 8) $errors[] = 'New password must be at least 8 characters.';
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE users SET full_name=?,phone=? WHERE id=?'); $stmt->execute([$name,$phone,$uid]);
        $stmt = $pdo->prepare('UPDATE volunteers SET age=?,gender=?,address=?,city=?,interests=?,availability=? WHERE user_id=?');
        $stmt->execute([$age,$gender,$address,$city,$interests,$availability,$uid]);
        if ($newPassword !== '') { $stmt = $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?'); $stmt->execute([password_hash($newPassword,PASSWORD_DEFAULT),$uid]); }
        $pdo->commit();
        $_SESSION['user']['name'] = $name;
        flash('success','Your profile has been updated.');
        redirect('volunteer/profile.php');
    }
}
$pageTitle = 'My profile'; require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container dashboard-shell"><div class="mb-4"><span class="section-kicker">Your account</span><h1 class="dashboard-title h2">My profile</h1></div><div class="row"><div class="col-lg-8"><form class="form-card" method="post"><?= csrf_field() ?><?php if($errors): ?><div class="alert alert-danger"><?= e(implode(' ',$errors)) ?></div><?php endif; ?><div class="row g-3">
<div class="col-md-6"><label class="form-label">Full name</label><input class="form-control" name="full_name" required value="<?= e($_POST['full_name'] ?? $profile['full_name']) ?>"></div><div class="col-md-6"><label class="form-label">Email</label><input class="form-control" value="<?= e($profile['email']) ?>" disabled></div>
<div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" required value="<?= e($_POST['phone'] ?? $profile['phone']) ?>"></div><div class="col-md-3"><label class="form-label">Age</label><input class="form-control" type="number" min="18" max="100" name="age" required value="<?= e($_POST['age'] ?? $profile['age']) ?>"></div><div class="col-md-3"><label class="form-label">Gender</label><input class="form-control" name="gender" required value="<?= e($_POST['gender'] ?? $profile['gender']) ?>"></div>
<div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" required value="<?= e($_POST['address'] ?? $profile['address']) ?>"></div><div class="col-md-6"><label class="form-label">City</label><input class="form-control" name="city" required value="<?= e($_POST['city'] ?? $profile['city']) ?>"></div><div class="col-md-6"><label class="form-label">Availability</label><input class="form-control" name="availability" required value="<?= e($_POST['availability'] ?? $profile['availability']) ?>"></div>
<div class="col-12"><label class="form-label">Interests</label><textarea class="form-control" name="interests" rows="3" required><?= e($_POST['interests'] ?? $profile['interests']) ?></textarea></div><div class="col-md-6"><label class="form-label">New password (optional)</label><input class="form-control" type="password" name="new_password" minlength="8" autocomplete="new-password"></div><div class="col-12"><button class="btn btn-success">Save profile</button></div></div></form></div></div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
