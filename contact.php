<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Contact us';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));
    if ($name === '' || mb_strlen($name) > 120) $errors[] = 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($subject === '' || mb_strlen($subject) > 180) $errors[] = 'Please enter a subject.';
    if ($message === '' || mb_strlen($message) > 5000) $errors[] = 'Please enter a message under 5,000 characters.';
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO contact_messages (name,email,subject,message) VALUES (?,?,?,?)');
        $stmt->execute([$name, $email, $subject, $message]);
        flash('success', 'Thank you for reaching out. Your message has been received.');
        redirect('contact.php');
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container"><span class="section-kicker">We are here to help</span><h1>Contact our team</h1><p>Questions about volunteering or registering a home? Send us a note.</p></div></section>
<section class="container section-space"><div class="row g-5"><div class="col-lg-5"><h2 class="h3">Let’s connect</h2><p class="text-secondary">Our community team can help you get started and find the right way to participate.</p><p><i class="fa-regular fa-envelope text-success me-2"></i>hello@careconnect.local</p><p><i class="fa-solid fa-clock text-success me-2"></i>Monday–Friday, 9:00 AM–5:00 PM</p></div><div class="col-lg-7"><form class="form-card" method="post"><?= csrf_field() ?><?php if ($errors): ?><div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div><?php endif; ?><div class="row g-3"><div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" maxlength="120" required value="<?= e($_POST['name'] ?? '') ?>"></div><div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></div><div class="col-12"><label class="form-label">Subject</label><input class="form-control" name="subject" maxlength="180" required value="<?= e($_POST['subject'] ?? '') ?>"></div><div class="col-12"><label class="form-label">Message</label><textarea class="form-control" name="message" rows="5" maxlength="5000" required><?= e($_POST['message'] ?? '') ?></textarea></div><div class="col-12"><button class="btn btn-success">Send message <i class="fa-solid fa-paper-plane ms-1"></i></button></div></div></form></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
