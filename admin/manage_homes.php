<?php
require_once dirname(__DIR__).'/includes/auth.php';
$user=require_role('admin');
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='add_home'){
 verify_csrf();
 $homeName=trim((string)($_POST['home_name']??''));
 $adminName=trim((string)($_POST['administrator_name']??''));
 $email=trim((string)($_POST['email']??''));
 $phone=trim((string)($_POST['phone']??''));
 $address=trim((string)($_POST['address']??''));
 $city=trim((string)($_POST['city']??''));
 $description=trim((string)($_POST['description']??''));
 $residents=filter_var($_POST['residents']??null,FILTER_VALIDATE_INT);
 $facilities=trim((string)($_POST['facilities']??''));
 $password=(string)($_POST['password']??'');
 if($homeName===''||mb_strlen($homeName)>180||$adminName===''||mb_strlen($adminName)>120)$errors[]='Enter a home name and administrator name within the character limits.';
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($email)>190)$errors[]='Enter a valid administrator email address.';
 if(!preg_match('/^[0-9+() .-]{7,30}$/',$phone))$errors[]='Enter a valid phone number.';
 if($address===''||mb_strlen($address)>255||$city===''||mb_strlen($city)>100||$description===''||$facilities==='')$errors[]='Complete all home information fields.';
 if($residents===false||$residents<0||$residents>100000)$errors[]='Enter a valid resident count.';
 if(strlen($password)<8)$errors[]='The home administrator password must be at least 8 characters.';
 if(!$errors){
  $image=null;
  try{
   $image=upload_home_image('home_image');
   $pdo=db();
   $pdo->beginTransaction();
   $statement=$pdo->prepare("INSERT INTO users (full_name,email,phone,password_hash,role,status) VALUES (?,?,?,?,'home_admin','active')");
   $statement->execute([$adminName,$email,$phone,password_hash($password,PASSWORD_DEFAULT)]);
   $homeUserId=(int)$pdo->lastInsertId();
   $statement=$pdo->prepare("INSERT INTO old_age_homes (user_id,name,address,city,description,residents,facilities,image_path,status) VALUES (?,?,?,?,?,?,?,?, 'approved')");
   $statement->execute([$homeUserId,$homeName,$address,$city,$description,$residents,$facilities,$image]);
   $pdo->commit();
   flash('success','Home added and approved. It is now visible to volunteers, and its administrator can log in.');
   redirect('admin/manage_homes.php?status=approved');
  }catch(PDOException $exception){
   if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
   if($image&&is_file(UPLOAD_DIR.DIRECTORY_SEPARATOR.basename($image)))unlink(UPLOAD_DIR.DIRECTORY_SEPARATOR.basename($image));
   $errors[]=$exception->getCode()==='23000'?'That administrator email is already registered.':'The home could not be added. Please try again.';
  }catch(RuntimeException $exception){
   if($image&&is_file(UPLOAD_DIR.DIRECTORY_SEPARATOR.basename($image)))unlink(UPLOAD_DIR.DIRECTORY_SEPARATOR.basename($image));
   $errors[]=$exception->getMessage();
  }
 }
}
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')!=='add_home'){
 verify_csrf();$id=filter_var($_POST['home_id']??null,FILTER_VALIDATE_INT);$action=(string)($_POST['action']??'');
 if(!$id||!in_array($action,['approve','reject'],true)){flash('warning','Invalid home review action.');redirect('admin/manage_homes.php');}
 $s=db()->prepare('SELECT h.*,u.full_name FROM old_age_homes h JOIN users u ON u.id=h.user_id WHERE h.id=?');$s->execute([$id]);$home=$s->fetch();
 if(!$home){flash('warning','Home not found.');redirect('admin/manage_homes.php');}
 $status=$action==='approve'?'approved':'rejected';$userStatus=$action==='approve'?'active':'suspended';
 $pdo=db();$pdo->beginTransaction();$s=$pdo->prepare('UPDATE old_age_homes SET status=? WHERE id=?');$s->execute([$status,$id]);$s=$pdo->prepare('UPDATE users SET status=? WHERE id=?');$s->execute([$userStatus,$home['user_id']]);notify((int)$home['user_id'],'Home registration '.$status,'Your home, '.$home['name'].', was '.$status.'.'.($action==='approve'?' You can now log in and manage your home.':''));$pdo->commit();
 flash('success','Home registration '.$status.'.');redirect('admin/manage_homes.php');
}
$status=trim((string)($_GET['status']??''));$sql='SELECT h.*,u.full_name,u.email,u.phone FROM old_age_homes h JOIN users u ON u.id=h.user_id';$params=[];
if(in_array($status,['pending','approved','rejected'],true)){$sql.=' WHERE h.status=?';$params[]=$status;}$sql.=' ORDER BY FIELD(h.status,"pending","approved","rejected"),h.created_at DESC';$s=db()->prepare($sql);$s->execute($params);$homes=$s->fetchAll();
$pageTitle='Manage homes';require dirname(__DIR__).'/includes/header.php';
?>
<section class="container dashboard-shell">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><span class="section-kicker">Partner homes</span><h1 class="dashboard-title h2">Manage old age homes</h1></div>
        <form method="get"><label class="form-label visually-hidden" for="home-status">Filter homes by status</label><select id="home-status" class="form-select" name="status" onchange="this.form.submit()"><option value="">All statuses</option><?php foreach(['pending','approved','rejected'] as $option):?><option value="<?=e($option)?>" <?=$status===$option?'selected':''?>><?=e(ucfirst($option))?></option><?php endforeach;?></select></form>
    </div>
    <details class="panel mb-4" open>
        <summary class="h5 mb-0">Add a home for volunteers</summary>
        <p class="text-secondary mt-2">Homes added here are approved immediately. Create a home administrator login so the home can manage its profile and visits.</p>
        <?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $error):?><li><?=e($error)?></li><?php endforeach;?></ul></div><?php endif;?>
        <form method="post" enctype="multipart/form-data" class="mt-3">
            <?=csrf_field()?><input type="hidden" name="action" value="add_home">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="home-name">Home name</label><input id="home-name" class="form-control" name="home_name" maxlength="180" required value="<?=e($_POST['home_name']??'')?>"></div>
                <div class="col-md-6"><label class="form-label" for="administrator-name">Administrator name</label><input id="administrator-name" class="form-control" name="administrator_name" maxlength="120" required value="<?=e($_POST['administrator_name']??'')?>"></div>
                <div class="col-md-6"><label class="form-label" for="home-email">Administrator email</label><input id="home-email" class="form-control" type="email" name="email" maxlength="190" required value="<?=e($_POST['email']??'')?>"></div>
                <div class="col-md-6"><label class="form-label" for="home-phone">Phone</label><input id="home-phone" class="form-control" name="phone" maxlength="30" required value="<?=e($_POST['phone']??'')?>"></div>
                <div class="col-12"><label class="form-label" for="home-address">Address</label><input id="home-address" class="form-control" name="address" maxlength="255" required value="<?=e($_POST['address']??'')?>"></div>
                <div class="col-md-6"><label class="form-label" for="home-city">City</label><input id="home-city" class="form-control" name="city" maxlength="100" required value="<?=e($_POST['city']??'')?>"></div>
                <div class="col-md-6"><label class="form-label" for="home-residents">Number of residents</label><input id="home-residents" class="form-control" type="number" min="0" max="100000" name="residents" required value="<?=e($_POST['residents']??'0')?>"></div>
                <div class="col-md-6"><label class="form-label" for="home-description">Description</label><textarea id="home-description" class="form-control" rows="3" name="description" required><?=e($_POST['description']??'')?></textarea></div>
                <div class="col-md-6"><label class="form-label" for="home-facilities">Facilities</label><textarea id="home-facilities" class="form-control" rows="3" name="facilities" required><?=e($_POST['facilities']??'')?></textarea></div>
                <div class="col-md-6"><label class="form-label" for="home-image">Home image (JPG, PNG, or WebP; up to 3 MB)</label><input id="home-image" class="form-control" type="file" name="home_image" accept="image/jpeg,image/png,image/webp"></div>
                <div class="col-md-6"><label class="form-label" for="home-password">Home administrator password</label><input id="home-password" class="form-control" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
                <div class="col-12"><button class="btn btn-success">Add approved home</button></div>
            </div>
        </form>
    </details>
    <div class="row g-4">
        <?php if(!$homes):?><div class="col-12"><div class="empty-state">No home registrations to display.</div></div><?php endif;?>
        <?php foreach($homes as $home):?><div class="col-lg-6"><article class="panel h-100"><div class="d-flex justify-content-between gap-2"><div><h2 class="h5"><?=e($home['name'])?></h2><div class="small text-secondary"><?=e($home['city'])?> · Submitted <?=e(date_label($home['created_at']))?></div></div><?=status_badge($home['status'])?></div><p class="mt-3 mb-2"><?=e($home['description'])?></p><div class="small text-secondary mb-3"><?=e($home['address'])?><br><?=e($home['full_name'])?> · <?=e($home['email'])?> · <?=e($home['phone'])?><br><?=(int)$home['residents']?> residents · <?=e($home['facilities'])?></div><?php if($home['status']==='pending'):?><form method="post" class="d-flex gap-2"><?=csrf_field()?><input type="hidden" name="home_id" value="<?=(int)$home['id']?>"><button class="btn btn-success btn-sm" name="action" value="approve">Approve home</button><button class="btn btn-outline-danger btn-sm" name="action" value="reject" data-confirm="Reject this home registration?">Reject</button></form><?php endif;?></article></div><?php endforeach;?>
    </div>
</section>
<?php require dirname(__DIR__).'/includes/footer.php';?>
