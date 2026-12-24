<?php
require_once __DIR__.'/includes/bootstrap.php';
$user=requireRole(['admin','agent']);
$isAdmin=$user['role']==='admin';

if ($_SERVER['REQUEST_METHOD']==='POST') {
  $action=$_POST['action']??'';
  $id=(int)($_POST['id']??0);
  $status=$_POST['status']??'';

  if ($action==='respond' && in_array($status,['Accepted','Rejected'],true)) {
    try {
      db()->beginTransaction();
      $sql="SELECT i.id,i.property_id,i.status,i.inquiry_type,p.status property_status
        FROM inquiries i JOIN properties p ON p.id=i.property_id
        WHERE i.id=?".($isAdmin?'':" AND p.user_id=?")." FOR UPDATE";
      $check=db()->prepare($sql);
      $check->execute($isAdmin?[$id]:[$id,$user['id']]);
      $inquiry=$check->fetch();
      if (!$inquiry || $inquiry['inquiry_type']!=='purchase' || $inquiry['status']!=='Pending') {
        db()->rollBack();
        flash('error','Kjo ofertë nuk mund të ndryshohet.');
      } elseif ($status==='Accepted' && $inquiry['property_status']!=='active') {
        db()->rollBack();
        flash('error','Prona nuk është më në dispozicion.');
      } else {
        $update=db()->prepare("UPDATE inquiries SET status=?,decided_at=CURRENT_TIMESTAMP WHERE id=? AND status='Pending'");
        $update->execute([$status,$id]);
        if ($status==='Accepted') {
          $property=db()->prepare("UPDATE properties SET status='inactive',offer_label='sold' WHERE id=? AND status='active'");
          $property->execute([$inquiry['property_id']]);
          if ($property->rowCount() !== 1) {
            throw new RuntimeException('Prona nuk mund të shënohej si e shitur.');
          }
          $others=db()->prepare("UPDATE inquiries SET status='Rejected',decided_at=CURRENT_TIMESTAMP WHERE property_id=? AND inquiry_type='purchase' AND status='Pending' AND id<>?");
          $others->execute([$inquiry['property_id'],$id]);
        }
        db()->commit();
        flash('success',$status==='Accepted' ? 'Oferta u pranua dhe prona u shënua si e shitur.' : 'Oferta u refuzua.');
      }
    } catch (Throwable $e) {
      if (db()->inTransaction()) db()->rollBack();
      throw $e;
    }
  } elseif ($action==='status' && in_array($status,['New','Read','Closed'],true)) {
    $check=db()->prepare("SELECT i.id FROM inquiries i JOIN properties p ON p.id=i.property_id
      WHERE i.id=? AND i.inquiry_type='contact'".($isAdmin?'':" AND p.user_id=?"));
    $check->execute($isAdmin?[$id]:[$id,$user['id']]);
    if ($check->fetch()) {
      $update=db()->prepare("UPDATE inquiries SET status=? WHERE id=?");
      $update->execute([$status,$id]);
      flash('success','Statusi i kërkesës u përditësua.');
    }
  }
  redirect('/inquiries.php');
}

$sql="SELECT i.*,p.title property_title,p.user_id,u.name buyer_name
  FROM inquiries i JOIN properties p ON p.id=i.property_id
  LEFT JOIN users u ON u.id=i.buyer_id";
$params=[];
if (!$isAdmin) { $sql.=" WHERE p.user_id=?"; $params[]=$user['id']; }
$sql.=" ORDER BY i.created_at DESC";
$query=db()->prepare($sql);$query->execute($params);$inquiries=$query->fetchAll();
$pageTitle='Kërkesat';require __DIR__.'/includes/header.php';
?>
<h2>Kërkesat dhe ofertat</h2>
<div class="table-responsive"><table class="table table-striped align-middle">
<thead><tr><th>Prona</th><th>Lloji</th><th>Blerësi/Kontakti</th><th>Oferta</th><th>Mesazhi</th><th>Data</th><th>Statusi/veprimi</th></tr></thead><tbody>
<?php foreach($inquiries as$i):?>
<tr>
  <td><?=e($i['property_title'])?></td>
  <td><?= $i['inquiry_type']==='purchase' ? 'Ofertë blerjeje' : 'Kontakt' ?></td>
  <td><?=e($i['buyer_name']?:$i['name'])?><br><small><?=e($i['email'])?> · <?=e($i['phone'])?></small></td>
  <td><?= $i['offer_price'] !== null ? '€ '.number_format((float)$i['offer_price'],2) : '—' ?></td>
  <td><?=nl2br(e($i['message']))?></td>
  <td><?=e(substr($i['created_at'],0,16))?></td>
  <td>
    <?php if($i['inquiry_type']==='purchase' && $i['status']==='Pending'):?>
      <form method="post" class="d-flex gap-1">
        <input type="hidden" name="action" value="respond"><input type="hidden" name="id" value="<?=$i['id']?>">
        <button class="btn btn-sm btn-success" name="status" value="Accepted" onclick="return confirm('Pranoni ofertën? Prona do të hiqet nga ofertat aktive.')">Prano ofertën</button>
        <button class="btn btn-sm btn-outline-danger" name="status" value="Rejected" onclick="return confirm('Refuzoni ofertën?')">Refuzo</button>
      </form>
    <?php elseif($i['inquiry_type']==='contact'):?>
      <form method="post">
        <input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=$i['id']?>">
        <select class="form-select form-select-sm" name="status" onchange="this.form.submit()"><?php foreach(['New','Read','Closed'] as$s):?><option value="<?=$s?>" <?=($i['status']===$s?'selected':'')?>><?=$s?></option><?php endforeach;?></select>
      </form>
    <?php else:?>
      <span class="badge <?= $i['status']==='Accepted'?'text-bg-success':($i['status']==='Rejected'?'text-bg-danger':'text-bg-secondary') ?>"><?=e($i['status'])?></span>
    <?php endif;?>
  </td>
</tr>
<?php endforeach;?>
<?php if(!$inquiries):?><tr><td colspan="7" class="text-center text-muted">Nuk ka kërkesa ende.</td></tr><?php endif;?>
</tbody></table></div>
<?php require __DIR__.'/includes/footer.php'; ?>
