<?php
require_once __DIR__ . '/includes/functions.php';
define('PAGE_TITLE', 'Services');

$pdo  = getDB();
$lang = $_SESSION['lang'] ?? 'en';
$nameCol = "name_{$lang}";
$descCol = "description_{$lang}";

// Handle booking submission
$bookingMsg = '';
$bookingErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_service'])) {
    requireLogin();
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $bookingErr = 'Invalid request.'; }
    else {
        $svcId = (int)($_POST['service_id'] ?? 0);
        $start = clean($_POST['start_date'] ?? '');
        $end   = clean($_POST['end_date'] ?? '');
        $notes = clean($_POST['notes'] ?? '');
        $userId = (int)$_SESSION['user_id'];

        if (!$svcId || !$start || !$end) { $bookingErr = $lang === 'sw' ? 'Tafadhali jaza sehemu zote.' : 'Please fill all fields.'; }
        elseif ($start < date('Y-m-d')) { $bookingErr = t('err_past_date'); }
        elseif ($end < $start) { $bookingErr = t('err_dates'); }
        else {
            $svc = $pdo->prepare('SELECT * FROM services WHERE id=? AND status="active"');
            $svc->execute([$svcId]);
            $svc = $svc->fetch();
            if (!$svc) { $bookingErr = $lang === 'sw' ? 'Huduma haipatikani.' : 'Service not available.'; }
            else {
                $cost = calcBookingCost((float)$svc['cost'], $start, $end);
                $ins  = $pdo->prepare('INSERT INTO bookings (client_id,booking_type,service_id,start_date,end_date,quantity,status,total_cost,notes) VALUES (?,?,?,?,?,1,?,?,?)');
                $ins->execute([$userId,'service',$svcId,$start,$end,'pending',$cost,$notes]);
                $bid = (int)$pdo->lastInsertId();
                // Create payment record
                $pdo->prepare('INSERT INTO payments (booking_id,client_id,amount,payment_type,status,due_date) VALUES (?,?,?,?,?,?)')
                    ->execute([$bid,$userId,$cost,'booking','pending',$start]);
                // Notify client
                createNotification($userId,'booking_submitted',
                    "Your booking for \"{$svc['name_en']}\" has been submitted and awaits admin approval.",
                    "Ombi lako la kuhifadhi \"{$svc['name_sw']}\" limewasilishwa na linasubiri idhini ya msimamizi.",
                    $bid);
                // Notify admin(s)
                $admins = $pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll();
                foreach ($admins as $adm) {
                    createNotification($adm['id'],'new_booking',
                        "New booking request #{$bid} for service \"{$svc['name_en']}\" from ".htmlspecialchars($_SESSION['full_name']).".",
                        "Ombi jipya la uhifadhi #{$bid} la huduma \"{$svc['name_sw']}\" kutoka ".htmlspecialchars($_SESSION['full_name']).".",
                        $bid);
                }
                logActivity($userId, 'booking_created', "Service booking #{$bid} for service ID {$svcId}");
                $bookingMsg = t('booking_success');
            }
        }
    }
}

// Filter & search
$search    = clean($_GET['search'] ?? '');
$category  = clean($_GET['category'] ?? '');
$selectedId = (int)($_GET['id'] ?? 0);

