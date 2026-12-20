<?php
require_once __DIR__ . '/includes/bootstrap.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT p.*,c.name category_name,u.name agent_name,u.email agent_email,
  (SELECT image_path FROM property_images WHERE property_id=p.id ORDER BY id LIMIT 1) image
  FROM properties p JOIN categories c ON c.id=p.category_id JOIN users u ON u.id=p.user_id
  WHERE p.id=? AND p.status='active'");
$stmt->execute([$id]); $property = $stmt->fetch();
if (!$property) { http_response_code(404); exit('Prona nuk u gjet.'); }
$user = currentUser();
$isSale = $property['listing_type'] === 'Sale';
$notAvailable = in_array($property['offer_label'], ['reserved','sold'], true);
$existingOffer = null;
if ($isSale && $user && $user['role'] === 'buyer') {
  $offerQuery = db()->prepare("SELECT * FROM inquiries WHERE property_id=? AND buyer_id=? AND inquiry_type='purchase' AND status='Pending' ORDER BY id DESC LIMIT 1");
  $offerQuery->execute([$id,$user['id']]);
  $existingOffer = $offerQuery->fetch() ?: null;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($notAvailable) {
    flash('error',$property['offer_label']==='sold'?'Kjo pronë është shitur dhe nuk pranon më kërkesa.':'Kjo pronë është e rezervuar dhe nuk pranon kërkesa të reja.');
    redirect('/property.php?id='.$id);
  } elseif ($isSale && (!$user || $user['role'] !== 'buyer')) {
    if ($user) {
      flash('error','Vetëm blerësit mund të dërgojnë ofertë për blerje.');
      redirect('/property.php?id='.$id);
    }
    flash('error','Për të dërguar ofertë për blerje duhet të kyçeni me llogari blerësi.');
    redirect('/login.php?return='.rawurlencode('/property.php?id='.$id));
  } else {
    $name = $user['name'] ?? trim($_POST['name'] ?? '');
    $email = $user['email'] ?? trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $offerPrice = $isSale ? filter_var($_POST['offer_price'] ?? null,FILTER_VALIDATE_FLOAT) : null;
    if (!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || !$phone || !$message || ($isSale && ($offerPrice === false || $offerPrice <= 0))) {
      flash('error',$isSale ? 'Vendosni ofertë të vlefshme, telefon dhe mesazh.' : 'Plotësoni telefonin dhe mesazhin.');
    } elseif ($user && (int)$user['id'] === (int)$property['user_id']) {
      flash('error','Nuk mund të dërgoni kërkesë për pronën tuaj.');
    } else {
      if ($isSale) {
        $offerId = (int)($_POST['offer_id'] ?? 0);
        $pending = db()->prepare("SELECT id FROM inquiries WHERE id=? AND property_id=? AND buyer_id=? AND inquiry_type='purchase' AND status='Pending'");
        if ($offerId > 0) {
          $pending->execute([$offerId,$id,$user['id']]);
          $pendingId = $pending->fetchColumn();
        } else {
          $pending = db()->prepare("SELECT id FROM inquiries WHERE property_id=? AND buyer_id=? AND inquiry_type='purchase' AND status='Pending' ORDER BY id DESC LIMIT 1");
          $pending->execute([$id,$user['id']]);
          $pendingId = $pending->fetchColumn();
        }
        if ($offerId > 0 && !$pendingId) {
          flash('error','Oferta nuk është më në pritje dhe nuk mund të ndryshohet.');
          redirect('/property.php?id='.$id);
        } elseif ($pendingId) {
          $update=db()->prepare("UPDATE inquiries SET offer_price=?,phone=?,message=? WHERE id=? AND buyer_id=? AND status='Pending'");
          $update->execute([$offerPrice,$phone,$message,$pendingId,$user['id']]);
          flash('success','Oferta juaj u përditësua dhe shitësi mund ta shqyrtojë.');
        } else {
          $in=db()->prepare("INSERT INTO inquiries(property_id,buyer_id,inquiry_type,offer_price,name,email,phone,message,status) VALUES(?,?,'purchase',?,?,?,?,?,'Pending')");
          $in->execute([$id,$user['id'],$offerPrice,$name,$email,$phone,$message]);
          flash('success','Oferta juaj iu dërgua shitësit. Mund ta përcillni statusin te ofertat e mia.');
        }
      } else {
        $in=db()->prepare("INSERT INTO inquiries(property_id,buyer_id,inquiry_type,name,email,phone,message,status) VALUES(?,?,'contact',?,?,?,?,'New')");
        $in->execute([$id,$user['id'] ?? null,$name,$email,$phone,$message]);
        flash('success','Kërkesa u dërgua me sukses.');
      }
    }
  }
  redirect('/property.php?id='.$id);
}
$images=db()->prepare("SELECT * FROM property_images WHERE property_id=?"); $images->execute([$id]); $images=$images->fetchAll();
$pageTitle=$property['title']; require __DIR__.'/includes/header.php';
?>
<a href="/index.php" class="btn btn-link px-0">&larr; Kthehu te ofertat</a>
<div class="row g-4">
  <div class="col-lg-8">
    <?php if (currentUser() && $images): ?><div id="propertyCarousel" class="carousel slide" data-bs-ride="carousel"><div class="carousel-inner"><?php foreach ($images as $i=>$img): ?><div class="carousel-item <?= $i===0?'active':'' ?>"><img src="/uploads/<?= e($img['image_path']) ?>" class="d-block w-100" style="height:420px;object-fit:cover" alt=""></div><?php endforeach; ?></div><button class="carousel-control-prev" type="button" data-bs-target="#propertyCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button><button class="carousel-control-next" type="button" data-bs-target="#propertyCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button></div>
    <?php elseif (!currentUser()): ?><div class="bg-dark text-white d-flex flex-column align-items-center justify-content-center text-center p-4" style="height:420px"><h4>Fotot janë vetëm për përdoruesit e kyçur</h4><a class="btn btn-light mt-2" href="/login.php">Kyçu për të parë fotot</a></div>
    <?php else: ?><div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="height:420px">Pa foto</div><?php endif; ?>
  </div>
  <div class="col-lg-4">
    <div class="card"><div class="card-body">
      <span class="badge text-bg-primary"><?= e($property['listing_type']) ?></span>
      <?php if($property['offer_label']!=='none'):?><span class="badge <?=e(offerLabelClass($property['offer_label']))?>"><?=e(offerLabelText($property['offer_label']))?></span><?php endif;?>
      <h2 class="mt-2"><?= e($property['title']) ?></h2>
      <h4>€ <?= number_format((float)$property['price'],2) ?></h4>
      <p class="mb-1"><strong>Qyteti:</strong> <?= e($property['city']) ?></p>
      <p class="mb-1"><strong>Adresa:</strong> <?= e($property['address']) ?></p>
      <p class="mb-1"><strong>Sipërfaqja:</strong> <?= e((string)$property['area_m2']) ?> m²</p>
      <p><strong>Kategoria:</strong> <?= e($property['category_name']) ?></p>
      <hr><p><?= nl2br(e($property['description'])) ?></p>
    </div></div>
  </div>
