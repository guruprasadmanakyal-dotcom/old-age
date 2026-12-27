<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Care that brings us together';
$homes = db()->query("SELECT h.*, u.full_name AS administrator FROM old_age_homes h JOIN users u ON u.id=h.user_id WHERE h.status='approved' ORDER BY h.created_at DESC LIMIT 3")->fetchAll();
$activities = db()->query("SELECT a.*, h.name AS home_name FROM activities a LEFT JOIN old_age_homes h ON h.id=a.home_id WHERE a.status='active' AND a.activity_date >= CURDATE() ORDER BY a.activity_date LIMIT 3")->fetchAll();
$stats = [
    'volunteers' => (int)db()->query("SELECT COUNT(*) FROM users WHERE role='volunteer' AND status='active'")->fetchColumn(),
    'homes' => (int)db()->query("SELECT COUNT(*) FROM old_age_homes WHERE status='approved'")->fetchColumn(),
    'visits' => (int)db()->query("SELECT COUNT(*) FROM visit_requests WHERE status IN ('approved','completed')")->fetchColumn(),
];
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container">
        <div class="row align-items-center min-vh-75 g-5">
            <div class="col-lg-6">
                <span class="eyebrow"><i class="fa-solid fa-heart me-2"></i>Small moments. Lasting impact.</span>
                <h1 class="display-4 fw-bold mt-3">Bringing Smiles Through Care and Companionship</h1>
                <p class="lead text-secondary mt-3">Connect with a local elder-care home, share your time and talents, and help every generation feel seen and valued.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a class="btn btn-success btn-lg" href="<?= e(url('homes.php')) ?>">Explore Old Age Homes <i class="fa-solid fa-arrow-right ms-2"></i></a>
                    <a class="btn btn-outline-success btn-lg" href="<?= e(url('register.php')) ?>">Become a Volunteer</a>
                </div>
                <div class="hero-trust mt-4"><span><i class="fa-solid fa-circle-check text-success me-1"></i> Safe, approved homes</span><span><i class="fa-solid fa-circle-check text-success me-1"></i> Meaningful visits</span></div>
            </div>
            <div class="col-lg-6"><div class="hero-photo"><img src="https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&w=1200&q=85" alt="Older adults and volunteers enjoying time together"><div class="photo-note"><i class="fa-solid fa-heart text-danger me-2"></i>Care grows when we show up.</div></div></div>
        </div>
    </div>
</section>
<section class="container section-space">
    <div class="row align-items-center g-5">
        <div class="col-md-6"><img class="rounded-4 shadow-soft img-fluid" src="https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&w=1000&q=80" alt="Volunteer spending time with an older adult"></div>
        <div class="col-md-6"><span class="section-kicker">Our purpose</span><h2 class="section-heading">A little time can make a world of difference.</h2><p class="text-secondary">CareConnect makes it simple for volunteers and old age homes to find one another. Share a conversation, lead an activity, or lend a helping hand—at a time that works for everyone.</p><a class="text-success fw-semibold" href="<?= e(url('about.php')) ?>">Learn about our mission <i class="fa-solid fa-arrow-right ms-1"></i></a></div>
    </div>
</section>
<section class="section-tint section-space">
    <div class="container">
        <div class="text-center mb-5"><span class="section-kicker">How it works</span><h2 class="section-heading">Three steps to a meaningful connection</h2></div>
        <div class="row g-4">
            <?php foreach ([['fa-user-plus','Create your profile','Tell us about your interests and the times you are available.'],['fa-house-chimney-heart','Find a home','Explore approved homes near you and choose a visit that fits.'],['fa-people-group','Make a difference','Meet, share an activity, and build a friendship that matters.']] as $i => $step): ?>
            <div class="col-md-4"><div class="step-card h-100"><div class="step-icon"><i class="fa-solid <?= e($step[0]) ?>"></i></div><span class="step-number">0<?= $i + 1 ?></span><h3><?= e($step[1]) ?></h3><p><?= e($step[2]) ?></p></div></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="container section-space">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4"><div><span class="section-kicker">Our community</span><h2 class="section-heading mb-0">Featured homes</h2></div><a class="btn btn-outline-success" href="<?= e(url('homes.php')) ?>">See all homes</a></div>
    <div class="row g-4">
        <?php if (!$homes): ?><div class="col-12"><div class="empty-state">New homes are joining our community. Please check back soon.</div></div><?php endif; ?>
        <?php foreach ($homes as $home): ?><div class="col-md-4"><div class="card home-card h-100"><img src="<?= e(home_image($home['image_path'])) ?>" class="card-img-top" alt="<?= e($home['name']) ?>"><div class="card-body"><div class="small text-success mb-2"><i class="fa-solid fa-location-dot me-1"></i><?= e($home['city']) ?></div><h3 class="h5"><?= e($home['name']) ?></h3><p class="text-secondary"><?= e(mb_strimwidth($home['description'], 0, 115, '…')) ?></p><a href="<?= e(url('home_details.php?id=' . (int)$home['id'])) ?>" class="stretched-link">View home <i class="fa-solid fa-arrow-right ms-1"></i></a></div></div></div><?php endforeach; ?>
    </div>
</section>
<section class="section-tint section-space">
    <div class="container"><div class="d-flex flex-wrap justify-content-between align-items-end mb-4"><div><span class="section-kicker">Make a memory</span><h2 class="section-heading mb-0">Upcoming activities</h2></div><a class="btn btn-outline-success" href="<?= e(url('activities.php')) ?>">Explore activities</a></div>
        <div class="row g-4">
            <?php if (!$activities): ?><div class="col-12"><div class="empty-state">No activities are scheduled right now. Check again soon.</div></div><?php endif; ?>
            <?php foreach ($activities as $activity): ?><div class="col-md-4"><div class="activity-card h-100"><span class="activity-date"><?= e(date_label($activity['activity_date'], 'M j')) ?></span><h3 class="h5 mt-3"><?= e($activity['title']) ?></h3><p class="text-secondary"><?= e(mb_strimwidth($activity['description'], 0, 105, '…')) ?></p><div class="small text-secondary"><i class="fa-solid fa-location-dot me-1"></i><?= e($activity['home_name'] ?: $activity['location']) ?></div></div></div><?php endforeach; ?>
        </div>
    </div>
</section>
<section class="container section-space">
    <div class="stats-band row g-3 text-center">
        <div class="col-4"><strong><?= number_format($stats['volunteers']) ?>+</strong><span>Kind volunteers</span></div>
        <div class="col-4"><strong><?= number_format($stats['homes']) ?>+</strong><span>Approved homes</span></div>
        <div class="col-4"><strong><?= number_format($stats['visits']) ?>+</strong><span>Visits shared</span></div>
    </div>
</section>
<section class="container pb-5"><div class="quote-card"><i class="fa-solid fa-quote-left quote-icon"></i><blockquote>“The best part of the week is sitting together and hearing someone’s story. We both leave smiling.”</blockquote><div class="text-secondary">— A CareConnect volunteer</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
