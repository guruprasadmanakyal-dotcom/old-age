<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Find old age homes';
$city = trim((string)($_GET['city'] ?? ''));
$search = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT h.* FROM old_age_homes h WHERE h.status='approved'";
$params = [];
if ($city !== '') { $sql .= ' AND h.city LIKE ?'; $params[] = '%' . $city . '%'; }
if ($search !== '') { $sql .= ' AND (h.name LIKE ? OR h.address LIKE ? OR h.description LIKE ?)'; array_push($params, '%' . $search . '%', '%' . $search . '%', '%' . $search . '%'); }
$sql .= ' ORDER BY h.name';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$homes = $stmt->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container"><span class="section-kicker">Find your community</span><h1>Discover homes near you</h1><p>Find an approved care home where you can share your time, interests, and kindness.</p></div></section>
<section class="container section-space">
    <form class="search-panel row g-3 mb-5" method="get">
        <div class="col-md-5"><label class="form-label" for="q">Home or location</label><input id="q" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Search by name, address, or details"></div>
        <div class="col-md-4"><label class="form-label" for="city">City</label><input id="city" class="form-control" name="city" value="<?= e($city) ?>" placeholder="e.g. Bengaluru"></div>
        <div class="col-md-3 d-flex align-items-end"><button class="btn btn-success w-100"><i class="fa-solid fa-magnifying-glass me-2"></i>Search homes</button></div>
    </form>
    <div class="row g-4">
        <?php if (!$homes): ?><div class="col-12"><div class="empty-state"><i class="fa-regular fa-face-frown fa-2x text-success mb-3"></i><h2 class="h4">No homes found</h2><p class="mb-0">Try a different city or search term.</p></div></div><?php endif; ?>
        <?php foreach ($homes as $home): ?><div class="col-md-6 col-lg-4"><article class="card home-card h-100"><img src="<?= e(home_image($home['image_path'])) ?>" class="card-img-top" alt="<?= e($home['name']) ?>"><div class="card-body"><div class="small text-success mb-2"><i class="fa-solid fa-location-dot me-1"></i><?= e($home['city']) ?></div><h2 class="h5"><?= e($home['name']) ?></h2><p class="text-secondary"><?= e(mb_strimwidth($home['description'], 0, 130, '…')) ?></p><a class="btn btn-outline-success btn-sm" href="<?= e(url('home_details.php?id=' . (int)$home['id'])) ?>">View details</a></div></article></div><?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
