<?php
require_once __DIR__ . '/includes/functions.php';
define('PAGE_TITLE', 'Resources');

$pdo  = getDB();
$lang = $_SESSION['lang'] ?? 'en';
$nameCol = "name_{$lang}";
$descCol = "description_{$lang}";

// Handle booking submission
$bookingMsg = '';
$bookingErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_resource'])) {
    requireLogin();
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $bookingErr = 'Invalid request.'; }
    else {
        $resId  = (int)($_POST['resource_id'] ?? 0);
        $start  = clean($_POST['start_date'] ?? '');
        $end    = clean($_POST['end_date'] ?? '');
        $qty    = max(1, (int)($_POST['quantity'] ?? 1));
        $notes  = clean($_POST['notes'] ?? '');
        $userId = (int)$_SESSION['user_id'];

        if (!$resId || !$start || !$end) { $bookingErr = $lang === 'sw' ? 'Tafadhali jaza sehemu zote.' : 'Please fill all fields.'; }
        elseif ($start < date('Y-m-d')) { $bookingErr = t('err_past_date'); }
        elseif ($end < $start) { $bookingErr = t('err_dates'); }
        else {
            $res = $pdo->prepare('SELECT * FROM resources WHERE id=? AND status="available"');
            $res->execute([$resId]);
            $res = $res->fetch();
            if (!$res) { $bookingErr = $lang === 'sw' ? 'Rasilimali haipatikani.' : 'Resource not available.'; }
            elseif ($qty > $res['available_quantity']) { $bookingErr = t('err_no_stock'); }
            else {
                $cost = calcBookingCost((float)$res['cost_per_day'], $start, $end, $qty);
                // Check conflicts
                $conflicts = checkResourceConflict($resId, $start, $end);
                $ins = $pdo->prepare('INSERT INTO bookings (client_id,booking_type,resource_id,start_date,end_date,quantity,status,total_cost,notes) VALUES (?,?,?,?,?,?,?,?,?)');
                $ins->execute([$userId,'resource',$resId,$start,$end,$qty,'pending',$cost,$notes]);
                $bid = (int)$pdo->lastInsertId();

                $pdo->prepare('INSERT INTO payments (booking_id,client_id,amount,payment_type,status,due_date) VALUES (?,?,?,?,?,?)')
                    ->execute([$bid,$userId,$cost,'booking','pending',$start]);

                $resNameEn = $res['name_en'];
                $resNameSw = $res['name_sw'];

                // If conflict, notify all pending/approved requesters
                if ($conflicts > 0) {
                    $conflicting = $pdo->prepare(
                        "SELECT DISTINCT client_id FROM bookings
                         WHERE resource_id=? AND status IN ('pending','approved')
                         AND start_date <= ? AND end_date >= ? AND id != ?"
                    );
                    $conflicting->execute([$resId, $end, $start, $bid]);
                    foreach ($conflicting->fetchAll() as $cr) {
                        createNotification($cr['client_id'], 'resource_conflict',
                            "Note: Another request has been made for \"{$resNameEn}\" during your requested period. The admin will determine allocation.",
                            "Kumbuka: Ombi jingine limewasilishwa kwa \"{$resNameSw}\" wakati wa kipindi chako. Msimamizi ataamua mgawanyo.",
                            null);
                    }
                }

                createNotification($userId, 'booking_submitted',
                    "Your booking request for \"{$resNameEn}\" has been submitted." . ($conflicts > 0 ? ' Note: multiple requests exist for this resource.' : ''),
                    "Ombi lako la kuhifadhi \"{$resNameSw}\" limewasilishwa." . ($conflicts > 0 ? ' Kumbuka: kuna maombi mengi kwa rasilimali hii.' : ''),
                    $bid);

                $admins = $pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll();
                foreach ($admins as $adm) {
                    createNotification($adm['id'], 'new_booking',
                        "New resource booking #{$bid} for \"{$resNameEn}\" from ".htmlspecialchars($_SESSION['full_name']).".".($conflicts > 0 ? " [{$conflicts} conflict(s) detected]" : ''),
                        "Ombi jipya la rasilimali #{$bid} la \"{$resNameSw}\" kutoka ".htmlspecialchars($_SESSION['full_name']).".".($conflicts > 0 ? " [{$conflicts} mgongano ziligunduliwa]" : ''),
                        $bid);
                }
                logActivity($userId, 'resource_booking_created', "Resource booking #{$bid}");
                $bookingMsg = t('booking_success') . ($conflicts > 0 ? ' ' . t('conflict_warning') : '');
            }
        }
    }
}

$search   = clean($_GET['search'] ?? '');
$category = clean($_GET['category'] ?? '');
$selectedId = (int)($_GET['id'] ?? 0);

$where = ['r.status="available"'];
$params = [];
if ($search) { $where[] = "(r.{$nameCol} LIKE ? OR sp.name LIKE ? OR r.location LIKE ?)"; $params = array_merge($params,["%$search%","%$search%","%$search%"]); }
if ($category) { $where[] = 'r.category=?'; $params[] = $category; }
$whereStr = implode(' AND ', $where);

