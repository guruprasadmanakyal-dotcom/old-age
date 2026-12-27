<?php
require_once dirname(__DIR__).'/includes/auth.php';
$user=require_role('admin');$pdo=db();
$stats=[
 'users'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role<>'admin' AND status='active'")->fetchColumn(),
 'volunteers'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='volunteer' AND status='active'")->fetchColumn(),
 'homes'=>(int)$pdo->query("SELECT COUNT(*) FROM old_age_homes WHERE status='approved'")->fetchColumn(),
 'visits'=>(int)$pdo->query('SELECT COUNT(*) FROM visit_requests')->fetchColumn(),
 'pending_homes'=>(int)$pdo->query("SELECT COUNT(*) FROM old_age_homes WHERE status='pending'")->fetchColumn(),
 'pending_visits'=>(int)$pdo->query("SELECT COUNT(*) FROM visit_requests WHERE status='pending'")->fetchColumn(),
];
$users=$pdo->query("SELECT id,full_name,email,role,status,created_at FROM users WHERE role<>'admin' ORDER BY created_at DESC LIMIT 6")->fetchAll();
$homes=$pdo->query("SELECT h.id,h.name,h.city,h.status,u.full_name,h.created_at FROM old_age_homes h JOIN users u ON u.id=h.user_id ORDER BY h.created_at DESC LIMIT 5")->fetchAll();
$pendingHomes=$pdo->query("SELECT h.id,h.name,h.city,h.created_at,u.full_name FROM old_age_homes h JOIN users u ON u.id=h.user_id WHERE h.status='pending' ORDER BY h.created_at ASC LIMIT 5")->fetchAll();
$pendingVisits=$pdo->query("SELECT v.id,v.visit_date,v.visit_time,v.purpose,h.name AS home_name,u.full_name AS volunteer_name FROM visit_requests v JOIN old_age_homes h ON h.id=v.home_id JOIN users u ON u.id=v.volunteer_id WHERE v.status='pending' ORDER BY v.visit_date,v.visit_time LIMIT 5")->fetchAll();
$recentVisits=$pdo->query("SELECT v.visit_date,v.visit_time,v.status,h.name AS home_name,u.full_name AS volunteer_name FROM visit_requests v JOIN old_age_homes h ON h.id=v.home_id JOIN users u ON u.id=v.volunteer_id ORDER BY v.created_at DESC LIMIT 6")->fetchAll();
$pageTitle='Super admin dashboard';require dirname(__DIR__).'/includes/header.php';
?>
<section class="container dashboard-shell">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div><span class="section-kicker">Portal management</span><h1 class="dashboard-title h2">Administrator dashboard</h1><p class="text-secondary mb-0">A live view of the CareConnect community and items that need attention.</p></div>
        <a class="btn btn-success" href="<?=e(url('admin/reports.php'))?>"><i class="fa-solid fa-chart-line me-2"></i>View reports</a>
    </div>
    <div class="row g-3 mb-4">
        <?php foreach([['Active users',$stats['users'],'fa-users','admin/manage_users.php'],['Active volunteers',$stats['volunteers'],'fa-heart','admin/manage_users.php?role=volunteer'],['Approved homes',$stats['homes'],'fa-house-chimney-heart','admin/manage_homes.php?status=approved'],['All visit requests',$stats['visits'],'fa-calendar-check','admin/manage_visits.php'],['Homes awaiting approval',$stats['pending_homes'],'fa-hourglass-half','admin/manage_homes.php?status=pending'],['Visits awaiting review',$stats['pending_visits'],'fa-calendar-day','admin/manage_visits.php?status=pending']] as $metric):?>
            <div class="col-6 col-lg-4"><a class="stat-card d-block text-reset text-decoration-none" href="<?=e(url($metric[3]))?>"><span class="stat-icon"><i class="fa-solid <?=e($metric[2])?>"></i></span><span><?=e($metric[0])?></span><strong><?=number_format($metric[1])?></strong></a></div>
        <?php endforeach;?>
    </div>
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3"><h2 class="h5 mb-0">Homes awaiting approval</h2><a href="<?=e(url('admin/manage_homes.php?status=pending'))?>">Review all</a></div>
                <?php if(!$pendingHomes):?><p class="text-secondary mb-0">No home registrations are waiting for review.</p><?php else:?>
                    <?php foreach($pendingHomes as $home):?><div class="d-flex justify-content-between align-items-center gap-3 border-bottom py-2"><div><strong><?=e($home['name'])?></strong><div class="small text-secondary"><?=e($home['city'])?> · <?=e($home['full_name'])?></div></div><a class="btn btn-outline-success btn-sm flex-shrink-0" href="<?=e(url('admin/manage_homes.php?status=pending'))?>">Review</a></div><?php endforeach;?>
                <?php endif;?>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3"><h2 class="h5 mb-0">Visits awaiting review</h2><a href="<?=e(url('admin/manage_visits.php?status=pending'))?>">Review all</a></div>
                <?php if(!$pendingVisits):?><p class="text-secondary mb-0">No visit requests are waiting for review.</p><?php else:?>
                    <?php foreach($pendingVisits as $visit):?><div class="d-flex justify-content-between align-items-center gap-3 border-bottom py-2"><div><strong><?=e($visit['home_name'])?></strong><div class="small text-secondary"><?=e($visit['volunteer_name'])?> · <?=e(date_label($visit['visit_date']))?> at <?=e(date_label($visit['visit_time'],'g:i A'))?></div></div><?=status_badge('pending')?></div><?php endforeach;?>
                <?php endif;?>
            </div>
        </div>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="panel mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Recent registrations</h2><a href="<?=e(url('admin/manage_users.php'))?>">Manage users</a></div>
                <div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead><tbody>
                    <?php if(!$users):?><tr><td colspan="4" class="text-center text-secondary">No registrations yet.</td></tr><?php endif;?>
                    <?php foreach($users as $registeredUser):?><tr><td><?=e($registeredUser['full_name'])?><div class="small text-secondary"><?=e($registeredUser['email'])?></div></td><td><?=e(ucwords(str_replace('_',' ',$registeredUser['role'])))?></td><td><?=status_badge($registeredUser['status'])?></td><td><?=e(date_label($registeredUser['created_at']))?></td></tr><?php endforeach;?>
                </tbody></table></div>
            </div>
            <div class="panel mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Recent visits</h2><a href="<?=e(url('admin/manage_visits.php'))?>">Manage visits</a></div>
                <div class="table-responsive"><table class="table"><thead><tr><th>Home</th><th>Volunteer</th><th>Visit date</th><th>Status</th></tr></thead><tbody>
                    <?php if(!$recentVisits):?><tr><td colspan="4" class="text-center text-secondary">No visit requests yet.</td></tr><?php endif;?>
                    <?php foreach($recentVisits as $visit):?><tr><td><?=e($visit['home_name'])?></td><td><?=e($visit['volunteer_name'])?></td><td><?=e(date_label($visit['visit_date']))?><div class="small text-secondary"><?=e(date_label($visit['visit_time'],'g:i A'))?></div></td><td><?=status_badge($visit['status'])?></td></tr><?php endforeach;?>
                </tbody></table></div>
            </div>
            <div class="panel">
                <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Recent home registrations</h2><a href="<?=e(url('admin/manage_homes.php'))?>">Manage homes</a></div>
                <?php if(!$homes):?><p class="text-secondary mb-0">No homes have registered yet.</p><?php endif;?>
                <?php foreach($homes as $home):?><div class="d-flex justify-content-between align-items-center gap-3 border-bottom py-2"><div><strong><?=e($home['name'])?></strong><div class="small text-secondary"><?=e($home['city'])?> · <?=e($home['full_name'])?></div></div><?=status_badge($home['status'])?></div><?php endforeach;?>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="panel"><h2 class="h5 mb-3">Management</h2><div class="row g-2">
                <?php foreach([['fa-user-gear','Manage users','admin/manage_users.php'],['fa-house','Approve homes','admin/manage_homes.php?status=pending'],['fa-calendar-check','Manage visits','admin/manage_visits.php'],['fa-calendar-days','Manage activities','admin/manage_activities.php'],['fa-chart-line','Reports & statistics','admin/reports.php']] as $link):?>
                    <div class="col-12"><a class="quick-link" href="<?=e(url($link[2]))?>"><i class="fa-solid <?=e($link[0])?>"></i><?=e($link[1])?><i class="fa-solid fa-arrow-right ms-auto"></i></a></div>
                <?php endforeach;?>
            </div></div>
        </div>
    </div>
</section>
<?php require dirname(__DIR__).'/includes/footer.php';?>
