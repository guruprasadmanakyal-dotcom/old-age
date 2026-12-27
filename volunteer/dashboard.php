<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('volunteer');
$uid = (int)$user['id'];
$stmt = db()->prepare('SELECT * FROM volunteers WHERE user_id=?');
$stmt->execute([$uid]);
$profile = $stmt->fetch();
$stmt = db()->prepare("SELECT COUNT(*) FROM visit_requests WHERE volunteer_id=?");
$stmt->execute([$uid]); $totalVisits = (int)$stmt->fetchColumn();
$stmt = db()->prepare("SELECT COUNT(*) FROM visit_requests WHERE volunteer_id=? AND status='pending'");
$stmt->execute([$uid]); $pending = (int)$stmt->fetchColumn();
$stmt = db()->prepare("SELECT COUNT(*) FROM visit_requests WHERE volunteer_id=? AND status='approved' AND visit_date>=CURDATE()");
$stmt->execute([$uid]); $upcomingCount = (int)$stmt->fetchColumn();
$stmt = db()->prepare("SELECT v.*,h.name AS home_name FROM visit_requests v JOIN old_age_homes h ON h.id=v.home_id WHERE v.volunteer_id=? ORDER BY v.visit_date DESC,v.visit_time DESC LIMIT 5");
$stmt->execute([$uid]); $visits = $stmt->fetchAll();
$activities = db()->query("SELECT a.*, h.name AS home_name FROM activities a LEFT JOIN old_age_homes h ON h.id=a.home_id WHERE a.status='active' AND a.activity_date>=CURDATE() ORDER BY a.activity_date LIMIT 3")->fetchAll();
$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 4');
$stmt->execute([$uid]); $notifications = $stmt->fetchAll();
$homes = db()->query("SELECT id,name,address,city,facilities FROM old_age_homes WHERE status='approved' ORDER BY name LIMIT 3")->fetchAll();
$pageTitle = 'Volunteer dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="container dashboard-shell"><div class="d-flex flex-wrap justify-content-between align-items-center mb-4"><div><span class="section-kicker">Volunteer space</span><h1 class="dashboard-title h2">Welcome, <?= e($user['name']) ?>!</h1><p class="text-secondary mb-0">Your time and kindness make a real difference.</p></div><a class="btn btn-success mt-3 mt-md-0" href="<?= e(url('volunteer/find_homes.php')) ?>"><i class="fa-solid fa-magnifying-glass me-2"></i>Find a home</a></div>
<div class="row g-3 mb-4"><?php foreach ([['Visits',$totalVisits,'fa-calendar-check'],['Pending requests',$pending,'fa-hourglass-half'],['Upcoming visits',$upcomingCount,'fa-heart']] as $metric): ?><div class="col-md-4"><div class="stat-card"><span class="stat-icon"><i class="fa-solid <?= e($metric[2]) ?>"></i></span><span><?= e($metric[0]) ?></span><strong><?= (int)$metric[1] ?></strong></div></div><?php endforeach; ?></div>
<div class="row g-4"><div class="col-lg-8">
<div class="panel mb-4"><div class="d-flex justify-content-between align-items-center gap-2 mb-3"><div><span class="section-kicker">Explore nearby care</span><h2 class="h5 mb-0">Old age homes</h2></div><a href="<?= e(url('volunteer/find_homes.php')) ?>">View all homes</a></div>
<?php if (!$homes): ?><p class="text-secondary mb-0">No approved homes are listed yet.</p><?php else: ?><div class="row g-3"><?php foreach ($homes as $home): ?><div class="col-md-6"><article class="card home-card h-100"><div class="card-body"><h3 class="h5"><?= e($home['name']) ?></h3><p class="small text-secondary mb-2"><i class="fa-solid fa-location-dot me-1 text-success"></i><?= e($home['address']) ?>, <?= e($home['city']) ?></p><p class="mb-3"><strong>Facilities / needs:</strong><br><?= nl2br(e($home['facilities'])) ?></p><a class="btn btn-outline-success btn-sm me-1" href="<?= e(url('home_details.php?id=' . (int)$home['id'])) ?>">Details</a><a class="btn btn-success btn-sm" href="<?= e(url('volunteer/schedule_visit.php?home_id=' . (int)$home['id'])) ?>">Request visit</a></div></article></div><?php endforeach; ?></div><?php endif; ?></div>
<div class="panel mb-4"><div class="d-flex justify-content-between mb-3"><h2 class="h5 mb-0">Recent visits</h2><a href="<?= e(url('volunteer/my_visits.php')) ?>">View all</a></div><?php if (!$visits): ?><p class="text-secondary mb-0">No visits yet. Find a home and request your first visit.</p><?php else: ?><div class="table-responsive"><table class="table"><thead><tr><th>Home</th><th>Date</th><th>Status</th></tr></thead><tbody><?php foreach ($visits as $visit): ?><tr><td><?= e($visit['home_name']) ?></td><td><?= e(date_label($visit['visit_date'])) ?></td><td><?= status_badge($visit['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<div class="panel"><div class="d-flex justify-content-between mb-3"><h2 class="h5 mb-0">Activities near you</h2><a href="<?= e(url('volunteer/activities.php')) ?>">Browse</a></div><?php if (!$activities): ?><p class="text-secondary mb-0">No upcoming activities are listed right now.</p><?php else: ?><div class="row g-3"><?php foreach ($activities as $activity): ?><div class="col-md-4"><div class="activity-card h-100"><div class="activity-date"><?= e(date_label($activity['activity_date'],'M j')) ?></div><h3 class="h6 mt-3"><?= e($activity['title']) ?></h3><div class="small text-secondary"><?= e($activity['home_name'] ?: $activity['location']) ?></div></div></div><?php endforeach; ?></div><?php endif; ?></div></div>
<div class="col-lg-4"><div class="panel mb-4"><h2 class="h5">Your profile</h2><?php if ($profile): ?><p class="text-secondary mb-1"><?= e($profile['city']) ?></p><p class="small text-secondary"><?= e($profile['availability']) ?></p><?php endif; ?><a class="btn btn-outline-success btn-sm" href="<?= e(url('volunteer/profile.php')) ?>">Manage profile</a></div><div class="panel"><div class="d-flex justify-content-between mb-3"><h2 class="h5 mb-0">Notifications</h2><a href="<?= e(url('volunteer/notifications.php')) ?>">All</a></div><?php if (!$notifications): ?><p class="text-secondary mb-0">You are all caught up.</p><?php else: foreach ($notifications as $notification): ?><div class="notification-item <?= !$notification['is_read'] ? 'unread' : '' ?>"><strong><?= e($notification['title']) ?></strong><div class="small text-secondary"><?= e($notification['message']) ?></div></div><?php endforeach; endif; ?></div></div></div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
