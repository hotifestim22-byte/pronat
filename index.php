<?php
require_once __DIR__ . '/includes/bootstrap.php';

$q = trim($_GET['q'] ?? '');
$city = trim($_GET['city'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);
$type = $_GET['type'] ?? 'Sale';
$min = $_GET['min'] ?? '';
$max = $_GET['max'] ?? '';
$sql = "SELECT p.*, c.name AS category_name, u.name AS seller_name,
        (SELECT id FROM property_images pi WHERE pi.property_id=p.id ORDER BY pi.id LIMIT 1) AS image_id,
        (SELECT AVG(pr.rating) FROM property_ratings pr WHERE pr.property_id=p.id) AS rating_average,
        (SELECT COUNT(*) FROM property_ratings pr WHERE pr.property_id=p.id) AS rating_count
        FROM properties p JOIN categories c ON c.id=p.category_id JOIN users u ON u.id=p.user_id
        WHERE p.status='active'";
$params = [];
if ($q !== '') { $sql .= " AND p.title LIKE ?"; $params[] = "%$q%"; }
if ($city !== '') { $sql .= " AND p.city LIKE ?"; $params[] = "%$city%"; }
if ($categoryId > 0) { $sql .= " AND p.category_id=?"; $params[] = $categoryId; }
if (in_array($type, ['Sale','Rent'], true)) { $sql .= " AND p.listing_type=?"; $params[] = $type; }
if (is_numeric($min)) { $sql .= " AND p.price>=?"; $params[] = $min; }
if (is_numeric($max)) { $sql .= " AND p.price<=?"; $params[] = $max; }
$sql .= " ORDER BY p.created_at DESC";
$stmt = db()->prepare($sql); $stmt->execute($params);
$properties = $stmt->fetchAll();
$featuredProperty = $properties[0] ?? null;
$activeCount = (int)db()->query("SELECT COUNT(*) FROM properties WHERE status='active'")->fetchColumn();
$saleCount = (int)db()->query("SELECT COUNT(*) FROM properties WHERE status='active' AND listing_type='Sale'")->fetchColumn();
$rentCount = (int)db()->query("SELECT COUNT(*) FROM properties WHERE status='active' AND listing_type='Rent'")->fetchColumn();
$mapProperties = array_values(array_filter(array_map(static function (array $property): array {
    return [
        'id' => (int)$property['id'],
        'title' => $property['title'],
        'city' => $property['city'],
        'address' => $property['address'],
        'offer_label' => offerLabelText($property['offer_label']),
        'offer_label_class' => offerLabelClass($property['offer_label']),
        'price' => (float)$property['price'],
        'latitude' => $property['latitude'] === null ? null : (float)$property['latitude'],
        'longitude' => $property['longitude'] === null ? null : (float)$property['longitude'],
    ];
}, $properties), static fn(array $property): bool => $property['latitude'] !== null && $property['longitude'] !== null));
$categories = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$pageTitle = 'Ofertat e pronave';
require __DIR__ . '/includes/header.php';
?>
<section class="home-dashboard mb-4">
  <div class="dashboard-welcome">
    <div class="welcome-copy">
      <span class="section-kicker">RealEstate · Përmbledhje</span>
      <h1><?= $type === 'Rent' ? 'Gjeni pronën tuaj të radhës me qira' : 'Gjeni vendin ku fillon kapitulli juaj i ri' ?></h1>
      <p>Eksploroni prona të përzgjedhura, krahasoni lokacionet dhe kontaktoni shitësit direkt.</p>
      <?php if (!currentUser()): ?>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-primary" href="/register.php">Krijo llogari</a>
          <a class="btn btn-outline-primary" href="/register.php?type=seller">Publiko pronë</a>
        </div>
      <?php else: ?>
        <a class="btn btn-primary" href="/dashboard.php">Hap panelin tim</a>
      <?php endif; ?>
    </div>
    <div class="welcome-stats">
      <article class="overview-stat">
        <span class="stat-icon">⌂</span>
        <span class="stat-label">Prona aktive</span>
        <strong><?= $activeCount ?></strong>
        <small>Në të gjitha kategoritë</small>
      </article>
      <article class="overview-stat overview-stat--accent">
        <span class="stat-icon">↗</span>
        <span class="stat-label">Për shitje</span>
        <strong><?= $saleCount ?></strong>
        <small>Gati për ofertë</small>
      </article>
      <article class="overview-stat overview-stat--mint">
        <span class="stat-icon">⌂</span>
        <span class="stat-label">Me qira</span>
        <strong><?= $rentCount ?></strong>
        <small>Oferta të përditësuara</small>
      </article>
    </div>
  </div>
  <?php if ($featuredProperty): ?>
    <article class="featured-property">
      <div class="featured-visual">
        <?php if ($featuredProperty['image_id']): ?>
          <img src="<?=e(propertyImageUrl((int)$featuredProperty['image_id']))?>" alt="<?= e($featuredProperty['title']) ?>">
        <?php else: ?>
          <div class="featured-placeholder"><span>Pronë e veçuar</span><strong><?= e($featuredProperty['city']) ?></strong></div>
        <?php endif; ?>
        <span class="featured-tag">Zgjedhja e javës</span>
      </div>
      <div class="featured-info">
        <div><span class="badge text-bg-primary"><?= e($featuredProperty['listing_type']) ?></span><?php if($featuredProperty['offer_label']!=='none'):?> <span class="badge <?=e(offerLabelClass($featuredProperty['offer_label']))?>"><?=e(offerLabelText($featuredProperty['offer_label']))?></span><?php endif;?> <span class="text-muted ms-2"><?= e($featuredProperty['category_name']) ?></span></div>
        <h2><?= e($featuredProperty['title']) ?></h2>
        <div><?= propertyRatingSummary((float)($featuredProperty['rating_average'] ?? 0), (int)$featuredProperty['rating_count']) ?></div>
        <p><?= e($featuredProperty['city']) ?> · <?= e($featuredProperty['address']) ?></p>
        <div class="featured-bottom">
          <strong>€ <?= number_format((float)$featuredProperty['price'], 2) ?></strong>
          <a class="btn btn-primary" href="/property.php?id=<?= (int)$featuredProperty['id'] ?>">Shiko pronën <span aria-hidden="true">→</span></a>
        </div>
      </div>
    </article>
  <?php endif; ?>
</section>
<div class="section-heading mb-3"><div><span class="section-kicker">Kërko sipas nevojës</span><h2 class="h4 mb-0">Filtro ofertat</h2></div></div>
<form class="card card-body mb-4" method="get">
  <div class="row g-2">
    <div class="col-md-2"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Titulli"></div>
    <div class="col-md-2"><input class="form-control" name="city" value="<?= e($city) ?>" placeholder="Qyteti"></div>
    <div class="col-md-2"><select class="form-select" name="category"><option value="0">Kategori</option><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $categoryId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><select class="form-select" name="type"><option value="" <?= $type === '' ? 'selected' : '' ?>>Të gjitha</option><option value="Sale" <?= $type==='Sale'?'selected':'' ?>>Sale</option><option value="Rent" <?= $type==='Rent'?'selected':'' ?>>Rent</option></select></div>
    <div class="col-md-1"><input class="form-control" name="min" value="<?= e((string)$min) ?>" placeholder="Min"></div>
    <div class="col-md-1"><input class="form-control" name="max" value="<?= e((string)$max) ?>" placeholder="Max"></div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary">Filtro</button></div>
  </div>
</form>
<div class="section-heading mb-3"><div><span class="section-kicker">Zbulo mundësitë</span><h2 class="h3 mb-0">Pronat aktive</h2></div><span class="text-muted small"><?= count($properties) ?> rezultate</span></div>
<div class="row g-4">
<?php foreach ($properties as $p): ?>
  <div class="col-md-6 col-lg-4">
    <div class="card property-card h-100">
      <?php if ($p['image_id']): ?>
        <img src="<?=e(propertyImageUrl((int)$p['image_id']))?>" class="property-image" alt="<?= e($p['title']) ?>">
      <?php else: ?>
        <div class="property-image bg-dark d-flex align-items-center justify-content-center text-white text-center p-3">
          <span>Pa foto</span>
        </div>
      <?php endif; ?>
      <div class="card-body">
        <span class="badge text-bg-primary"><?= e($p['listing_type']) ?></span>
        <?php if($p['offer_label']!=='none'):?><span class="badge <?=e(offerLabelClass($p['offer_label']))?>"><?=e(offerLabelText($p['offer_label']))?></span><?php endif;?>
        <h5 class="card-title mt-2"><?= e($p['title']) ?></h5>
        <p class="text-muted mb-1"><?= e($p['city']) ?> · <?= e($p['category_name']) ?></p>
        <p class="text-muted mb-1"><small>Publikuar nga: <?= e($p['seller_name']) ?></small></p>
        <p class="fw-bold mb-3">€ <?= number_format((float)$p['price'], 2) ?></p>
        <div class="mb-3"><?= propertyRatingSummary((float)($p['rating_average'] ?? 0), (int)$p['rating_count']) ?></div>
        <a class="btn btn-outline-dark w-100" href="/property.php?id=<?= $p['id'] ?>">Shiko detajet</a>
      </div>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$properties): ?><div class="col-12"><div class="alert alert-info">Nuk u gjetën prona.</div></div><?php endif; ?>
</div>
<section class="map-section mt-5 mb-4">
  <div class="d-flex justify-content-between align-items-end gap-3 mb-3">
    <div><span class="section-kicker">Gjej adresën në hartë</span><h2 class="h3 mb-0">Lokacionet e pronave aktive</h2></div>
    <span class="text-muted small"><?= count($mapProperties) ?> nga <?= count($properties) ?> prona të shfaqura</span>
  </div>
  <div id="properties-map" class="property-map" aria-label="Harta e lokacioneve të pronave aktive"></div>
  <?php if (count($mapProperties) < count($properties) && currentUser() && currentUser()['role'] === 'agent'): ?>
    <p class="alert alert-warning mt-3 mb-0">Disa prona nuk kanë pikë të caktuar. Redaktoji dhe vendos shënuesin te adresa e saktë: <a href="/properties.php">Menaxho pronat</a>.</p>
  <?php endif; ?>
  <script type="application/json" id="properties-map-data"><?= json_encode($mapProperties, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?></script>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
