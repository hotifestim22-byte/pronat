<?php
require_once __DIR__.'/includes/bootstrap.php';
$user=requireLogin();

$query=db()->prepare("SELECT p.*,c.name category_name,sender.name shared_by,ps.shared_at,
  (SELECT id FROM property_images WHERE property_id=p.id ORDER BY id LIMIT 1) image_id,
  (SELECT AVG(rating) FROM property_ratings WHERE property_id=p.id) rating_average,
  (SELECT COUNT(*) FROM property_ratings WHERE property_id=p.id) rating_count
  FROM property_shares ps
  JOIN properties p ON p.id=ps.property_id
  JOIN categories c ON c.id=p.category_id
  JOIN users sender ON sender.id=ps.sender_id
  WHERE ps.recipient_id=? AND p.status='active'
  ORDER BY ps.shared_at DESC,ps.id DESC");
$query->execute([$user['id']]);
$properties=$query->fetchAll();

$pageTitle='Të ndara me mua';
require __DIR__.'/includes/header.php';
?>
<div class="section-heading mb-3">
  <div><span class="section-kicker">Llogaria jote</span><h1 class="h3 mb-0">Prona të ndara me mua</h1></div>
  <a class="btn btn-outline-primary" href="/dashboard.php">Kthehu te paneli</a>
</div>
<?php if (!$properties): ?>
  <div class="alert alert-info">Ende nuk ke prona të ndara me ty. <a href="/index.php">Shfleto ofertat</a></div>
<?php else: ?>
  <div class="row g-4">
    <?php foreach ($properties as $property): ?>
      <div class="col-md-6 col-lg-4">
        <article class="card property-card h-100">
          <?php if ($property['image_id']): ?>
            <img src="<?=e(propertyImageUrl((int)$property['image_id']))?>" class="property-image" alt="<?=e($property['title'])?>" loading="lazy">
          <?php else: ?>
            <div class="property-image bg-dark d-flex align-items-center justify-content-center text-white"><?=e(localizedText('Pa foto'))?></div>
          <?php endif; ?>
          <div class="card-body">
            <span class="badge text-bg-primary"><?=e($property['listing_type'])?></span>
            <?php if($property['offer_label']!=='none'):?><span class="badge <?=e(offerLabelClass($property['offer_label']))?>"><?=e(offerLabelText($property['offer_label']))?></span><?php endif;?>
            <h2 class="h5 card-title mt-2"><?=e($property['title'])?></h2>
            <p class="text-muted mb-1"><?=e($property['city'])?> · <?=e($property['category_name'])?></p>
            <p class="text-muted mb-1">Ndarë nga: <?=e($property['shared_by'])?></p>
            <p class="text-muted mb-1"><small><?=e((new DateTimeImmutable($property['shared_at']))->format('d.m.Y H:i'))?></small></p>
            <p class="fw-bold mb-3">€ <?=number_format((float)$property['price'],2)?></p>
            <div class="mb-3"><?=propertyRatingSummary((float)($property['rating_average']??0),(int)$property['rating_count'])?></div>
            <a class="btn btn-outline-dark w-100" href="/property.php?id=<?=(int)$property['id']?>"><?=e(localizedText('Shiko detajet'))?></a>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
