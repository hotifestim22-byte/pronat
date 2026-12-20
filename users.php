<?php
require_once __DIR__.'/includes/bootstrap.php';
requireRole(['admin']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $action=$_POST['action']??'';
  if($action==='create'){
    $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$password=$_POST['password']??'';
    if(!$name||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<6){flash('error','Plotësoni të dhënat; fjalëkalimi minimal 6 karaktere.');}
    else{try{$q=db()->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)");$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),'agent']);flash('success','Llogaria e agjentit u krijua.');}catch(PDOException $e){flash('error','Ky email është i regjistruar.');}}
  }elseif($action==='delete'){
    $id=(int)$_POST['id'];$q=db()->prepare("DELETE FROM users WHERE id=? AND role='agent'");$q->execute([$id]);flash('success','Agjenti u fshi.');
  }
  redirect('/users.php');
}
$users=db()->query("SELECT u.*,COUNT(p.id) property_count FROM users u LEFT JOIN properties p ON p.user_id=u.id GROUP BY u.id ORDER BY u.role,u.name")->fetchAll();
$pageTitle='Përdoruesit';require __DIR__.'/includes/header.php';
?>
<h2>Përdoruesit</h2><div class="row g-4"><div class="col-md-4"><div class="card"><div class="card-header">Shto agjent</div><div class="card-body"><form method="post"><input type="hidden" name="action" value="create">
<label class="form-label">Emri</label><input class="form-control mb-2" name="name" required><label class="form-label">Email</label><input class="form-control mb-2" type="email" name="email" required><label class="form-label">Fjalëkalimi</label><input class="form-control mb-3" type="password" name="password" minlength="6" required><button class="btn btn-primary">Krijo</button></form></div></div></div>
<div class="col-md-8"><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Emri</th><th>Email</th><th>Roli</th><th>Pronat</th><th></th></tr></thead><tbody>
<?php foreach($users as$u):?><tr><td><?=e($u['name'])?></td><td><?=e($u['email'])?></td><td><?=e($u['role'])?></td><td><?=$u['property_count']?></td><td><?php if($u['role']==='agent'):?><form method="post" class="d-inline" onsubmit="return confirm('Fshi agjentin?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$u['id']?>"><button class="btn btn-sm btn-outline-danger">Fshi</button></form><?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div></div></div>
<?php require __DIR__.'/includes/footer.php'; ?>
