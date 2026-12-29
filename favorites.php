<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit(localizedText('Kërkesa nuk është e vlefshme. Rifresko faqen dhe provo përsëri.'));
  }
  if (($_POST['action'] ?? '') !== 'remove') {
    http_response_code(400);
    exit(localizedText('Veprimi nuk është i vlefshëm.'));
  }
  $propertyId = (int)($_POST['property_id'] ?? 0);
  if ($propertyId <= 0) {
    http_response_code(400);
    exit(localizedText('Prona nuk u gjet.'));
  }
  $remove = db()->prepare("DELETE FROM property_favorites WHERE user_id=? AND property_id=?");
  $remove->execute([$user['id'], $propertyId]);
  if ($remove->rowCount() !== 1) {
    flash('error', 'Prona nuk gjendet te të preferuarat.');
    redirect('/favorites.php');
  }
  flash('success', 'Prona u hoq nga të preferuarat.');
  redirect('/favorites.php');
}

$query = db()->prepare("SELECT p.*,c.name category_name,
  (SELECT id FROM property_images WHERE property_id=p.id ORDER BY id LIMIT 1) image_id,
  (SELECT AVG(rating) FROM property_ratings WHERE property_id=p.id) rating_average,
  (SELECT COUNT(*) FROM property_ratings WHERE property_id=p.id) rating_count
  FROM property_favorites f
  JOIN properties p ON p.id=f.property_id
  JOIN categories c ON c.id=p.category_id
  WHERE f.user_id=? AND p.status='active'
  ORDER BY f.created_at DESC");
$query->execute([$user['id']]);
$properties = $query->fetchAll();

$pageTitle = 'Të preferuarat';
require __DIR__ . '/includes/header.php';
?>
<div class="section-heading mb-3">
  <div><span class="section-kicker"><?=e(localizedText('Llogaria jote'))?></span><h1 class="h3 mb-0"><?=e(localizedText('Pronat e preferuara'))?></h1></div>
  <a class="btn btn-outline-primary" href="/dashboard.php"><?=e(localizedText('Kthehu te paneli'))?></a>
</div>
<?php if (!$properties): ?>
  <div class="alert alert-info"><?=e(localizedText('Nuk ke ruajtur ende prona.'))?> <a href="/index.php"><?=e(localizedText('Shfleto ofertat'))?></a></div>
<?php else: ?>
  <div class="row g-4">
    <?php foreach ($properties as $property): ?>
      <div class="col-md-6 col-lg-4">
        <article class="card property-card h-100">
          <?php if ($property['image_id']): ?>
            <img src="<?=e(propertyImageUrl((int)$property['image_id']))?>" class="property-image" alt="<?=e($property['title'])?>" loading="lazy">
          <?php else: ?>
            <div class="property-image bg-dark d-flex align-items-center justify-content-center text-white"> <?=e(localizedText('Pa foto'))?> </div>
          <?php endif; ?>
          <div class="card-body">
            <span class="badge text-bg-primary"><?=e($property['listing_type'])?></span>
            <h2 class="h5 card-title mt-2"><?=e($property['title'])?></h2>
            <p class="text-muted mb-1"><?=e($property['city'])?> · <?=e($property['category_name'])?></p>
            <p class="fw-bold mb-3">€ <?=number_format((float)$property['price'], 2)?></p>
            <div class="mb-3"><?=propertyRatingSummary((float)($property['rating_average'] ?? 0), (int)$property['rating_count'])?></div>
            <div class="d-grid gap-2">
              <a class="btn btn-outline-dark" href="/property.php?id=<?=(int)$property['id']?>"><?=e(localizedText('Shiko detajet'))?></a>
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="property_id" value="<?=(int)$property['id']?>">
                <button class="btn btn-outline-danger w-100"><?=e(localizedText('Hiq nga të preferuarat'))?></button>
              </form>
            </div>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