$resources = $pdo->prepare(
    "SELECT r.*, sp.name AS provider_name, sp.location AS provider_location, sp.phone AS provider_phone
     FROM resources r JOIN service_providers sp ON r.provider_id=sp.id
     WHERE $whereStr ORDER BY r.created_at DESC"
);
$resources->execute($params);
$resources = $resources->fetchAll();

$categories = $pdo->query('SELECT DISTINCT category FROM resources WHERE status="available" AND category IS NOT NULL ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$selectedRes = null;
if ($selectedId) {
    $sr = $pdo->prepare("SELECT r.*, sp.name AS provider_name, sp.location AS provider_location, sp.phone AS provider_phone FROM resources r JOIN service_providers sp ON r.provider_id=sp.id WHERE r.id=?");
    $sr->execute([$selectedId]);
    $selectedRes = $sr->fetch();
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><?= t('browse_resources') ?></h1>
    <p class="page-subtitle"><?= $lang === 'sw' ? 'Kodi rasilimali za jumuiya kwa bei ya ushirika' : 'Rent community resources at affordable rates' ?></p>
  </div>
</div>

<div class="container browse-layout">
  <?php if ($bookingMsg): ?><div class="alert alert-success mb-4"><?= htmlspecialchars($bookingMsg) ?></div><?php endif; ?>
  <?php if ($bookingErr): ?><div class="alert alert-danger mb-4"><?= htmlspecialchars($bookingErr) ?></div><?php endif; ?>
  <?php showFlash(); ?>

  <form method="get" class="filter-bar">
    <div class="filter-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="<?= $lang === 'sw' ? 'Tafuta rasilimali...' : 'Search resources...' ?>">
    </div>
    <select name="category" class="filter-select">
      <option value=""><?= t('all') ?> <?= $lang === 'sw' ? 'Jamii' : 'Categories' ?></option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><?= t('filter') ?></button>
    <?php if ($search || $category): ?><a href="resources.php" class="btn btn-outline"><?= $lang === 'sw' ? 'Futa' : 'Clear' ?></a><?php endif; ?>
  </form>

  <?php if (empty($resources)): ?>
    <div class="empty-state center mt-8">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="60"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
      <p><?= t('no_resources') ?></p>
    </div>
  <?php else: ?>
  <div class="cards-grid-3">
    <?php foreach ($resources as $res): ?>
    <div class="card resource-card">
      <div class="card-body">
        <div class="card-top-row">
          <span class="card-category"><?= htmlspecialchars($res['category'] ?? '') ?></span>
          <span class="availability <?= $res['available_quantity'] > 0 ? 'avail-yes' : 'avail-no' ?>">
            <?= (int)$res['available_quantity'] ?>/<?= (int)$res['total_quantity'] ?> <?= t('units_available') ?>
          </span>
        </div>
        <h3 class="card-title"><?= htmlspecialchars($res[$nameCol] ?? $res['name_en']) ?></h3>
        <p class="card-desc"><?= htmlspecialchars(mb_substr($res[$descCol] ?? $res['description_en'] ?? '', 0, 110)) ?>...</p>
        <div class="card-details">
          <div class="detail-row">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span><?= htmlspecialchars($res['provider_name']) ?></span>
          </div>
          <div class="detail-row">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <span><?= htmlspecialchars($res['location']) ?></span>
          </div>
          <div class="detail-row text-primary">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            <span><?= formatMoney((float)$res['cost_per_day']) ?>/<?= t('per_day') ?></span>
          </div>
          <div class="detail-row text-danger">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><?= $lang === 'sw' ? 'Faini: ' : 'Overdue: ' ?><?= formatMoney((float)$res['overdue_cost_per_day']) ?>/<?= t('per_day') ?></span>
          </div>
        </div>
      </div>
      <div class="card-footer">
        <a href="?id=<?= $res['id'] ?>" class="btn btn-sm btn-outline"><?= $lang === 'sw' ? 'Maelezo' : 'Details' ?></a>
        <?php if ($res['available_quantity'] > 0): ?>
          <?php if (isLoggedIn()): ?>
            <button onclick="openResModal(<?= $res['id'] ?>,'<?= addslashes(htmlspecialchars($res[$nameCol] ?? $res['name_en'])) ?>',<?= $res['cost_per_day'] ?>,<?= $res['available_quantity'] ?>)" class="btn btn-sm btn-secondary"><?= t('book_resource') ?></button>
          <?php else: ?>
            <a href="<?= BASE_URL ?>login.php" class="btn btn-sm btn-secondary"><?= $lang === 'sw' ? 'Ingia Kuhifadhi' : 'Login to Book' ?></a>
          <?php endif; ?>
        <?php else: ?>
          <span class="badge badge-danger"><?= $lang === 'sw' ? 'Haipatikani' : 'Unavailable' ?></span>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Resource detail modal -->
<?php if ($selectedRes): ?>
<div class="modal-overlay open" onclick="if(event.target===this)window.history.back()">
  <div class="modal">
    <div class="modal-header">
      <h2><?= htmlspecialchars($selectedRes[$nameCol] ?? $selectedRes['name_en']) ?></h2>
      <button class="modal-close" onclick="window.history.back()">×</button>
    </div>
    <div class="modal-body">
      <p><?= nl2br(htmlspecialchars($selectedRes[$descCol] ?? $selectedRes['description_en'] ?? '')) ?></p>
      <div class="detail-grid">
        <div class="detail-item"><strong><?= t('resource_provider') ?></strong><span><?= htmlspecialchars($selectedRes['provider_name']) ?></span></div>
        <div class="detail-item"><strong><?= t('resource_location') ?></strong><span><?= htmlspecialchars($selectedRes['location']) ?></span></div>
        <div class="detail-item"><strong><?= t('cost_per_day') ?></strong><span class="text-primary"><?= formatMoney((float)$selectedRes['cost_per_day']) ?></span></div>
        <div class="detail-item"><strong><?= t('overdue_cost_day') ?></strong><span class="text-danger"><?= formatMoney((float)$selectedRes['overdue_cost_per_day']) ?></span></div>
        <div class="detail-item"><strong><?= t('available_qty') ?></strong><span><?= $selectedRes['available_quantity'] ?>/<?= $selectedRes['total_quantity'] ?></span></div>
        <div class="detail-item"><strong><?= t('resource_category') ?></strong><span><?= htmlspecialchars($selectedRes['category'] ?? '') ?></span></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="window.history.back()"><?= t('close') ?></button>
      <?php if (isLoggedIn() && $selectedRes['available_quantity'] > 0): ?>
        <button onclick="openResModal(<?= $selectedRes['id'] ?>,'<?= addslashes(htmlspecialchars($selectedRes[$nameCol] ?? $selectedRes['name_en'])) ?>',<?= $selectedRes['cost_per_day'] ?>,<?= $selectedRes['available_quantity'] ?>)" class="btn btn-secondary"><?= t('book_resource') ?></button>
      <?php elseif (!isLoggedIn()): ?>
        <a href="<?= BASE_URL ?>login.php" class="btn btn-secondary"><?= $lang === 'sw' ? 'Ingia Kuhifadhi' : 'Login to Book' ?></a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- BOOKING MODAL -->
<?php if (isLoggedIn()): ?>
<div class="modal-overlay" id="resModal">
  <div class="modal">
    <div class="modal-header">
      <h2><?= t('book_resource') ?></h2>
      <button class="modal-close" onclick="closeResModal()">×</button>
    </div>
    <form method="post" action="resources.php">
      <?= csrfField() ?>
      <input type="hidden" name="book_resource" value="1">
      <input type="hidden" name="resource_id" id="modalResId">
      <div class="modal-body">
        <div class="booking-item-name" id="modalResName"></div>
        <div class="form-row">
          <div class="form-group">
            <label><?= t('start_date') ?></label>
            <input type="date" name="start_date" id="resStart" min="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="form-group">
            <label><?= t('end_date') ?></label>
            <input type="date" name="end_date" id="resEnd" min="<?= date('Y-m-d') ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label><?= t('quantity') ?> (<span id="maxQty"></span> max)</label>
          <input type="number" name="quantity" id="resQty" min="1" value="1" required>
        </div>
        <div class="form-group">
          <label><?= t('booking_notes') ?></label>
          <textarea name="notes" rows="2" placeholder="<?= $lang === 'sw' ? 'Maelezo...' : 'Notes...' ?>"></textarea>
        </div>
        <div class="cost-estimate" id="resCostEst" style="display:none">
          <strong><?= t('estimated_cost') ?>:</strong> <span id="resCostVal"></span>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeResModal()"><?= t('cancel') ?></button>
        <button type="submit" class="btn btn-secondary"><?= t('confirm_booking') ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
var resCostPerDay = 0;
function openResModal(id,name,cost,maxQty){
    document.getElementById('modalResId').value=id;
    document.getElementById('modalResName').textContent=name;
    document.getElementById('maxQty').textContent=maxQty;
    document.getElementById('resQty').max=maxQty;
    resCostPerDay=parseFloat(cost);
    document.getElementById('resModal').classList.add('open');
}
function closeResModal(){ document.getElementById('resModal').classList.remove('open'); }
['resStart','resEnd','resQty'].forEach(function(id){
    var el=document.getElementById(id);
    if(el) el.addEventListener('change',updateResCost);
});
function updateResCost(){
    var s=document.getElementById('resStart')?.value;
    var e=document.getElementById('resEnd')?.value;
    var q=parseInt(document.getElementById('resQty')?.value)||1;
    if(s&&e&&e>=s){
        var days=Math.max(1,(new Date(e)-new Date(s))/86400000);
        var total=(resCostPerDay*days*q).toFixed(2);
        document.getElementById('resCostEst').style.display='block';
        document.getElementById('resCostVal').textContent='KES '+parseFloat(total).toLocaleString();
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
