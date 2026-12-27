<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Volunteer registration';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $age = filter_var($_POST['age'] ?? null, FILTER_VALIDATE_INT);
    $gender = trim((string)($_POST['gender'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $interests = trim((string)($_POST['interests'] ?? ''));
    $availability = trim((string)($_POST['availability'] ?? ''));
    if ($name === '' || mb_strlen($name) > 120) $errors[] = 'Enter your full name (up to 120 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^[0-9+() .-]{7,30}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (!$age || $age < 18 || $age > 100) $errors[] = 'Volunteers must be between 18 and 100 years old.';
    if ($gender === '' || $address === '' || $city === '' || $interests === '' || $availability === '') $errors[] = 'Complete all profile fields.';
    if (!$errors) {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO users (full_name,email,phone,password_hash,role,status) VALUES (?,?,?,?,'volunteer','active')");
            $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int)$pdo->lastInsertId();
            $stmt = $pdo->prepare('INSERT INTO volunteers (user_id,age,gender,address,city,interests,availability) VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$userId, $age, $gender, $address, $city, $interests, $availability]);
            $pdo->commit();
            flash('success', 'Your volunteer account is ready. Please log in.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if (db()->inTransaction()) db()->rollBack();
            $errors[] = $exception->getCode() === '23000' ? 'That email address is already registered.' : 'Registration could not be completed. Please try again.';
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space"><div class="row justify-content-center"><div class="col-lg-9"><div class="form-card"><div class="mb-4"><span class="section-kicker">Join the community</span><h1 class="h2">Volunteer registration</h1><p class="text-secondary mb-0">Tell us a little about yourself and how you would like to help.</p></div><?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="row g-3">
<div class="col-md-6"><label class="form-label">Full name</label><input class="form-control" name="full_name" maxlength="120" required value="<?= e($_POST['full_name'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label">Phone number</label><input class="form-control" name="phone" maxlength="30" required value="<?= e($_POST['phone'] ?? '') ?>"></div>
<div class="col-md-3"><label class="form-label">Age</label><input class="form-control" type="number" name="age" min="18" max="100" required value="<?= e($_POST['age'] ?? '') ?>"></div>
<div class="col-md-3"><label class="form-label">Gender</label><select class="form-select" name="gender" required><option value="">Select</option><?php foreach (['Woman','Man','Non-binary','Prefer not to say','Self-describe'] as $option): ?><option <?= ($_POST['gender'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?></select></div>
<div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" maxlength="255" required value="<?= e($_POST['address'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label">City</label><input class="form-control" name="city" maxlength="100" required value="<?= e($_POST['city'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label">Availability</label><input class="form-control" name="availability" maxlength="120" placeholder="e.g. Weekends, mornings" required value="<?= e($_POST['availability'] ?? '') ?>"></div>
<div class="col-12"><label class="form-label">Interests</label><textarea class="form-control" name="interests" rows="2" required placeholder="Reading, music, games, conversation..."><?= e($_POST['interests'] ?? '') ?></textarea></div>
<div class="col-md-6"><label class="form-label">Password</label><input class="form-control" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
<div class="col-md-6"><label class="form-label">Confirm password</label><input class="form-control" type="password" name="confirm_password" minlength="8" required autocomplete="new-password"></div>
<div class="col-12"><button class="btn btn-success btn-lg">Create volunteer account</button></div></div></form></div></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
