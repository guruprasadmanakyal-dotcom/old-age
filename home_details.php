<?php
require_once __DIR__ . '/includes/functions.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = db()->prepare("SELECT h.*, u.full_name AS administrator, u.phone FROM old_age_homes h JOIN users u ON u.id=h.user_id WHERE h.id=? AND h.status='approved'");
$stmt->execute([$id ?: 0]);
$home = $stmt->fetch();
if (!$home) { http_response_code(404); $pageTitle = 'Home not found'; require __DIR__ . '/includes/header.php'; echo '<div class="container section-space"><div class="empty-state"><h1 class="h3">Home not found</h1><a href="' . e(url('homes.php')) . '">Back to homes</a></div></div>'; require __DIR__ . '/includes/footer.php'; exit; }
$pageTitle = $home['name'];
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space"><a class="text-success" href="<?= e(url('homes.php')) ?>"><i class="fa-solid fa-arrow-left me-2"></i>All homes</a><div class="row g-5 mt-1"><div class="col-lg-7"><img class="img-fluid rounded-4 shadow-soft home-detail-image" src="<?= e(home_image($home['image_path'])) ?>" alt="<?= e($home['name']) ?>"></div><div class="col-lg-5"><span class="section-kicker"><i class="fa-solid fa-location-dot me-1"></i><?= e($home['city']) ?></span><h1 class="section-heading"><?= e($home['name']) ?></h1><p class="text-secondary"><?= nl2br(e($home['description'])) ?></p><div class="detail-list"><p><i class="fa-solid fa-location-dot"></i><?= e($home['address']) ?>, <?= e($home['city']) ?></p><p><i class="fa-solid fa-people-roof"></i><?= (int)$home['residents'] ?> residents</p><p><i class="fa-solid fa-user-tie"></i>Administrator: <?= e($home['administrator']) ?></p><p><i class="fa-solid fa-list-check"></i>Facilities: <?= e($home['facilities']) ?></p></div><a class="btn btn-success btn-lg mt-2" href="<?= e(url('volunteer/schedule_visit.php?home_id=' . (int)$home['id'])) ?>">Request a visit</a><p class="small text-secondary mt-2">Volunteer login is required to send a visit request.</p></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
