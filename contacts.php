<?php
require_once __DIR__.'/includes/bootstrap.php';
requireRole(['admin']);

if($_SERVER['REQUEST_METHOD']==='POST'){
  $id=(int)($_POST['id']??0);
  $status=$_POST['status']??'';
  if(in_array($status,['New','Read','Closed'],true)){
    $stmt=db()->prepare("UPDATE contact_messages SET status=? WHERE id=?");
    $stmt->execute([$status,$id]);
    flash('success','Statusi i mesazhit u përditësua.');
  }
  redirect('/contacts.php');
}

$messages=db()->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();
$pageTitle='Mesazhet e kontaktit';require __DIR__.'/includes/header.php';
?>
<section class="dashboard-heading">
  <div><span class="section-kicker">Inbox i administratorit</span><h1>Mesazhet e kontaktit</h1><p class="text-muted mb-0">Mesazhet e dërguara nga formulari i kontaktit.</p></div>
  <span class="role-pill"><?=count($messages)?> gjithsej</span>
</section>
<div class="table-responsive"><table class="table table-striped align-middle">
  <thead><tr><th>Kontakti</th><th>Tema</th><th>Mesazhi</th><th>Data</th><th>Statusi</th></tr></thead>
  <tbody>
  <?php foreach($messages as$message):?>
    <tr>
      <td><strong><?=e($message['name'])?></strong><br><small><?=e($message['email'])?><br><?=e($message['phone'])?></small></td>
      <td><?=e($message['subject'])?></td>
      <td class="contact-message-cell"><?=nl2br(e($message['message']))?></td>
      <td><?=e(substr($message['created_at'],0,16))?></td>
      <td><form method="post"><input type="hidden" name="id" value="<?=(int)$message['id']?>"><select class="form-select form-select-sm" name="status" onchange="this.form.submit()"><?php foreach(['New','Read','Closed'] as$status):?><option value="<?=$status?>" <?= $message['status']===$status?'selected':'' ?>><?=$status?></option><?php endforeach;?></select></form></td>
    </tr>
  <?php endforeach;?>
  <?php if(!$messages):?><tr><td colspan="5" class="text-center text-muted py-5">Ende nuk ka mesazhe kontakti.</td></tr><?php endif;?>
  </tbody>
</table></div>
<?php require __DIR__.'/includes/footer.php'; ?>
