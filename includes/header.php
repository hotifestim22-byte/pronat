<?php $user = currentUser(); ?>
<!doctype html>
<html lang="<?= e(currentLanguage()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'RealEstate') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <link href="/assets/css/style.css?v=6" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg site-nav">
  <div class="container">
    <a class="navbar-brand fw-bold" href="/index.php">RealEstate</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Hap menynë"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="/index.php?type=Sale">Shitje</a></li>
        <li class="nav-item"><a class="nav-link" href="/index.php?type=Rent">Qira</a></li>
        <li class="nav-item"><a class="nav-link" href="/contact.php">Kontakt</a></li>
        <?php if ($user): ?>
          <li class="nav-item"><a class="nav-link" href="/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="/favorites.php">Të preferuarat</a></li>
          <li class="nav-item"><a class="nav-link" href="/shared_properties.php">Të ndara me mua</a></li>
          <?php if ($user['role'] === 'agent'): ?>
            <li class="nav-item"><a class="nav-link" href="/properties.php">Menaxho pronat</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link" href="/logout.php">Dalje (<?= e($user['name']) ?>)</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="/login.php">Kyçu</a></li>
        <?php endif; ?>
        <li class="nav-item ms-lg-2">
          <?php $languageQuery = $_GET; ?>
          <select class="form-select form-select-sm mt-2 mt-lg-1" aria-label="Gjuha" onchange="window.location.href=this.value">
            <?php foreach (['sq' => 'Shqip', 'en' => 'English', 'de' => 'Deutsch', 'it' => 'Italiano'] as $languageCode => $languageName): ?>
              <?php $languageQuery['lang'] = $languageCode; ?>
              <option value="<?= e((parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/') . '?' . http_build_query($languageQuery)) ?>" <?= currentLanguage() === $languageCode ? 'selected' : '' ?>><?= e($languageName) ?></option>
            <?php endforeach; ?>
          </select>
        </li>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>