</div>
<section class="map-section mt-4">
  <div class="mb-3"><span class="section-kicker">Lokacioni</span><h2 class="h4 mb-0"><?= e($property['city']) ?></h2></div>
  <?php if ($property['latitude'] !== null && $property['longitude'] !== null): ?>
    <div id="property-detail-map" class="property-map property-map--detail"></div>
    <script type="application/json" id="property-detail-map-data"><?= json_encode([
      'title' => $property['title'],
      'city' => $property['city'],
      'address' => $property['address'],
      'latitude' => (float)$property['latitude'],
      'longitude' => (float)$property['longitude'],
    ], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?></script>
  <?php else: ?>
    <div class="alert alert-info mb-0">Shitësi nuk e ka shtuar lokacionin e saktë në hartë.</div>
  <?php endif; ?>
</section>
<div class="card mt-4"><div class="card-header"><strong><?= $isSale ? ($existingOffer ? 'Përditëso ofertën për blerje' : 'Dërgo ofertë për blerje') : 'Dërgo kërkesë për këtë pronë' ?></strong></div><div class="card-body">
<?php if($notAvailable): ?>
  <div class="alert alert-warning mb-0"><?= $property['offer_label']==='sold'?'Kjo pronë është shitur.':'Kjo pronë është e rezervuar për momentin.' ?></div>
<?php elseif ($isSale && $user && $user['role'] !== 'buyer'): ?>
  <p>Vetëm përdoruesit me llogari blerësi mund të dërgojnë ofertë për këtë pronë.</p>
<?php elseif ($isSale && !$user): ?>
  <p>Për të dërguar ofertë, kyçuni me llogari blerësi. Shitësi do ta shqyrtojë kërkesën dhe mund ta pranojë ose refuzojë.</p>
  <a class="btn btn-primary" href="/login.php?return=<?= rawurlencode('/property.php?id='.$id) ?>">Kyçu për të dërguar ofertë</a>
  <a class="btn btn-outline-primary" href="/register.php?return=<?= rawurlencode('/property.php?id='.$id) ?>">Regjistrohu si blerës</a>
<?php else: ?>
<form method="post" class="row g-3">
  <?php if ($existingOffer): ?><input type="hidden" name="offer_id" value="<?= (int)$existingOffer['id'] ?>"><?php endif; ?>
  <?php if (!$user): ?>
  <div class="col-md-4"><label class="form-label">Emri</label><input class="form-control" name="name" required></div>
  <div class="col-md-4"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required></div>
  <?php else: ?>
  <div class="col-md-6"><label class="form-label">Emri</label><input class="form-control" value="<?= e($user['name']) ?>" readonly></div>
  <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" value="<?= e($user['email']) ?>" readonly></div>
  <?php endif; ?>
  <div class="col-md-4"><label class="form-label">Telefoni</label><input class="form-control" name="phone" required value="<?= e($existingOffer['phone'] ?? '') ?>"></div>
  <?php if ($isSale): ?>
  <div class="col-md-4"><label class="form-label">Oferta juaj (€)</label><input class="form-control" name="offer_price" type="number" min="1" step="0.01" value="<?= e((string)($existingOffer['offer_price'] ?? $property['price'])) ?>" required></div>
  <?php endif; ?>
  <div class="col-12"><label class="form-label"><?= $isSale ? 'Mesazhi për shitësin' : 'Mesazhi' ?></label><textarea class="form-control" name="message" rows="4" required placeholder="<?= $isSale ? 'Shkruani një mesazh për ofertën tuaj' : '' ?>"><?= e($existingOffer['message'] ?? '') ?></textarea></div>
  <div class="col-12"><button class="btn btn-primary"><?= $isSale ? ($existingOffer ? 'Përditëso ofertën' : 'Dërgo ofertën e blerjes') : 'Dërgo kërkesën' ?></button></div>
</form>
<?php endif; ?>
</div></div>
<?php require __DIR__.'/includes/footer.php'; ?>
