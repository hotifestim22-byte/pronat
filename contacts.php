<?php
require_once __DIR__.'/includes/bootstrap.php';
requireRole(['admin']);

$replyDrafts=[];
$replyError=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!isValidCsrfToken($_POST['csrf_token']??null)){
    http_response_code(403);
    exit(localizedText('Kërkesa nuk është e vlefshme. Rifresko faqen dhe provo përsëri.'));
  }

  $id=(int)($_POST['id']??0);
  $action=$_POST['action']??'';
  if($action==='reply'){
    $replyInput=$_POST['admin_reply']??'';
    $reply=is_string($replyInput)?trim($replyInput):'';
    $replyDrafts[$id]=$reply;
    if($id<=0||$reply===''){
      $replyError=localizedText('Shkruani përgjigjen para se ta dërgoni.');
    }elseif(strlen($reply)>20000){
      $replyError=localizedText('Përgjigjja nuk mund të jetë më e gjatë se 5000 karaktere.');
    }else{
      $contactQuery=db()->prepare("SELECT id,name,email,subject,message FROM contact_messages WHERE id=?");
      $contactQuery->execute([$id]);
      $contact=$contactQuery->fetch();
      $fromEmail=getenv('MAIL_FROM');
      if(!$contact){
        http_response_code(404);
        exit(localizedText('Mesazhi nuk u gjet.'));
      }elseif(!$fromEmail||!filter_var($fromEmail,FILTER_VALIDATE_EMAIL)){
        $replyError=localizedText('Konfiguro një adresë të vlefshme MAIL_FROM dhe provo përsëri.');
      }elseif(!function_exists('mail')){
        $replyError=localizedText('Shërbimi i emailit nuk është i disponueshëm në këtë host.');
      }else{
        $mailSubject='=?UTF-8?B?'.base64_encode('Përgjigje për pyetjen tuaj - RealEstate').'?=';
        $mailBody="Përshëndetje {$contact['name']},\r\n\r\n"
          .$reply
          ."\r\n\r\n--- Mesazhi juaj ---\r\n"
          ."Tema: {$contact['subject']}\r\n{$contact['message']}\r\n";
        $mailHeaders="MIME-Version: 1.0\r\n"
          ."Content-Type: text/plain; charset=UTF-8\r\n"
          ."From: RealEstate <{$fromEmail}>\r\n"
          ."Reply-To: {$fromEmail}";
        if(mail($contact['email'],$mailSubject,$mailBody,$mailHeaders)){
          $saveReply=db()->prepare("UPDATE contact_messages SET admin_reply=?,replied_at=CURRENT_TIMESTAMP,status='Closed' WHERE id=?");
          $saveReply->execute([$reply,$id]);
          flash('success','Përgjigjja u dërgua me email.');
          redirect('/contacts.php');
        }
        $replyError=localizedText('Emaili nuk u dërgua. Kontrollo MAIL_FROM dhe shërbimin e emailit të hostit.');
      }
    }
  }elseif($action==='status'){
    $status=$_POST['status']??'';
    if(in_array($status,['New','Read','Closed'],true)&&$id>0){
      $stmt=db()->prepare("UPDATE contact_messages SET status=? WHERE id=?");
      $stmt->execute([$status,$id]);
      flash('success','Statusi i mesazhit u përditësua.');
    }
    redirect('/contacts.php');
  }else{
    http_response_code(400);
    exit(localizedText('Veprimi nuk është i vlefshëm.'));
  }
}

$messages=db()->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();
$pageTitle='Mesazhet e kontaktit';require __DIR__.'/includes/header.php';
?>
<section class="dashboard-heading">
  <div><span class="section-kicker">Inbox i administratorit</span><h1>Mesazhet e kontaktit</h1><p class="text-muted mb-0">Mesazhet e dërguara nga formulari i kontaktit.</p></div>
  <span class="role-pill"><?=count($messages)?> gjithsej</span>
</section>
<?php if($replyError):?><div class="alert alert-danger" role="alert"><?=e($replyError)?></div><?php endif;?>
<div class="table-responsive"><table class="table table-striped align-middle">
  <thead><tr><th>Kontakti</th><th>Tema</th><th>Mesazhi</th><th><?=e(localizedText('Përgjigjja e administratorit'))?></th><th>Data</th><th>Statusi</th></tr></thead>
  <tbody>
  <?php foreach($messages as$message):?>
    <tr>
      <td><strong><?=e($message['name'])?></strong><br><small><?=e($message['email'])?><br><?=e($message['phone'])?></small></td>
      <td><?=e($message['subject'])?></td>
      <td class="contact-message-cell"><?=nl2br(e($message['message']))?></td>
      <td class="contact-message-cell">
        <?php if($message['admin_reply']):?>
          <div class="mb-2"><?=nl2br(e($message['admin_reply']))?></div>
          <?php if($message['replied_at']):?><small class="text-muted"><?=e(localizedText('U dërgua'))?> · <?=e(substr($message['replied_at'],0,16))?></small><?php endif;?>
        <?php endif;?>
        <form method="post" class="mt-2">
          <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
          <input type="hidden" name="action" value="reply">
          <input type="hidden" name="id" value="<?=(int)$message['id']?>">
          <textarea class="form-control form-control-sm mb-2" name="admin_reply" rows="3" maxlength="5000" required placeholder="<?=e(localizedText('Shkruaj përgjigjen për email'))?>"><?=e($replyDrafts[(int)$message['id']]??$message['admin_reply']??'')?></textarea>
          <button class="btn btn-sm btn-primary"><?=e(localizedText('Dërgo përgjigjen'))?></button>
        </form>
      </td>
      <td><?=e(substr($message['created_at'],0,16))?></td>
      <td><form method="post">
        <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
        <input type="hidden" name="action" value="status">
        <input type="hidden" name="id" value="<?=(int)$message['id']?>">
        <select class="form-select form-select-sm" name="status" onchange="this.form.submit()"><?php foreach(['New','Read','Closed'] as$status):?><option value="<?=$status?>" <?= $message['status']===$status?'selected':'' ?>><?=$status?></option><?php endforeach;?></select>
      </form></td>
    </tr>
  <?php endforeach;?>
  <?php if(!$messages):?><tr><td colspan="6" class="text-center text-muted py-5">Ende nuk ka mesazhe kontakti.</td></tr><?php endif;?>
  </tbody>
</table></div>
<?php require __DIR__.'/includes/footer.php'; ?>
