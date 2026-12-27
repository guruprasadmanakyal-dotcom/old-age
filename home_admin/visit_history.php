<?php
require_once dirname(__DIR__).'/includes/auth.php';
$user=require_role('home_admin');$home=home_for_user((int)$user['id']);
if(!$home||$home['status']!=='approved'){http_response_code(403);exit('Approved home access is required.');}
$hid=(int)$home['id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=filter_var($_POST['visit_id']??null,FILTER_VALIDATE_INT);
 if($id){$s=db()->prepare("UPDATE visit_requests SET status='completed' WHERE id=? AND home_id=? AND status='approved' AND visit_date<=CURDATE()");$s->execute([$id,$hid]);flash($s->rowCount()?'success':'warning',$s->rowCount()?'Visit marked completed.':'Only approved visits scheduled for today or earlier can be completed.');}
 redirect('home_admin/visit_history.php');
}
$s=db()->prepare("SELECT v.*,u.full_name,u.email FROM visit_requests v JOIN users u ON u.id=v.volunteer_id WHERE v.home_id=? AND (v.status IN ('completed','rejected','cancelled') OR (v.status='approved' AND v.visit_date<=CURDATE())) ORDER BY v.visit_date DESC,v.visit_time DESC");$s->execute([$hid]);$visits=$s->fetchAll();
$pageTitle='Visit history';require dirname(__DIR__).'/includes/header.php';
?>
<section class="container dashboard-shell"><div class="mb-4"><span class="section-kicker">Past visits</span><h1 class="dashboard-title h2">Visit history</h1></div><div class="panel"><div class="table-responsive"><table class="table"><thead><tr><th>Volunteer</th><th>Date and time</th><th>Purpose</th><th>Status</th><th></th></tr></thead><tbody><?php if(!$visits):?><tr><td colspan="5" class="text-center text-secondary">No completed or past visits yet.</td></tr><?php endif;?><?php foreach($visits as $v):?><tr><td><?=e($v['full_name'])?><div class="small text-secondary"><?=e($v['email'])?></div></td><td><?=e(date_label($v['visit_date']))?><div class="small text-secondary"><?=e(date_label($v['visit_time'],'g:i A'))?></div></td><td><?=e($v['purpose'])?></td><td><?=status_badge($v['status'])?></td><td><?php if($v['status']==='approved'):?><form method="post"><?=csrf_field()?><input type="hidden" name="visit_id" value="<?=(int)$v['id']?>"><button class="btn btn-primary btn-sm">Mark completed</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></div></section>
<?php require dirname(__DIR__).'/includes/footer.php';?>
