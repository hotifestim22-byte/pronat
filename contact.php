<?php
require_once __DIR__.'/includes/bootstrap.php';
$user=currentUser();

if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($_POST['name']??'');
  $email=strtolower(trim($_POST['email']??''));
  $phone=trim($_POST['phone']??'');
  $subject=trim($_POST['subject']??'');
  $message=trim($_POST['message']??'');

  if(!$name||!filter_var($email,FILTER_VALIDATE_EMAIL)||!$phone||!$subject||!$message){
    flash('error','Plotësoni të gjitha fushat dhe vendosni një email të vlefshëm.');
  }else{
    $stmt=db()->prepare("INSERT INTO contact_messages(name,email,phone,subject,message) VALUES(?,?,?,?,?)");
    $stmt->execute([$name,$email,$phone,$subject,$message]);
    flash('success','Mesazhi u dërgua. Administratori do ta shqyrtojë së shpejti.');
    redirect('/contact.php');
  }
}

$pageTitle='Na kontaktoni';require __DIR__.'/includes/header.php';
?>
<section class="contact-hero mb-4">
  <span class="section-kicker">Jemi këtu për t’ju ndihmuar</span>
  <h1>Na kontaktoni</h1>
  <p>Na shkruani për prona, llogarinë tuaj ose ndihmë me platformën.</p>
</section>
<div class="row g-4">
  <div class="col-lg-4">
    <aside class="contact-info-panel">
      <span class="contact-icon">✉</span>
      <h2>Flasim së shpejti</h2>
      <p>Plotësoni formularin dhe mesazhi juaj do të shkojë te ekipi i RealEstate.</p>
      <div class="contact-detail"><small>Përgjigjja</small><strong>Do t’ju përgjigjemi në emailin që shënoni</strong></div>
      <div class="contact-detail"><small>Orari</small><strong>E hënë – E premte, 09:00–17:00</strong></div>
      <div class="contact-detail"><small>Përgjigjja</small><strong>Zakonisht brenda 1 dite pune</strong></div>
    </aside>
  </div>
  <div class="col-lg-8">
    <section class="dashboard-panel contact-form-panel">
      <div class="panel-heading"><div><span class="section-kicker">Formulari i kontaktit</span><h2>Si mund t’ju ndihmojmë?</h2></div></div>
      <form method="post" class="row g-3">
        <div class="col-md-6"><label class="form-label" for="contact-name">Emri i plotë</label><input class="form-control" id="contact-name" name="name" required maxlength="100" value="<?=e($_POST['name']??$user['name']??'')?>"></div>
        <div class="col-md-6"><label class="form-label" for="contact-email">Email</label><input class="form-control" id="contact-email" type="email" name="email" required maxlength="150" value="<?=e($_POST['email']??$user['email']??'')?>"></div>
        <div class="col-md-6"><label class="form-label" for="contact-phone">Telefoni</label><input class="form-control" id="contact-phone" name="phone" required maxlength="30" value="<?=e($_POST['phone']??'')?>"></div>
        <div class="col-md-6"><label class="form-label" for="contact-subject">Tema</label><select class="form-select" id="contact-subject" name="subject" required>
          <option value="">Zgjidh temën</option>
          <?php foreach(['Pyetje për pronë','Ndihmë me llogarinë','Probleme teknike','Tjetër'] as$option):?><option value="<?=e($option)?>" <?=($_POST['subject']??'')===$option?'selected':''?>><?=e($option)?></option><?php endforeach;?>
        </select></div>
        <div class="col-12"><label class="form-label" for="contact-message">Mesazhi</label><textarea class="form-control" id="contact-message" name="message" rows="6" required maxlength="5000" placeholder="Shkruani mesazhin tuaj..."><?=e($_POST['message']??'')?></textarea></div>
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2"><small class="text-muted">Të dhënat përdoren vetëm për t’ju kthyer përgjigje.</small><button class="btn btn-primary px-4">Dërgo mesazhin</button></div>
      </form>
    </section>
  </div>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
