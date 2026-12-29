<?php
require_once __DIR__ . '/includes/bootstrap.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT p.*,c.name category_name,u.name agent_name,u.email agent_email,
  (SELECT id FROM property_images WHERE property_id=p.id ORDER BY id LIMIT 1) image_id,
  (SELECT AVG(rating) FROM property_ratings WHERE property_id=p.id) rating_average,
  (SELECT COUNT(*) FROM property_ratings WHERE property_id=p.id) rating_count
  FROM properties p JOIN categories c ON c.id=p.category_id JOIN users u ON u.id=p.user_id
  WHERE p.id=? AND p.status='active'");
$stmt->execute([$id]); $property = $stmt->fetch();
if (!$property) { http_response_code(404); exit('Prona nuk u gjet.'); }
$user = currentUser();
$isSale = $property['listing_type'] === 'Sale';
$notAvailable = in_array($property['offer_label'], ['reserved','sold'], true);
$isFavorite = false;
$userRating = null;
if ($user) {
  $favoriteQuery=db()->prepare("SELECT 1 FROM property_favorites WHERE user_id=? AND property_id=?");
  $favoriteQuery->execute([$user['id'],$id]);
  $isFavorite=(bool)$favoriteQuery->fetchColumn();
  $ratingQuery=db()->prepare("SELECT rating FROM property_ratings WHERE user_id=? AND property_id=?");
  $ratingQuery->execute([$user['id'],$id]);
  $savedRating=$ratingQuery->fetchColumn();
  $userRating=$savedRating===false?null:(int)$savedRating;
}
$existingOffer = null;
if ($isSale && $user && $user['role'] === 'buyer') {
  $offerQuery = db()->prepare("SELECT * FROM inquiries WHERE property_id=? AND buyer_id=? AND inquiry_type='purchase' AND status='Pending' ORDER BY id DESC LIMIT 1");
  $offerQuery->execute([$id,$user['id']]);
  $existingOffer = $offerQuery->fetch() ?: null;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action=$_POST['action']??'inquiry';
  if (!isValidCsrfToken($_POST['csrf_token']??null)) {
    http_response_code(403);
    exit(localizedText('Kërkesa nuk është e vlefshme. Rifresko faqen dhe provo përsëri.'));
  } elseif ($action==='favorite') {
    if (!$user) {
      http_response_code(403);
      exit(localizedText('Kyçu për të ruajtur pronën.'));
    }
    $favoriteAction=$_POST['favorite_action']??'';
    if ($favoriteAction==='add') {
      $save=db()->prepare("INSERT INTO property_favorites(user_id,property_id) VALUES(?,?) ON DUPLICATE KEY UPDATE created_at=CURRENT_TIMESTAMP");
      $save->execute([$user['id'],$id]);
      flash('success','Prona u ruajt te të preferuarat.');
    } elseif ($favoriteAction==='remove') {
      $remove=db()->prepare("DELETE FROM property_favorites WHERE user_id=? AND property_id=?");
      $remove->execute([$user['id'],$id]);
      flash('success','Prona u hoq nga të preferuarat.');
    } else {
      http_response_code(400);
      exit(localizedText('Veprimi nuk është i vlefshëm.'));
    }
    redirect('/property.php?id='.$id);
  } elseif ($action==='rating') {
    if (!$user || $user['role']!=='buyer') {
      http_response_code(403);
      exit(localizedText('Vetëm blerësit e kyçur mund të vlerësojnë pronat.'));
    }
    $rating=filter_var($_POST['rating']??null,FILTER_VALIDATE_INT);
    if ($rating===false || $rating<1 || $rating>5) {
      flash('error','Zgjidh vlerësim nga 1 deri në 5 yje.');
    } else {
      $save=db()->prepare("INSERT INTO property_ratings(user_id,property_id,rating) VALUES(?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),updated_at=CURRENT_TIMESTAMP");
      $save->execute([$user['id'],$id,$rating]);
      flash('success','Vlerësimi u ruajt.');
    }
    redirect('/property.php?id='.$id);
  } elseif ($action!=='inquiry') {
    http_response_code(400);
    exit(localizedText('Veprimi nuk është i vlefshëm.'));
  } elseif ($notAvailable) {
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
$images=db()->prepare("SELECT id FROM property_images WHERE property_id=?"); $images->execute([$id]); $images=$images->fetchAll();
$pageTitle=$property['title']; require __DIR__.'/includes/header.php';
?>
<a href="/index.php" class="btn btn-link px-0">&larr; Kthehu te ofertat</a>
<div class="row g-4">
  <div class="col-lg-8">
    <?php if ($images): ?><div class="property-gallery <?= count($images)===1?'property-gallery--single':'' ?>"><?php foreach ($images as $img): ?><img src="<?=e(propertyImageUrl((int)$img['id']))?>" class="property-gallery-image" alt="<?= e($property['title']) ?>" loading="lazy"><?php endforeach; ?></div>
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
    <?php
      $latitude=(float)$property['latitude'];
      $longitude=(float)$property['longitude'];
      $mapBounds=implode(',',[
        number_format($longitude-0.01,7,'.',''),
        number_format($latitude-0.006,7,'.',''),
        number_format($longitude+0.01,7,'.',''),
        number_format($latitude+0.006,7,'.',''),
      ]);
      $mapMarker=number_format($latitude,7,'.','').','.number_format($longitude,7,'.','');
      $mapUrl='https://www.openstreetmap.org/export/embed.html?'.http_build_query([
        'bbox'=>$mapBounds,
        'layer'=>'mapnik',
        'marker'=>$mapMarker,
      ],'','&',PHP_QUERY_RFC3986);
    ?>
    <iframe class="property-map property-map--detail" src="<?=e($mapUrl)?>" title="<?=e(localizedText('Harta e lokacionit të pronës'))?>" loading="lazy" referrerpolicy="no-referrer"></iframe>
  <?php else: ?>
    <div class="alert alert-info mb-0">Shitësi nuk e ka shtuar lokacionin e saktë në hartë.</div>
  <?php endif; ?>
</section>
<section class="property-engagement row g-3 mt-2">
  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body">
      <h2 class="h5 mb-2"><?=e(localizedText('Vlerësimi mesatar'))?></h2>
      <div class="mb-3"><?=propertyRatingSummary((float)($property['rating_average']??0),(int)$property['rating_count'])?></div>
      <?php if($user&&$user['role']==='buyer'):?>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
          <input type="hidden" name="action" value="rating">
          <fieldset class="mb-3">
            <legend class="form-label fs-6"><?=e(localizedText('Vlerësimi yt'))?></legend>
            <div class="rating-options">
              <?php for($ratingValue=1;$ratingValue<=5;$ratingValue++):$ratingLabel=$ratingValue===1?'1 yll':$ratingValue.' yje';?>
                <label class="rating-option" for="property-rating-<?=$ratingValue?>">
                  <input class="visually-hidden" type="radio" name="rating" id="property-rating-<?=$ratingValue?>" value="<?=$ratingValue?>" aria-label="<?=e(localizedText($ratingLabel))?>" required <?= $userRating===$ratingValue?'checked':''?>>
                  <span aria-hidden="true"><?=str_repeat('★',$ratingValue)?></span>
                </label>
              <?php endfor;?>
            </div>
          </fieldset>
          <button class="btn btn-primary"><?=e(localizedText($userRating===null?'Vlerëso pronën':'Përditëso vlerësimin'))?></button>
        </form>
      <?php elseif(!$user):?>
        <p><?=e(localizedText('Kyçu për të ruajtur pronën; vetëm blerësit mund ta vlerësojnë.'))?></p>
        <a class="btn btn-outline-primary" href="/login.php?return=<?=rawurlencode('/property.php?id='.$id)?>"><?=e(localizedText('Kyçu'))?></a>
      <?php else:?>
        <p class="mb-0"><?=e(localizedText('Vetëm blerësit e kyçur mund të vlerësojnë pronat.'))?></p>
      <?php endif;?>
    </div></div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100"><div class="card-body d-flex align-items-center justify-content-center">
      <?php if($user):?>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
          <input type="hidden" name="action" value="favorite">
          <input type="hidden" name="favorite_action" value="<?=$isFavorite?'remove':'add'?>">
          <button class="btn <?=$isFavorite?'btn-outline-danger':'btn-outline-primary'?>"><?=e(localizedText($isFavorite?'Hiq nga të preferuarat':'Ruaj te të preferuarat'))?></button>
        </form>
      <?php elseif(!$user):?>
        <a class="btn btn-outline-primary" href="/login.php?return=<?=rawurlencode('/property.php?id='.$id)?>"><?=e(localizedText('Kyçu për të ruajtur pronën.'))?></a>
      <?php endif;?>
    </div></div>
  </div>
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
  <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
  <input type="hidden" name="action" value="inquiry">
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
