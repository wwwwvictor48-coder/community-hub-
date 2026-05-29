<?php
require_once __DIR__ . '/includes/functions.php';
define('PAGE_TITLE', 'Home');
$pdo = getDB();
$lang = $_SESSION['lang'] ?? 'en';
$nameCol = "name_{$lang}";
$descCol = "description_{$lang}";

// Stats
$stats = [
    'services'  => (int)$pdo->query('SELECT COUNT(*) FROM services WHERE status="active"')->fetchColumn(),
    'resources' => (int)$pdo->query('SELECT COUNT(*) FROM resources WHERE status="available"')->fetchColumn(),
    'providers' => (int)$pdo->query('SELECT COUNT(*) FROM service_providers WHERE status="active"')->fetchColumn(),
    'clients'   => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role="client"')->fetchColumn(),
];

// Featured services (latest 6)
$featuredServices = $pdo->query(
    "SELECT s.*, sp.name AS provider_name, sp.location AS provider_location
     FROM services s JOIN service_providers sp ON s.provider_id=sp.id
     WHERE s.status='active' ORDER BY s.created_at DESC LIMIT 6"
)->fetchAll();

// Featured resources (latest 6)
$featuredResources = $pdo->query(
    "SELECT r.*, sp.name AS provider_name
     FROM resources r JOIN service_providers sp ON r.provider_id=sp.id
     WHERE r.status='available' ORDER BY r.created_at DESC LIMIT 6"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('site_name') ?> — <?= t('tagline') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
</head>
<body class="lang-<?= $lang ?>">
<?php include __DIR__ . '/includes/header.php'; ?>

<!-- HERO -->
<section class="hero">
  <div class="hero-bg"></div>
  <div class="container hero-inner">
    <div class="hero-content">
      <div class="hero-badge"><?= $lang === 'sw' ? 'Mfumo Mpya wa Jamii' : 'Community-Powered Platform' ?></div>
      <h1 class="hero-title">
        <?= $lang === 'sw'
          ? 'Rasilimali na Huduma za<br><span>Jamii Yako</span>'
          : 'Community Resources &<br><span>Services, Simplified</span>' ?>
      </h1>
      <p class="hero-subtitle"><?= t('tagline') ?></p>
      <div class="hero-actions">
        <a href="<?= BASE_URL ?>services.php" class="btn btn-primary btn-lg"><?= t('browse_services') ?></a>
        <a href="<?= BASE_URL ?>resources.php" class="btn btn-outline-white btn-lg"><?= t('browse_resources') ?></a>
      </div>
    </div>
    <div class="hero-visual">
      <div class="hero-card-stack">
        <div class="hero-card hc-1">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="28"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <div><strong><?= number_format($stats['clients']) ?>+</strong><span><?= $lang === 'sw' ? 'Wanachama' : 'Members' ?></span></div>
        </div>
        <div class="hero-card hc-2">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="28"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
          <div><strong><?= number_format($stats['resources']) ?></strong><span><?= $lang === 'sw' ? 'Rasilimali' : 'Resources' ?></span></div>
        </div>
        <div class="hero-card hc-3">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="28"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          <div><strong><?= $lang === 'sw' ? 'Salama' : 'Secure' ?></strong><span><?= $lang === 'sw' ? 'Mfumo' : 'System' ?></span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- STATS BAR -->
<section class="stats-bar">
  <div class="container stats-grid">
    <div class="stat-item">
      <span class="stat-number"><?= number_format($stats['services']) ?></span>
      <span class="stat-label"><?= t('services') ?></span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
      <span class="stat-number"><?= number_format($stats['resources']) ?></span>
      <span class="stat-label"><?= t('resources') ?></span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
      <span class="stat-number"><?= number_format($stats['providers']) ?></span>
      <span class="stat-label"><?= $lang === 'sw' ? 'Watoa Huduma' : 'Providers' ?></span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
      <span class="stat-number"><?= number_format($stats['clients']) ?></span>
      <span class="stat-label"><?= $lang === 'sw' ? 'Wanachama' : 'Members' ?></span>
    </div>
  </div>
</section>

<!-- FEATURED SERVICES -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-badge"><?= $lang === 'sw' ? 'Huduma Zetu' : 'Our Services' ?></div>
        <h2><?= t('browse_services') ?></h2>
        <p><?= $lang === 'sw' ? 'Tafuta huduma zinazokufaa kutoka kwa watoa huduma wa jumuiya' : 'Find the right service from our community providers' ?></p>
      </div>
      <a href="<?= BASE_URL ?>services.php" class="btn btn-outline"><?= $lang === 'sw' ? 'Ona Zote' : 'View All' ?></a>
    </div>
    <div class="cards-grid">
      <?php foreach ($featuredServices as $svc): ?>
      <div class="card service-card">
        <div class="card-icon-wrap">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><polyline points="12 8 12 12 14 14"/></svg>
        </div>
        <div class="card-body">
          <div class="card-category"><?= htmlspecialchars($svc['category'] ?? '') ?></div>
          <h3 class="card-title"><?= htmlspecialchars($svc[$nameCol] ?? $svc['name_en']) ?></h3>
          <p class="card-desc"><?= htmlspecialchars(mb_substr($svc[$descCol] ?? $svc['description_en'] ?? '', 0, 100)) ?>...</p>
          <div class="card-meta">
            <span class="card-provider">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
              <?= htmlspecialchars($svc['location']) ?>
            </span>
            <span class="card-cost"><?= formatMoney((float)$svc['cost']) ?></span>
          </div>
        </div>
        <div class="card-footer">
          <span class="provider-tag"><?= htmlspecialchars($svc['provider_name']) ?></span>
          <a href="<?= BASE_URL ?>services.php?id=<?= $svc['id'] ?>" class="btn btn-sm btn-primary"><?= t('book_now') ?></a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="how-it-works">
  <div class="container">
    <div class="section-header center">
      <div class="section-badge"><?= $lang === 'sw' ? 'Jinsi Inavyofanya Kazi' : 'How It Works' ?></div>
      <h2><?= $lang === 'sw' ? 'Hatua Rahisi Tatu' : 'Three Simple Steps' ?></h2>
    </div>
    <div class="steps-grid">
      <?php
      $steps = $lang === 'sw' ? [
        ['01','Jiandikishe','Fungua akaunti yako bure na uthibitishe utambulisho wako.','M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'],
        ['02','Tafuta & Hifadhi','Angalia huduma na rasilimali zilizopo, kisha weka ombi lako.','M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z'],
        ['03','Malipo & Furahia','Lipia na ufurahie huduma au rasilimali uliyohifadhi.','M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z'],
      ] : [
        ['01','Register','Create your free account and verify your identity in minutes.','M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'],
        ['02','Browse & Book','Explore available services and resources, then submit your request.','M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z'],
        ['03','Pay & Enjoy','Complete payment and enjoy the service or resource you booked.','M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z'],
      ];
      foreach ($steps as [$num, $title, $desc, $icon]):
      ?>
      <div class="step-card">
        <div class="step-number"><?= $num ?></div>
        <div class="step-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="32" height="32"><path d="<?= $icon ?>"/></svg>
        </div>
        <h3><?= $title ?></h3>
        <p><?= $desc ?></p>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="steps-cta">
      <?php if (!isLoggedIn()): ?>
      <a href="<?= BASE_URL ?>register.php" class="btn btn-primary btn-lg"><?= t('register_btn') ?></a>
      <?php else: ?>
      <a href="<?= BASE_URL ?>services.php" class="btn btn-primary btn-lg"><?= t('browse_services') ?></a>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- FEATURED RESOURCES -->
<section class="section section-light">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-badge"><?= $lang === 'sw' ? 'Rasilimali Zetu' : 'Our Resources' ?></div>
        <h2><?= t('browse_resources') ?></h2>
        <p><?= $lang === 'sw' ? 'Kodi rasilimali kwa bei ya ushirika' : 'Rent community resources at affordable rates' ?></p>
      </div>
      <a href="<?= BASE_URL ?>resources.php" class="btn btn-outline"><?= $lang === 'sw' ? 'Ona Zote' : 'View All' ?></a>
    </div>
    <div class="cards-grid">
      <?php foreach ($featuredResources as $res): ?>
      <div class="card resource-card">
        <div class="card-icon-wrap resource-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
        </div>
        <div class="card-body">
          <div class="card-category"><?= htmlspecialchars($res['category'] ?? '') ?></div>
          <h3 class="card-title"><?= htmlspecialchars($res[$nameCol] ?? $res['name_en']) ?></h3>
          <p class="card-desc"><?= htmlspecialchars(mb_substr($res[$descCol] ?? $res['description_en'] ?? '', 0, 90)) ?>...</p>
          <div class="card-meta">
            <span class="availability <?= $res['available_quantity'] > 0 ? 'avail-yes' : 'avail-no' ?>">
              <?= (int)$res['available_quantity'] ?> <?= t('units_available') ?>
            </span>
            <span class="card-cost"><?= formatMoney((float)$res['cost_per_day']) ?>/<?= t('per_day') ?></span>
          </div>
        </div>
        <div class="card-footer">
          <span class="provider-tag"><?= htmlspecialchars($res['provider_name']) ?></span>
          <a href="<?= BASE_URL ?>resources.php?id=<?= $res['id'] ?>" class="btn btn-sm btn-secondary"><?= t('book_now') ?></a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA BANNER -->
<?php if (!isLoggedIn()): ?>
<section class="cta-section">
  <div class="container cta-inner">
    <div class="cta-text">
      <h2><?= $lang === 'sw' ? 'Uko Tayari Kuanza?' : 'Ready to Get Started?' ?></h2>
      <p><?= $lang === 'sw' ? 'Jiandikishe leo na upate rasilimali na huduma za jamii yako.' : 'Register today and unlock access to your community\'s resources and services.' ?></p>
    </div>
    <div class="cta-actions">
      <a href="<?= BASE_URL ?>register.php" class="btn btn-white btn-lg"><?= t('register_btn') ?></a>
      <a href="<?= BASE_URL ?>login.php" class="btn btn-outline-white btn-lg"><?= t('login') ?></a>
    </div>
  </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
