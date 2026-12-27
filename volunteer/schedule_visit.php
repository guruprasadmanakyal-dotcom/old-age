<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('volunteer'); $uid=(int)$user['id'];
$homes = db()->query("SELECT id,name,city FROM old_age_homes WHERE status='approved' ORDER BY name")->fetchAll();
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $homeId=filter_var($_POST['home_id']??null,FILTER_VALIDATE_INT);
    $date=(string)($_POST['visit_date']??'');$time=(string)($_POST['visit_time']??'');
    $purpose=trim((string)($_POST['purpose']??''));$message=trim((string)($_POST['message']??''));
    $allowedPurposes=['Companionship','Reading and conversation','Indoor games','Music and entertainment','Daily activity assistance','Other'];
    if(!$homeId || !in_array($purpose,$allowedPurposes,true)) $errors[]='Choose a valid home and visit purpose.';
    $parsedDate=DateTime::createFromFormat('Y-m-d',$date);
    if(!$parsedDate || $parsedDate->format('Y-m-d')!==$date || $date<date('Y-m-d')) $errors[]='Choose today or a future visit date.';
    $slots=['09:00','10:00','11:00','14:00','15:00','16:00'];
    if(!in_array($time,$slots,true)) $errors[]='Choose one of the available visit times.';
    if(mb_strlen($message)>1000) $errors[]='Message must be under 1,000 characters.';
    if(!$errors){
        $pdo=db();
        try{
            $pdo->beginTransaction();
            $stmt=$pdo->prepare("SELECT id,user_id FROM old_age_homes WHERE id=? AND status='approved' FOR UPDATE");
            $stmt->execute([$homeId]);$home=$stmt->fetch();
            if(!$home) throw new RuntimeException('This home is no longer available.');
            $stmt=$pdo->prepare("SELECT COUNT(*) FROM visit_requests WHERE home_id=? AND visit_date=? AND visit_time=? AND status IN ('pending','approved')");
            $stmt->execute([$homeId,$date,$time]);
            if((int)$stmt->fetchColumn()>0) throw new RuntimeException('That time has already been requested. Please choose another time.');
            $stmt=$pdo->prepare("INSERT INTO visit_requests (volunteer_id,home_id,visit_date,visit_time,purpose,message) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$uid,$homeId,$date,$time,$purpose,$message]);
            notify((int)$home['user_id'],'New visit request',$user['name'].' requested a visit for '.date_label($date).' at '.date_label($time,'g:i A').'.','home_admin/visit_requests.php');
            $pdo->commit();flash('success','Your visit request has been sent to the home administrator.');redirect('volunteer/my_visits.php');
        }catch(RuntimeException $exception){if($pdo->inTransaction())$pdo->rollBack();$errors[]=$exception->getMessage();}
    }
}
$selected=(int)($_GET['home_id']??($_POST['home_id']??0));$pageTitle='Schedule a visit';require dirname(__DIR__).'/includes/header.php';
?>
<section class="container dashboard-shell"><div class="mb-4"><span class="section-kicker">Plan your visit</span><h1 class="dashboard-title h2">Request a visit</h1><p class="text-secondary">Your request is pending until the home administrator confirms it.</p></div><div class="row"><div class="col-lg-8"><form class="form-card" method="post"><?=csrf_field()?><?php if($errors):?><div class="alert alert-danger"><?=e(implode(' ',$errors))?></div><?php endif;?><div class="row g-3"><div class="col-12"><label class="form-label">Old age home</label><select class="form-select" name="home_id" required><option value="">Select a home</option><?php foreach($homes as $home):?><option value="<?=(int)$home['id']?>" <?=$selected===(int)$home['id']?'selected':''?>><?=e($home['name'])?> — <?=e($home['city'])?></option><?php endforeach;?></select></div><div class="col-md-6"><label class="form-label">Visit date</label><input class="form-control" type="date" name="visit_date" min="<?=e(date('Y-m-d'))?>" required value="<?=e($_POST['visit_date']??'')?>"></div><div class="col-md-6"><label class="form-label">Available time</label><select class="form-select" name="visit_time" required><option value="">Select a time</option><?php foreach(['09:00'=>'9:00 AM','10:00'=>'10:00 AM','11:00'=>'11:00 AM','14:00'=>'2:00 PM','15:00'=>'3:00 PM','16:00'=>'4:00 PM'] as $value=>$label):?><option value="<?=e($value)?>" <?=($_POST['visit_time']??'')===$value?'selected':''?>><?=e($label)?></option><?php endforeach;?></select><div class="form-text">Times already requested are checked when you submit.</div></div><div class="col-12"><label class="form-label">Purpose</label><select class="form-select" name="purpose" required><option value="">Select a purpose</option><?php foreach(['Companionship','Reading and conversation','Indoor games','Music and entertainment','Daily activity assistance','Other'] as $purpose):?><option <?=($_POST['purpose']??'')===$purpose?'selected':''?>><?=e($purpose)?></option><?php endforeach;?></select></div><div class="col-12"><label class="form-label">Message (optional)</label><textarea class="form-control" name="message" rows="4" maxlength="1000" placeholder="Introduce yourself or share anything the home should know."><?=e($_POST['message']??'')?></textarea></div><div class="col-12"><button class="btn btn-success btn-lg">Send visit request</button></div></div></form></div></div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
