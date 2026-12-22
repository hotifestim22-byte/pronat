<?php
require_once __DIR__.'/includes/bootstrap.php';
if (currentUser()) redirect('/dashboard.php');
$return = $_POST['return'] ?? $_GET['return'] ?? '';
$return = preg_match('/^\\/property\\.php\\?id=\\d+$/', $return) ? $return : '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $email=trim($_POST['email']??''); $password=$_POST['password']??'';
  $stmt=db()->prepare("SELECT * FROM users WHERE email=?"); $stmt->execute([$email]); $user=$stmt->fetch();
  if ($user && password_verify($password,$user['password'])) {
    $_SESSION['user']=['id'=>$user['id'],'name'=>$user['name'],'email'=>$user['email'],'role'=>$user['role']];
    redirect($return ?: '/dashboard.php');
  }
  flash('error','Email-i ose fjalëkalimi është i gabuar.');
}
$pageTitle='Hyrje'; require __DIR__.'/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-5"><div class="card"><div class="card-body p-4">
<h3>Hyrje</h3>
<form method="post">
  <input type="hidden" name="return" value="<?= e($return) ?>">
  <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required></div>
  <div class="mb-3"><label class="form-label">Fjalëkalimi</label><input class="form-control" type="password" name="password" required></div>
  <button class="btn btn-primary w-100">Hyr</button>
</form>
<p class="text-center mt-3 mb-0">Nuk kam llogari? <a href="/register.php<?= $return ? '?return='.rawurlencode($return) : '' ?>">Regjistrohu</a></p>
</div></div></div></div>
<?php require __DIR__.'/includes/footer.php'; ?>