$where = ['s.status="active"'];
$params = [];
if ($search) { $where[] = "(s.{$nameCol} LIKE ? OR sp.name LIKE ? OR s.location LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if ($category) { $where[] = 's.category=?'; $params[] = $category; }
$whereStr = implode(' AND ', $where);

$services = $pdo->prepare(
    "SELECT s.*, sp.name AS provider_name, sp.location AS provider_location, sp.phone AS provider_phone, sp.email AS provider_email
     FROM services s JOIN service_providers sp ON s.provider_id=sp.id
     WHERE $whereStr ORDER BY s.created_at DESC"
);
$services->execute($params);
$services = $services->fetchAll();

$categories = $pdo->query('SELECT DISTINCT category FROM services WHERE status="active" AND category IS NOT NULL ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$selectedSvc = null;
if ($selectedId) {
    $ss = $pdo->prepare("SELECT s.*, sp.name AS provider_name, sp.location AS provider_location, sp.phone AS provider_phone, sp.email AS provider_email FROM services s JOIN service_providers sp ON s.provider_id=sp.id WHERE s.id=? AND s.status='active'");
    $ss->execute([$selectedId]);
    $selectedSvc = $ss->fetch();
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><?= t('browse_services') ?></h1>
    <p class="page-subtitle"><?= $lang === 'sw' ? 'Pata huduma sahihi kwa ajili yako' : 'Find the right service for you' ?></p>
  </div>
</div>

<div class="container browse-layout">
  <?php if ($bookingMsg): ?><div class="alert alert-success mb-4"><?= htmlspecialchars($bookingMsg) ?></div><?php endif; ?>
  <?php if ($bookingErr): ?><div class="alert alert-danger mb-4"><?= htmlspecialchars($bookingErr) ?></div><?php endif; ?>
  <?php showFlash(); ?>

  <!-- Filters -->
  <form method="get" class="filter-bar">
    <div class="filter-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="<?= $lang === 'sw' ? 'Tafuta huduma...' : 'Search services...' ?>">
    </div>
    <select name="category" class="filter-select">
      <option value=""><?= t('all') ?> <?= $lang === 'sw' ? 'Jamii' : 'Categories' ?></option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><?= t('filter') ?></button>
    <?php if ($search || $category): ?>
      <a href="services.php" class="btn btn-outline"><?= $lang === 'sw' ? 'Futa' : 'Clear' ?></a>
    <?php endif; ?>
  </form>

  <!-- Services Grid -->
  <?php if (empty($services)): ?>
    <div class="empty-state center mt-8">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="60"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <p><?= t('no_services') ?></p>
    </div>
  <?php else: ?>
  <div class="cards-grid-3">
    <?php foreach ($services as $svc): ?>
    <div class="card service-card <?= $selectedId == $svc['id'] ? 'card-active' : '' ?>">
      <div class="card-body">
        <div class="card-top-row">
          <span class="card-category"><?= htmlspecialchars($svc['category'] ?? '') ?></span>
          <span class="card-cost"><?= formatMoney((float)$svc['cost']) ?></span>
        </div>
        <h3 class="card-title"><?= htmlspecialchars($svc[$nameCol] ?? $svc['name_en']) ?></h3>
        <p class="card-desc"><?= htmlspecialchars(mb_substr($svc[$descCol] ?? $svc['description_en'] ?? '', 0, 110)) ?>...</p>
        <div class="card-details">
          <div class="detail-row">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span><?= htmlspecialchars($svc['provider_name']) ?></span>
          </div>
          <div class="detail-row">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <span><?= htmlspecialchars($svc['location']) ?></span>
          </div>
          <div class="detail-row">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 8 12 12 14 14"/></svg>
            <span><?= $lang === 'sw' ? 'Muda: ' : 'Duration: ' ?><?= $svc['duration_days'] ?> <?= t('days') ?></span>
          </div>
          <div class="detail-row text-danger">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><?= $lang === 'sw' ? 'Faini ya Kuchelewa: ' : 'Overdue Fee: ' ?><?= formatMoney((float)$svc['overdue_cost']) ?></span>
          </div>
        </div>
      </div>
      <div class="card-footer">
        <a href="?id=<?= $svc['id'] ?>" class="btn btn-sm btn-outline"><?= $lang === 'sw' ? 'Maelezo' : 'Details' ?></a>
        <?php if (isLoggedIn()): ?>
          <button onclick="openBookModal(<?= $svc['id'] ?>,'<?= addslashes(htmlspecialchars($svc[$nameCol] ?? $svc['name_en'])) ?>',<?= $svc['cost'] ?>)" class="btn btn-sm btn-primary"><?= t('book_service') ?></button>
        <?php else: ?>
          <a href="<?= BASE_URL ?>login.php" class="btn btn-sm btn-primary"><?= $lang === 'sw' ? 'Ingia Kuhifadhi' : 'Login to Book' ?></a>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Service Detail Modal (if ?id= is set) -->
<?php if ($selectedSvc): ?>
<div class="modal-overlay open" onclick="if(event.target===this)window.history.back()">
  <div class="modal" role="dialog">
    <div class="modal-header">
      <h2><?= htmlspecialchars($selectedSvc[$nameCol] ?? $selectedSvc['name_en']) ?></h2>
      <button class="modal-close" onclick="window.history.back()">×</button>
    </div>
    <div class="modal-body">
      <p><?= nl2br(htmlspecialchars($selectedSvc[$descCol] ?? $selectedSvc['description_en'] ?? '')) ?></p>
      <div class="detail-grid">
        <div class="detail-item"><strong><?= t('service_provider') ?></strong><span><?= htmlspecialchars($selectedSvc['provider_name']) ?></span></div>
        <div class="detail-item"><strong><?= t('service_location') ?></strong><span><?= htmlspecialchars($selectedSvc['location']) ?></span></div>
        <div class="detail-item"><strong><?= t('service_cost') ?></strong><span class="text-primary"><?= formatMoney((float)$selectedSvc['cost']) ?></span></div>
        <div class="detail-item"><strong><?= t('overdue_cost') ?></strong><span class="text-danger"><?= formatMoney((float)$selectedSvc['overdue_cost']) ?>/<?= t('per_day') ?></span></div>
        <div class="detail-item"><strong><?= t('service_duration') ?></strong><span><?= $selectedSvc['duration_days'] ?> <?= t('days') ?></span></div>
        <div class="detail-item"><strong><?= t('service_category') ?></strong><span><?= htmlspecialchars($selectedSvc['category'] ?? '') ?></span></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="window.history.back()"><?= t('close') ?></button>
      <?php if (isLoggedIn()): ?>
        <button onclick="openBookModal(<?= $selectedSvc['id'] ?>,'<?= addslashes(htmlspecialchars($selectedSvc[$nameCol] ?? $selectedSvc['name_en'])) ?>',<?= $selectedSvc['cost'] ?>)" class="btn btn-primary"><?= t('book_service') ?></button>
      <?php else: ?>
        <a href="<?= BASE_URL ?>login.php" class="btn btn-primary"><?= $lang === 'sw' ? 'Ingia Kuhifadhi' : 'Login to Book' ?></a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- BOOKING MODAL -->
<?php if (isLoggedIn()): ?>
<div class="modal-overlay" id="bookModal">
  <div class="modal" role="dialog">
    <div class="modal-header">
      <h2><?= t('book_service') ?></h2>
      <button class="modal-close" onclick="closeBookModal()">×</button>
    </div>
    <form method="post" action="services.php">
      <?= csrfField() ?>
      <input type="hidden" name="book_service" value="1">
      <input type="hidden" name="service_id" id="modalSvcId">
      <div class="modal-body">
        <div class="booking-item-name" id="modalSvcName"></div>
        <div class="form-row">
          <div class="form-group">
            <label><?= t('start_date') ?></label>
            <input type="date" name="start_date" id="bookStart" min="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="form-group">
            <label><?= t('end_date') ?></label>
            <input type="date" name="end_date" id="bookEnd" min="<?= date('Y-m-d') ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label><?= t('booking_notes') ?></label>
          <textarea name="notes" rows="3" placeholder="<?= $lang === 'sw' ? 'Maelezo ya ziada...' : 'Additional notes...' ?>"></textarea>
        </div>
        <div class="cost-estimate" id="costEstimate" style="display:none">
          <strong><?= t('estimated_cost') ?>:</strong> <span id="costVal"></span>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeBookModal()"><?= t('cancel') ?></button>
        <button type="submit" class="btn btn-primary"><?= t('confirm_booking') ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
var currentCost = 0;
function openBookModal(id, name, cost) {
    document.getElementById('modalSvcId').value = id;
    document.getElementById('modalSvcName').textContent = name;
    currentCost = parseFloat(cost);
    document.getElementById('bookModal').classList.add('open');
}
function closeBookModal() {
    document.getElementById('bookModal').classList.remove('open');
}
['bookStart','bookEnd'].forEach(function(id){
    var el = document.getElementById(id);
    if(el) el.addEventListener('change', updateCost);
});
function updateCost(){
    var s = document.getElementById('bookStart')?.value;
    var e = document.getElementById('bookEnd')?.value;
    if(s && e && e >= s){
        var days = Math.max(1,(new Date(e)-new Date(s))/86400000);
        var total = (currentCost * days).toFixed(2);
        document.getElementById('costEstimate').style.display='block';
        document.getElementById('costVal').textContent = 'KES ' + parseFloat(total).toLocaleString();
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
