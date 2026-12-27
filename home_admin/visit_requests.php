<?php
require_once dirname(__DIR__).'/includes/auth.php';
$user=require_role('home_admin');$home=home_for_user((int)$user['id']);
if(!$home||$home['status']!=='approved'){http_response_code(403);exit('Approved home access is required.');}
$hid=(int)$home['id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=filter_var($_POST['visit_id']??null,FILTER_VALIDATE_INT);$action=(string)($_POST['action']??'');$note=trim((string)($_POST['admin_note']??''));
 if(!$id||!in_array($action,['approve','reject'],true)||mb_strlen($note)>500){flash('danger','Invalid visit update.');redirect('home_admin/visit_requests.php');}
 $pdo=db();
 try{$pdo->beginTransaction();$lock=$pdo->prepare('SELECT id FROM old_age_homes WHERE id=? FOR UPDATE');$lock->execute([$hid]);
  $s=$pdo->prepare("SELECT * FROM visit_requests WHERE id=? AND home_id=? AND status='pending' FOR UPDATE");$s->execute([$id,$hid]);$visit=$s->fetch();
  if(!$visit)throw new RuntimeException('This request has already been updated or does not belong to your home.');
  $newStatus=$action==='approve'?'approved':'rejected';
  if($action==='approve'){$s=$pdo->prepare("SELECT COUNT(*) FROM visit_requests WHERE home_id=? AND visit_date=? AND visit_time=? AND status='approved' AND id<>?");$s->execute([$hid,$visit['visit_date'],$visit['visit_time'],$id]);if((int)$s->fetchColumn()>0)throw new RuntimeException('Another visit is already approved for this time.');}
  $s=$pdo->prepare('UPDATE visit_requests SET status=?,admin_note=? WHERE id=? AND home_id=?');$s->execute([$newStatus,$note?:null,$id,$hid]);
  notify((int)$visit['volunteer_id'],'Visit request '.$newStatus,'Your visit request for '.date_label($visit['visit_date']).' at '.date_label($visit['visit_time'],'g:i A').' was '.$newStatus.'.'.($note?' Note: '.$note:''),'volunteer/my_visits.php');
  $pdo->commit();flash('success','Visit request '.$newStatus.'.');
 }catch(RuntimeException $ex){if($pdo->inTransaction())$pdo->rollBack();flash('warning',$ex->getMessage());}
 redirect('home_admin/visit_requests.php');
}
$s=db()->prepare("SELECT v.*,u.full_name,u.email,u.phone,vol.city AS volunteer_city,vol.interests FROM visit_requests v JOIN users u ON u.id=v.volunteer_id LEFT JOIN volunteers vol ON vol.user_id=u.id WHERE v.home_id=? ORDER BY (v.status='pending') DESC,v.visit_date,v.visit_time");$s->execute([$hid]);$requests=$s->fetchAll();
$pageTitle='Visit requests';require dirname(__DIR__).'/includes/header.php';
?>
<section class="container dashboard-shell"><div class="mb-4"><span class="section-kicker">Schedule coordination</span><h1 class="dashboard-title h2">Visit requests</h1><p class="text-secondary">Review requests and keep the visit schedule conflict-free.</p></div><div class="panel"><div class="table-responsive"><table class="table"><thead><tr><th>Volunteer</th><th>Visit</th><th>Purpose / message</th><th>Status</th><th>Decision</th></tr></thead><tbody><?php if(!$requests):?><tr><td colspan="5" class="text-center text-secondary">No visit requests.</td></tr><?php endif;?><?php foreach($requests as $r):?><tr><td><strong><?=e($r['full_name'])?></strong><div class="small"><?=e($r['email'])?></div><div class="small text-secondary"><?=e($r['phone'])?> · <?=e($r['volunteer_city']??'')?></div></td><td><?=e(date_label($r['visit_date']))?><div class="small text-secondary"><?=e(date_label($r['visit_time'],'g:i A'))?></div></td><td><?=e($r['purpose'])?><div class="small text-secondary"><?=e($r['message'])?></div></td><td><?=status_badge($r['status'])?></td><td><?php if($r['status']==='pending'):?><form method="post" class="d-grid gap-1"><?=csrf_field()?><input type="hidden" name="visit_id" value="<?=(int)$r['id']?>"><input class="form-control form-control-sm" name="admin_note" maxlength="500" placeholder="Optional note"><div class="d-flex gap-1"><button class="btn btn-success btn-sm" name="action" value="approve">Approve</button><button class="btn btn-outline-danger btn-sm" name="action" value="reject" data-confirm="Reject this visit request?">Reject</button></div></form><?php else:?><?=e($r['admin_note']??'—')?><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></div></section>
<?php require dirname(__DIR__).'/includes/footer.php';?>
