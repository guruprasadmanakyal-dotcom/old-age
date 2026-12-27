<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Register an old age home';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $homeName = trim((string)($_POST['home_name'] ?? ''));
    $adminName = trim((string)($_POST['administrator_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $residents = filter_var($_POST['residents'] ?? 0, FILTER_VALIDATE_INT);
    $facilities = trim((string)($_POST['facilities'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');
    if ($homeName === '' || mb_strlen($homeName) > 180 || $adminName === '') $errors[] = 'Enter the home and administrator names.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^[0-9+() .-]{7,30}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if ($address === '' || $city === '' || $description === '' || $facilities === '') $errors[] = 'Complete all home information fields.';
    if ($residents === false || $residents < 0 || $residents > 100000) $errors[] = 'Enter a valid resident count.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirmPassword) $errors[] = 'Passwords do not match.';
    if (!empty($_FILES['home_image']['name']) && $_FILES['home_image']['size'] > 3 * 1024 * 1024) $errors[] = 'Home image must be smaller than 3 MB.';
    if (!$errors) {
        $image = null;
        try {
            $image = upload_home_image('home_image');
            $pdo = db();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO users (full_name,email,phone,password_hash,role,status) VALUES (?,?,?,?,'home_admin','pending')");
            $stmt->execute([$adminName, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int)$pdo->lastInsertId();
            $stmt = $pdo->prepare("INSERT INTO old_age_homes (user_id,name,address,city,description,residents,facilities,image_path,status) VALUES (?,?,?,?,?,?,?,?, 'pending')");
            $stmt->execute([$userId, $homeName, $address, $city, $description, $residents, $facilities, $image]);
            $pdo->commit();
            flash('success', 'Home registration submitted. You can log in after the super administrator approves it.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if (db()->inTransaction()) db()->rollBack();
            if ($image && is_file(UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($image))) unlink(UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($image));
            $errors[] = $exception->getCode() === '23000' ? 'That administrator email is already registered.' : 'Registration could not be completed. Please try again.';
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space"><div class="row justify-content-center"><div class="col-lg-10"><div class="form-card"><div class="mb-4"><span class="section-kicker">Partner with us</span><h1 class="h2">Register an old age home</h1><p class="text-secondary">Submissions are reviewed by the portal administrator before appearing publicly.</p></div><?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><div class="row g-3">
<div class="col-md-6"><label class="form-label">Home name</label><input class="form-control" name="home_name" maxlength="180" required value="<?= e($_POST['home_name'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label">Administrator name</label><input class="form-control" name="administrator_name" maxlength="120" required value="<?= e($_POST['administrator_name'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" maxlength="30" required value="<?= e($_POST['phone'] ?? '') ?>"></div>
<div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" maxlength="255" required value="<?= e($_POST['address'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label">City</label><input class="form-control" name="city" maxlength="100" required value="<?= e($_POST['city'] ?? '') ?>"></div>
<div class="col-md-6"><label class="form-label">Number of residents</label><input class="form-control" type="number" min="0" name="residents" required value="<?= e($_POST['residents'] ?? '0') ?>"></div>
<div class="col-12"><label class="form-label">Description</label><textarea class="form-control" rows="3" name="description" required><?= e($_POST['description'] ?? '') ?></textarea></div>
<div class="col-md-6"><label class="form-label">Facilities</label><textarea class="form-control" rows="2" name="facilities" required placeholder="Garden, library, activity room..."><?= e($_POST['facilities'] ?? '') ?></textarea></div>
<div class="col-md-6"><label class="form-label">Home image (JPG, PNG, WebP; up to 3 MB)</label><input class="form-control" type="file" name="home_image" accept="image/jpeg,image/png,image/webp"></div>
<div class="col-md-6"><label class="form-label">Password</label><input class="form-control" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
<div class="col-md-6"><label class="form-label">Confirm password</label><input class="form-control" type="password" name="confirm_password" minlength="8" required autocomplete="new-password"></div>
<div class="col-12"><button class="btn btn-success btn-lg">Submit for approval</button></div></div></form></div></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
