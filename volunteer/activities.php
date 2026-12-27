<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user=require_role('volunteer');$uid=(int)$user['id'];$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$activityId=filter_var($_POST['activity_id']??null,FILTER_VALIDATE_INT);
    try{
        if(!$activityId)throw new RuntimeException('Choose a valid activity.');
        $pdo=db();$pdo->beginTransaction();
        $stmt=$pdo->prepare("SELECT id,capacity,title FROM activities WHERE id=? AND status='active' AND activity_date>=CURDATE() FOR UPDATE");$stmt->execute([$activityId]);$activity=$stmt->fetch();
        if(!$activity)throw new RuntimeException('This activity is no longer open for registration.');
        $stmt=$pdo->prepare('SELECT COUNT(*) FROM activity_participants WHERE activity_id=?');$stmt->execute([$activityId]);
        if((int)$stmt->fetchColumn()>=(int)$activity['capacity'])throw new RuntimeException('This activity has reached its participant limit.');
        $stmt=$pdo->prepare('INSERT INTO activity_participants (activity_id,volunteer_id) VALUES (?,?)');$stmt->execute([$activityId,$uid]);
        $pdo->commit();flash('success','You are registered for '.$activity['title'].'.');
    }catch(PDOException $exception){if(db()->inTransaction())db()->rollBack();$errors[]=$exception->getCode()==='23000'?'You are already registered for this activity.':'Registration could not be completed.';}
    catch(RuntimeException $exception){if(db()->inTransaction())db()->rollBack();$errors[]=$exception->getMessage();}
}
$stmt=db()->prepare("SELECT a.*,h.name AS home_name,(SELECT COUNT(*) FROM activity_participants ap WHERE ap.activity_id=a.id) AS participant_count,(SELECT COUNT(*) FROM activity_participants mine WHERE mine.activity_id=a.id AND mine.volunteer_id=?) AS joined FROM activities a LEFT JOIN old_age_homes h ON h.id=a.home_id WHERE a.status='active' AND a.activity_date>=CURDATE() ORDER BY a.activity_date,a.activity_time");$stmt->execute([$uid]);$activities=$stmt->fetchAll();
$pageTitle='Activities';require dirname(__DIR__).'/includes/header.php';
?>
<section class="container dashboard-shell"><div class="mb-4"><span class="section-kicker">Share an experience</span><h1 class="dashboard-title h2">Activities and events</h1><p class="text-secondary">Register for an activity hosted by a care home.</p></div><?php if($errors):?><div class="alert alert-danger"><?=e(implode(' ',$errors))?></div><?php endif;?><div class="row g-4"><?php if(!$activities):?><div class="col-12"><div class="empty-state">There are no upcoming activities to join right now.</div></div><?php endif;?><?php foreach($activities as $a):?><div class="col-md-6 col-lg-4"><article class="activity-card h-100"><div class="activity-date"><?=e(date_label($a['activity_date'],'M j'))?></div><h2 class="h5 mt-3"><?=e($a['title'])?></h2><p><?=e($a['description'])?></p><div class="small text-secondary my-3"><div><i class="fa-regular fa-clock me-2"></i><?=e(date_label($a['activity_time'],'g:i A'))?></div><div><i class="fa-solid fa-location-dot me-2"></i><?=e($a['home_name']?:$a['location'])?></div><div><i class="fa-solid fa-people-group me-2"></i><?=(int)$a['participant_count']?> / <?=(int)$a['capacity']?> registered</div></div><?php if((int)$a['joined']):?><span class="badge text-bg-success">You're registered</span><?php elseif((int)$a['participant_count']>=(int)$a['capacity']):?><span class="badge text-bg-secondary">Full</span><?php else:?><form method="post"><?=csrf_field()?><input type="hidden" name="activity_id" value="<?=(int)$a['id']?>"><button class="btn btn-success btn-sm">Join activity</button></form><?php endif;?></article></div><?php endforeach;?></div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
