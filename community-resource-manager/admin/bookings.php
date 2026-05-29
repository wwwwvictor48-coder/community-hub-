<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
define('PAGE_TITLE', 'Manage Bookings');

$pdo    = getDB();
$lang   = $_SESSION['lang'] ?? 'en';
$adminId = (int)$_SESSION['user_id'];

// Approve / Reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $bid     = (int)($_POST['booking_id'] ?? 0);
    $action  = $_POST['action'] ?? '';
    $reason  = clean($_POST['admin_notes'] ?? '');

    if ($bid && in_array($action, ['approve','reject'])) {
        $b = $pdo->prepare("SELECT b.*, u.id AS uid, u.email, u.full_name,
                              COALESCE(s.name_en,'') AS svc_en, COALESCE(s.name_sw,'') AS svc_sw,
                              COALESCE(r.name_en,'') AS res_en, COALESCE(r.name_sw,'') AS res_sw
                            FROM bookings b JOIN users u ON u.id=b.client_id
                            LEFT JOIN services s ON s.id=b.service_id
                            LEFT JOIN resources r ON r.id=b.resource_id
                            WHERE b.id=?");
        $b->execute([$bid]);
        $booking = $b->fetch();

        if ($booking) {
            $newStatus = $action === 'approve' ? 'approved' : 'rejected';
            $pdo->prepare("UPDATE bookings SET status=?, admin_notes=?, updated_at=NOW() WHERE id=?")
                ->execute([$newStatus, $reason, $bid]);

            // Update resource availability on approve
            if ($action === 'approve' && $booking['booking_type'] === 'resource' && $booking['resource_id']) {
                $pdo->prepare("UPDATE resources SET available_quantity = GREATEST(0, available_quantity - ?) WHERE id=?")
                    ->execute([$booking['quantity'], $booking['resource_id']]);
            }
            // Restore on reject
            if ($action === 'reject' && $booking['booking_type'] === 'resource' && $booking['resource_id']) {
                // Availability only decrements on approval; rejected = no change needed if not yet decremented
            }

            // Update payment status
            if ($action === 'reject') {
                $pdo->prepare("UPDATE payments SET status='waived' WHERE booking_id=?")->execute([$bid]);
            }

            $itemEn = $booking['svc_en'] ?: $booking['res_en'];
            $itemSw = $booking['svc_sw'] ?: $booking['res_sw'];
            $reasonText = $reason ? " Reason: $reason" : '';

            // Notify client
            if ($action === 'approve') {
                createNotification($booking['uid'], 'booking_approved',
                    "Your booking #{$bid} for \"{$itemEn}\" has been approved! Please proceed with payment.",
                    "Uhifadhi wako #{$bid} wa \"{$itemSw}\" umeidhinishwa! Tafadhali endelea na malipo.",
                    $bid);
                setFlash('success', t('booking_approved_msg'));
            } else {
                createNotification($booking['uid'], 'booking_rejected',
                    "Your booking #{$bid} for \"{$itemEn}\" has been rejected.{$reasonText}",
                    "Uhifadhi wako #{$bid} wa \"{$itemSw}\" umekataliwa.".($reason ? " Sababu: $reason" : ''),
                    $bid);
                setFlash('warning', t('booking_rejected_msg'));
            }
            logActivity($adminId, "booking_{$action}d", "Booking #{$bid} {$action}d by admin");
        }
    }
    header('Location: bookings.php'); exit;
}

// Filter
$statusFilter = clean($_GET['status'] ?? '');
$typeFilter   = clean($_GET['type'] ?? '');
$search       = clean($_GET['search'] ?? '');

$where  = ['1=1'];
$params = [];
if ($statusFilter && in_array($statusFilter, ['pending','approved','rejected','completed','cancelled'])) {
    $where[] = 'b.status=?'; $params[] = $statusFilter;
}
if ($typeFilter && in_array($typeFilter, ['service','resource'])) {
    $where[] = 'b.booking_type=?'; $params[] = $typeFilter;
}
if ($search) {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%";
}
$whereStr = implode(' AND ', $where);

