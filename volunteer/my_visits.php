<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user=require_role('volunteer');$uid=(int)$user['id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$id=filter_var($_POST['visit_id']??null,FILTER_VALIDATE_INT);
    if($id){$stmt=db()->prepare("UPDATE visit_requests SET status='cancelled' WHERE id=? AND volunteer_id=? AND status='pending'");$stmt->execute([$id,$uid]);if($stmt->rowCount()){flash('success','Pending visit request cancelled.');}else{flash('warning','Only your pending visit requests can be cancelled.');}}
    redirect('volunteer/my_visits.php');
}
$stmt=db()->prepare('SELECT v.*,h.name AS home_name,h.city FROM visit_requests v JOIN old_age_homes h ON h.id=v.home_id WHERE v.volunteer_id=? ORDER BY v.visit_date DESC,v.visit_time DESC');$stmt->execute([$uid]);$visits=$stmt->fetchAll();
$pageTitle='My visits';require dirname(__DIR__).'/includes/header.php';
?>
<section class="container dashboard-shell"><div class="d-flex justify-content-between align-items-center mb-4"><div><span class="section-kicker">Your schedule</span><h1 class="dashboard-title h2">My visits</h1></div><a href="<?=e(url('volunteer/schedule_visit.php'))?>" class="btn btn-success">Request a visit</a></div><div class="panel"><div class="table-responsive"><table class="table"><thead><tr><th>Home</th><th>Date & time</th><th>Purpose</th><th>Status</th><th>Action</th></tr></thead><tbody><?php if(!$visits):?><tr><td colspan="5" class="text-center text-secondary py-4">You have not requested any visits yet.</td></tr><?php endif;?><?php foreach($visits as $visit):?><tr><td><strong><?=e($visit['home_name'])?></strong><div class="small text-secondary"><?=e($visit['city'])?></div></td><td><?=e(date_label($visit['visit_date']))?><div class="small text-secondary"><?=e(date_label($visit['visit_time'],'g:i A'))?></div></td><td><?=e($visit['purpose'])?></td><td><?=status_badge($visit['status'])?><?php if($visit['admin_note']):?><div class="small text-secondary mt-1"><?=e($visit['admin_note'])?></div><?php endif;?></td><td><?php if($visit['status']==='pending'):?><form method="post"><?=csrf_field()?><input type="hidden" name="visit_id" value="<?=(int)$visit['id']?>"><button class="btn btn-outline-danger btn-sm" data-confirm="Cancel this pending visit request?">Cancel</button></form><?php else:?>—<?php endif;?></td></tr><?php endforeach;?></tbody></table></div></div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
