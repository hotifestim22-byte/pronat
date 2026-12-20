<?php
require_once __DIR__.'/includes/bootstrap.php';

if (currentUser()) redirect('/dashboard.php');
$return = $_POST['return'] ?? $_GET['return'] ?? '';
$return = preg_match('/^\\/property\\.php\\?id=\\d+$/', $return) ? $return : '';
$selectedAccountType = $_POST['account_type'] ?? (($_GET['type'] ?? '') === 'seller' ? 'seller' : 'buyer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $email = strtolower(trim($_POST['email'] ?? ''));
  $password = $_POST['password'] ?? '';
  $passwordConfirm = $_POST['password_confirm'] ?? '';
  $accountType = $_POST['account_type'] ?? 'buyer';

  if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('error', 'Vendosni emrin dhe një email të vlefshëm.');
  } elseif (strlen($password) < 6) {
    flash('error', 'Fjalëkalimi duhet të ketë të paktën 6 karaktere.');
  } elseif ($password !== $passwordConfirm) {
    flash('error', 'Fjalëkalimet nuk përputhen.');
  } elseif (!in_array($accountType, ['buyer', 'seller'], true)) {
    flash('error', 'Zgjidhni llojin e llogarisë.');
  } else {
    $role = $accountType === 'seller' ? 'agent' : 'buyer';
    try {
      $stmt = db()->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)");
      $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
      flash('success', 'Llogaria u krijua me sukses. Hyni tani.');
      redirect('/login.php'.($return ? '?return='.rawurlencode($return) : ''));
    } catch (PDOException $e) {
      flash('error', 'Ky email është i regjistruar tashmë.');
    }
  }
}

$pageTitle = 'Regjistrohu';
require __DIR__.'/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h2 class="h4 mb-3">Krijo llogari</h2>
        <form method="post">
          <input type="hidden" name="return" value="<?= e($return) ?>">
          <div class="mb-3">
            <label class="form-label">Emri</label>
            <input class="form-control" name="name" required value="<?= e(trim($_POST['name'] ?? '')) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input class="form-control" type="email" name="email" required value="<?= e(trim($_POST['email'] ?? '')) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Lloji i llogarisë</label>
            <select class="form-select" name="account_type" required>
              <option value="buyer" <?= $selectedAccountType === 'buyer' ? 'selected' : '' ?>>Unë dua të blej një pronë</option>
              <option value="seller" <?= $selectedAccountType === 'seller' ? 'selected' : '' ?>>Unë dua të shes një pronë</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Fjalëkalimi</label>
            <input class="form-control" type="password" name="password" minlength="6" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Përsërit fjalëkalimin</label>
            <input class="form-control" type="password" name="password_confirm" minlength="6" required>
          </div>
          <button class="btn btn-primary w-100">Regjistrohu</button>
        </form>
        <p class="text-center mt-3 mb-0">Ke llogari? <a href="/login.php">Hyr këtu</a></p>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
