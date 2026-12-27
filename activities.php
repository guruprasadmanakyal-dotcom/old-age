<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Activities and events';
$activities = db()->query("SELECT a.*, h.name AS home_name FROM activities a LEFT JOIN old_age_homes h ON h.id=a.home_id WHERE a.status='active' AND a.activity_date>=CURDATE() ORDER BY a.activity_date, a.activity_time")->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container"><span class="section-kicker">Make time meaningful</span><h1>Activities and events</h1><p>From a shared book to a music afternoon, find an activity that brings people together.</p></div></section>
<section class="container section-space"><div class="row g-4">
<?php if (!$activities): ?><div class="col-12"><div class="empty-state"><h2 class="h4">No upcoming activities</h2><p class="mb-0">New events will appear here as homes schedule them.</p></div></div><?php endif; ?>
<?php foreach ($activities as $activity): ?><div class="col-md-6 col-lg-4"><article class="activity-card h-100"><div class="activity-date"><?= e(date_label($activity['activity_date'], 'M j')) ?><small><?= e(date_label($activity['activity_date'], 'Y')) ?></small></div><h2 class="h5 mt-3"><?= e($activity['title']) ?></h2><p class="text-secondary"><?= e($activity['description']) ?></p><div class="small text-secondary mb-3"><div><i class="fa-regular fa-clock me-2"></i><?= e(date_label($activity['activity_time'], 'g:i A')) ?></div><div><i class="fa-solid fa-location-dot me-2"></i><?= e($activity['home_name'] ?: $activity['location']) ?></div></div><a class="btn btn-outline-success btn-sm" href="<?= e(url('login.php')) ?>">Log in to participate</a></article></div><?php endforeach; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