$bookings = $pdo->prepare(
    "SELECT b.*, u.full_name AS client_name, u.email AS client_email, u.phone AS client_phone,
       COALESCE(s.name_en,'') AS svc_name, COALESCE(r.name_en,'') AS res_name,
       sp1.name AS svc_provider, sp2.name AS res_provider
     FROM bookings b
     JOIN users u ON u.id=b.client_id
     LEFT JOIN services s ON s.id=b.service_id
     LEFT JOIN resources r ON r.id=b.resource_id
     LEFT JOIN service_providers sp1 ON sp1.id=s.provider_id
     LEFT JOIN service_providers sp2 ON sp2.id=r.provider_id
     WHERE $whereStr ORDER BY b.status='pending' DESC, b.created_at DESC"
);
$bookings->execute($params);
$bookings = $bookings->fetchAll();

$selectedBooking = null;
if (isset($_GET['id'])) {
    $sb = $pdo->prepare("SELECT b.*, u.full_name, u.email, u.phone,
        COALESCE(s.name_en,'') AS svc_name, COALESCE(r.name_en,'') AS res_name,
        sp1.name AS svc_provider, sp1.location AS svc_location,
        sp2.name AS res_provider, sp2.location AS res_location
      FROM bookings b JOIN users u ON u.id=b.client_id
      LEFT JOIN services s ON s.id=b.service_id
      LEFT JOIN resources r ON r.id=b.resource_id
      LEFT JOIN service_providers sp1 ON sp1.id=s.provider_id
      LEFT JOIN service_providers sp2 ON sp2.id=r.provider_id
      WHERE b.id=?");
    $sb->execute([(int)$_GET['id']]);
    $selectedBooking = $sb->fetch();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header admin-header">
  <div class="container">
    <h1><?= t('manage_bookings') ?></h1>
    <p class="page-subtitle"><?= $lang === 'sw' ? 'Idhinisha au kataa maombi ya miadi' : 'Approve or reject booking requests' ?></p>
  </div>
</div>

<div class="admin-nav">
  <div class="container">
    <div class="admin-nav-tabs">
      <a href="index.php"     class="atab"><?= $lang === 'sw' ? 'Dashibodi' : 'Dashboard' ?></a>
      <a href="bookings.php"  class="atab active"><?= t('manage_bookings') ?></a>
      <a href="services.php"  class="atab"><?= t('manage_services') ?></a>
      <a href="resources.php" class="atab"><?= t('manage_resources') ?></a>
      <a href="users.php"     class="atab"><?= t('manage_users') ?></a>
      <a href="providers.php" class="atab"><?= t('manage_providers') ?></a>
      <a href="reports.php"   class="atab"><?= t('manage_reports') ?></a>
      <a href="feedback.php"  class="atab"><?= t('send_feedback') ?></a>
    </div>
  </div>
</div>

<div class="container">
  <?php showFlash(); ?>

  <!-- Filters -->
  <form method="get" class="filter-bar mb-4">
    <div class="filter-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="<?= $lang === 'sw' ? 'Tafuta kwa jina la mteja...' : 'Search by client name...' ?>">
    </div>
    <select name="status" class="filter-select">
      <option value=""><?= t('all') ?> <?= $lang === 'sw' ? 'Hali' : 'Status' ?></option>
      <?php foreach (['pending','approved','rejected','completed','cancelled'] as $s): ?>
        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= t($s) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="type" class="filter-select">
      <option value=""><?= t('all') ?> <?= $lang === 'sw' ? 'Aina' : 'Types' ?></option>
      <option value="service" <?= $typeFilter === 'service' ? 'selected' : '' ?>><?= $lang === 'sw' ? 'Huduma' : 'Service' ?></option>
      <option value="resource" <?= $typeFilter === 'resource' ? 'selected' : '' ?>><?= $lang === 'sw' ? 'Rasilimali' : 'Resource' ?></option>
    </select>
    <button type="submit" class="btn btn-primary"><?= t('filter') ?></button>
    <a href="bookings.php" class="btn btn-outline"><?= $lang === 'sw' ? 'Futa' : 'Clear' ?></a>
  </form>

  <div class="card">
    <div class="card-head">
      <h3><?= $lang === 'sw' ? 'Miadi Yote' : 'All Bookings' ?> (<?= count($bookings) ?>)</h3>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table">
          <thead><tr>
            <th>#</th>
            <th><?= $lang === 'sw' ? 'Mteja' : 'Client' ?></th>
            <th><?= $lang === 'sw' ? 'Aina' : 'Type' ?></th>
            <th><?= $lang === 'sw' ? 'Kipengele' : 'Item' ?></th>
            <th><?= t('booking_period') ?></th>
            <th><?= t('total_cost') ?></th>
            <th><?= t('status') ?></th>
            <th><?= t('actions') ?></th>
          </tr></thead>
          <tbody>
          <?php foreach ($bookings as $b): ?>
          <tr class="<?= $b['status'] === 'pending' ? 'row-highlight' : '' ?>">
            <td><?= $b['id'] ?></td>
            <td>
              <strong><?= htmlspecialchars($b['client_name']) ?></strong>
              <div class="text-muted text-sm"><?= htmlspecialchars($b['client_email']) ?></div>
            </td>
            <td><?= $b['booking_type'] === 'service' ? ($lang==='sw'?'Huduma':'Service') : ($lang==='sw'?'Rasilimali':'Resource') ?></td>
            <td><?= htmlspecialchars($b['svc_name'] ?: $b['res_name'] ?: '—') ?></td>
            <td><?= formatDate($b['start_date']) ?><br><small>→ <?= formatDate($b['end_date']) ?></small></td>
            <td><?= formatMoney((float)$b['total_cost']) ?></td>
            <td><?= statusBadge($b['status']) ?></td>
            <td class="actions-cell">
              <a href="?id=<?= $b['id'] ?>" class="btn btn-xs btn-outline"><?= t('view') ?></a>
              <?php if ($b['status'] === 'pending'): ?>
                <button onclick="openApprovalModal(<?= $b['id'] ?>,'approve')" class="btn btn-xs btn-success"><?= t('approve') ?></button>
                <button onclick="openApprovalModal(<?= $b['id'] ?>,'reject')" class="btn btn-xs btn-danger"><?= t('reject') ?></button>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- View Booking Detail Modal -->
<?php if ($selectedBooking): ?>
<div class="modal-overlay open" onclick="if(event.target===this)window.history.back()">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h2><?= $lang === 'sw' ? 'Maelezo ya Uhifadhi' : 'Booking Details' ?> #<?= $selectedBooking['id'] ?></h2>
      <button class="modal-close" onclick="window.history.back()">×</button>
    </div>
    <div class="modal-body">
      <div class="detail-grid">
        <div class="detail-item"><strong><?= $lang === 'sw' ? 'Mteja' : 'Client' ?></strong><span><?= htmlspecialchars($selectedBooking['full_name']) ?></span></div>
        <div class="detail-item"><strong><?= t('email') ?></strong><span><?= htmlspecialchars($selectedBooking['email']) ?></span></div>
        <div class="detail-item"><strong><?= t('phone') ?></strong><span><?= htmlspecialchars($selectedBooking['phone']) ?></span></div>
        <div class="detail-item"><strong><?= t('booking_type') ?></strong><span><?= $selectedBooking['booking_type'] ?></span></div>
        <div class="detail-item"><strong><?= $lang === 'sw' ? 'Kipengele' : 'Item' ?></strong><span><?= htmlspecialchars($selectedBooking['svc_name']?:$selectedBooking['res_name']?:'—') ?></span></div>
        <div class="detail-item"><strong><?= t('start_date') ?></strong><span><?= formatDate($selectedBooking['start_date']) ?></span></div>
        <div class="detail-item"><strong><?= t('end_date') ?></strong><span><?= formatDate($selectedBooking['end_date']) ?></span></div>
        <div class="detail-item"><strong><?= t('quantity') ?></strong><span><?= $selectedBooking['quantity'] ?></span></div>
        <div class="detail-item"><strong><?= t('total_cost') ?></strong><span class="text-primary"><?= formatMoney((float)$selectedBooking['total_cost']) ?></span></div>
        <div class="detail-item"><strong><?= t('status') ?></strong><span><?= statusBadge($selectedBooking['status']) ?></span></div>
      </div>
      <?php if ($selectedBooking['notes']): ?>
      <div class="mt-3"><strong><?= t('booking_notes') ?>:</strong><p><?= nl2br(htmlspecialchars($selectedBooking['notes'])) ?></p></div>
      <?php endif; ?>
      <?php if ($selectedBooking['admin_notes']): ?>
      <div class="admin-notes-show mt-3"><strong><?= t('admin_notes') ?>:</strong><p><?= nl2br(htmlspecialchars($selectedBooking['admin_notes'])) ?></p></div>
      <?php endif; ?>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="window.history.back()"><?= t('close') ?></button>
      <?php if ($selectedBooking['status'] === 'pending'): ?>
        <button onclick="openApprovalModal(<?= $selectedBooking['id'] ?>,'approve')" class="btn btn-success"><?= t('approve') ?></button>
        <button onclick="openApprovalModal(<?= $selectedBooking['id'] ?>,'reject')" class="btn btn-danger"><?= t('reject') ?></button>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Approve / Reject Modal -->
<div class="modal-overlay" id="approvalModal">
  <div class="modal">
    <div class="modal-header">
      <h2 id="approvalTitle"><?= t('confirm') ?></h2>
      <button class="modal-close" onclick="closeApprovalModal()">×</button>
    </div>
    <form method="post">
      <?= csrfField() ?>
      <input type="hidden" name="booking_id" id="approvalBid">
      <input type="hidden" name="action" id="approvalAction">
      <div class="modal-body">
        <div class="form-group">
          <label><?= t('admin_notes') ?> (<?= $lang === 'sw' ? 'Maelezo kwa mteja' : 'Message to client' ?>)</label>
          <textarea name="admin_notes" rows="3" placeholder="<?= $lang === 'sw' ? 'Maelezo ya hiari...' : 'Optional notes...' ?>"></textarea>
        </div>
        <p class="text-muted" id="approvalHint"></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeApprovalModal()"><?= t('cancel') ?></button>
        <button type="submit" class="btn btn-primary" id="approvalSubmit"><?= t('confirm') ?></button>
      </div>
    </form>
  </div>
</div>

<script>
function openApprovalModal(bid, action) {
    document.getElementById('approvalBid').value = bid;
    document.getElementById('approvalAction').value = action;
    var isApprove = action === 'approve';
    document.getElementById('approvalTitle').textContent = isApprove ? '<?= $lang === 'sw' ? 'Idhinisha Uhifadhi' : 'Approve Booking' ?>' : '<?= $lang === 'sw' ? 'Kataa Uhifadhi' : 'Reject Booking' ?>';
    document.getElementById('approvalSubmit').textContent = isApprove ? '<?= t('approve') ?>' : '<?= t('reject') ?>';
    document.getElementById('approvalSubmit').className = 'btn ' + (isApprove ? 'btn-success' : 'btn-danger');
    document.getElementById('approvalHint').textContent = isApprove ?
        '<?= $lang === 'sw' ? 'Mteja ataarifiwa kuhusu idhini hii.' : 'The client will be notified of this approval.' ?>' :
        '<?= $lang === 'sw' ? 'Mteja ataarifiwa kuhusu ukataji huu.' : 'The client will be notified of this rejection.' ?>';
    document.getElementById('approvalModal').classList.add('open');
}
function closeApprovalModal() {
    document.getElementById('approvalModal').classList.remove('open');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
