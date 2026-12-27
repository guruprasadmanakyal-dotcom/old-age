<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_role('volunteer');
$city = trim((string)($_GET['city'] ?? '')); $q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT * FROM old_age_homes WHERE status='approved'"; $params=[];
if($city!==''){ $sql.=' AND city LIKE ?'; $params[]='%'.$city.'%';}
if($q!==''){ $sql.=' AND (name LIKE ? OR address LIKE ? OR description LIKE ?)'; array_push($params,'%'.$q.'%','%'.$q.'%','%'.$q.'%');}
$sql.=' ORDER BY name'; $stmt=db()->prepare($sql);$stmt->execute($params);$homes=$stmt->fetchAll();
$pageTitle='Find homes';require dirname(__DIR__).'/includes/header.php';
?>
<section class="container dashboard-shell"><div class="mb-4"><span class="section-kicker">Get involved</span><h1 class="dashboard-title h2">Find a home</h1><p class="text-secondary">Search approved homes and request a visit.</p></div><form class="search-panel row g-3 mb-4" method="get"><div class="col-md-5"><label class="form-label">Home or area</label><input class="form-control" name="q" value="<?=e($q)?>" placeholder="Search homes"></div><div class="col-md-4"><label class="form-label">City</label><input class="form-control" name="city" value="<?=e($city)?>" placeholder="City"></div><div class="col-md-3 d-flex align-items-end"><button class="btn btn-success w-100">Search</button></div></form><div class="row g-4"><?php if(!$homes): ?><div class="col-12"><div class="empty-state">No approved homes match your search.</div></div><?php endif; ?><?php foreach($homes as $home): ?><div class="col-md-6 col-lg-4"><article class="card home-card h-100"><img src="<?=e(home_image($home['image_path']))?>" class="card-img-top" alt="<?=e($home['name'])?>"><div class="card-body"><div class="small text-success"><?=e($home['city'])?></div><h2 class="h5 mt-2"><?=e($home['name'])?></h2><p class="text-secondary"><?=e(mb_strimwidth($home['description'],0,115,'…'))?></p><a class="btn btn-outline-success btn-sm me-2" href="<?=e(url('home_details.php?id='.(int)$home['id']))?>">Details</a><a class="btn btn-success btn-sm" href="<?=e(url('volunteer/schedule_visit.php?home_id='.(int)$home['id']))?>">Request visit</a></div></article></div><?php endforeach; ?></div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
