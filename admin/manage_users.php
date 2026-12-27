<?php
require_once dirname(__DIR__).'/includes/auth.php';
$user=require_role('admin');
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT);$action=(string)($_POST['action']??'');
 if(!$id||$id===(int)$user['id']||!in_array($action,['suspend','activate'],true)){flash('warning','Invalid account action.');redirect('admin/manage_users.php');}
 $target=db()->prepare('SELECT id,role,status FROM users WHERE id=?');$target->execute([$id]);$record=$target->fetch();
 if(!$record){flash('warning','User not found.');redirect('admin/manage_users.php');}
 $status=$action==='suspend'?'suspended':'active';
 $s=db()->prepare('UPDATE users SET status=? WHERE id=? AND role<>?');$s->execute([$status,$id,'admin']);
 if($s->rowCount()){notify($id,'Account status updated','Your portal account has been '.($status==='active'?'activated':'suspended').'.');flash('success','User account '.($status==='active'?'activated':'suspended').'.');}
 else{flash('warning','Super-admin accounts are not changed from this page.');}
 redirect('admin/manage_users.php');
}
$role=trim((string)($_GET['role']??''));$status=trim((string)($_GET['status']??''));$sql='SELECT * FROM users WHERE role<>?';$params=['admin'];
if(in_array($role,['volunteer','home_admin'],true)){$sql.=' AND role=?';$params[]=$role;}
if(in_array($status,['active','pending','suspended'],true)){$sql.=' AND status=?';$params[]=$status;}
$sql.=' ORDER BY created_at DESC';$s=db()->prepare($sql);$s->execute($params);$users=$s->fetchAll();
$pageTitle='Manage users';require dirname(__DIR__).'/includes/header.php';
?>
<section class="container dashboard-shell"><div class="mb-4"><span class="section-kicker">Portal management</span><h1 class="dashboard-title h2">Manage users</h1></div><form class="search-panel row g-3 mb-4" method="get"><div class="col-md-5"><label class="form-label">Role</label><select class="form-select" name="role"><option value="">All roles</option><option value="volunteer" <?=$role==='volunteer'?'selected':''?>>Volunteers</option><option value="home_admin" <?=$role==='home_admin'?'selected':''?>>Home administrators</option></select></div><div class="col-md-5"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">All statuses</option><?php foreach(['active','pending','suspended'] as $option):?><option value="<?=e($option)?>" <?=$status===$option?'selected':''?>><?=e(ucfirst($option))?></option><?php endforeach;?></select></div><div class="col-md-2 d-flex align-items-end"><button class="btn btn-success w-100">Filter</button></div></form><div class="panel"><div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Contact</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead><tbody><?php if(!$users):?><tr><td colspan="6" class="text-center text-secondary">No users match these filters.</td></tr><?php endif;?><?php foreach($users as $u):?><tr><td><strong><?=e($u['full_name'])?></strong></td><td><?=e($u['email'])?><div class="small text-secondary"><?=e($u['phone'])?></div></td><td><?=e(ucwords(str_replace('_',' ',$u['role'])))?></td><td><?=status_badge($u['status'])?></td><td><?=e(date_label($u['created_at']))?></td><td><?php if($u['status']==='active'):?><form method="post"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=(int)$u['id']?>"><button name="action" value="suspend" class="btn btn-outline-danger btn-sm" data-confirm="Suspend this account?">Suspend</button></form><?php else:?><form method="post"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=(int)$u['id']?>"><button name="action" value="activate" class="btn btn-outline-success btn-sm">Activate</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></div></section>
<?php require dirname(__DIR__).'/includes/footer.php';?>
