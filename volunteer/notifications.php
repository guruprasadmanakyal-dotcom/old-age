<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user=require_role('volunteer');$uid=(int)$user['id'];
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$stmt=db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?');$stmt->execute([$uid]);flash('success','Notifications marked as read.');redirect('volunteer/notifications.php');}
$stmt=db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC');$stmt->execute([$uid]);$notifications=$stmt->fetchAll();
$pageTitle='Notifications';require dirname(__DIR__).'/includes/header.php';
?>
<section class="container dashboard-shell"><div class="d-flex justify-content-between align-items-center mb-4"><div><span class="section-kicker">Stay up to date</span><h1 class="dashboard-title h2">Notifications</h1></div><form method="post"><?=csrf_field()?><button class="btn btn-outline-success btn-sm">Mark all read</button></form></div><?php if(!$notifications):?><div class="empty-state">You have no notifications yet.</div><?php else:foreach($notifications as $n):?><article class="notification-item <?=!$n['is_read']?'unread':''?>"><div class="d-flex justify-content-between gap-3"><div><h2 class="h6 mb-1"><?=e($n['title'])?></h2><p class="text-secondary mb-1"><?=e($n['message'])?></p><?php if($n['link']):?><a href="<?=e(url($n['link']))?>">View details</a><?php endif;?></div><time class="small text-secondary text-nowrap"><?=e(date_label($n['created_at'],'M j, g:i A'))?></time></div></article><?php endforeach;endif;?></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
