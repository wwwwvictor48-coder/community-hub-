<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
define('PAGE_TITLE', 'My Bookings');

$pdo    = getDB();
$userId = (int)$_SESSION['user_id'];
$lang   = $_SESSION['lang'] ?? 'en';

// Cancel booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $bid = (int)($_POST['booking_id'] ?? 0);
        $b   = $pdo->prepare("SELECT * FROM bookings WHERE id=? AND client_id=? AND status='pending'");
        $b->execute([$bid, $userId]);
        $booking = $b->fetch();
        if ($booking) {
            $pdo->prepare("UPDATE bookings SET status='cancelled', updated_at=NOW() WHERE id=?")->execute([$bid]);
            $pdo->prepare("UPDATE payments SET status='waived' WHERE booking_id=?")->execute([$bid]);
            logActivity($userId, 'booking_cancelled', "Booking #{$bid} cancelled by client");
            setFlash('success', t('booking_cancelled'));
        }
    }
    header('Location: my-bookings.php'); exit;
}

$statusFilter = clean($_GET['status'] ?? '');
$where  = ['b.client_id = ?'];
$params = [$userId];
if ($statusFilter && in_array($statusFilter, ['pending','approved','rejected','completed','cancelled'])) {
    $where[] = 'b.status = ?';
    $params[] = $statusFilter;
}
$whereStr = implode(' AND ', $where);

$bookings = $pdo->prepare(
    "SELECT b.*,
       COALESCE(s.name_{$lang}, s.name_en) AS svc_name,
       COALESCE(r.name_{$lang}, r.name_en) AS res_name,
       sp1.name AS svc_provider, sp2.name AS res_provider,
       sp1.location AS svc_location, sp2.location AS res_location
     FROM bookings b
     LEFT JOIN services        s   ON s.id   = b.service_id
     LEFT JOIN resources       r   ON r.id   = b.resource_id
     LEFT JOIN service_providers sp1 ON sp1.id = s.provider_id
     LEFT JOIN service_providers sp2 ON sp2.id = r.provider_id
     WHERE $whereStr ORDER BY b.created_at DESC"
);
$bookings->execute($params);
$bookings = $bookings->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><?= t('my_bookings_title') ?></h1>
    <p class="page-subtitle"><?= $lang === 'sw' ? 'Miadi na maombi yako yote' : 'All your booking requests and their status' ?></p>
  </div>
</div>

<div class="container">
  <?php showFlash(); ?>

  <!-- Status filter tabs -->
  <div class="status-tabs">
    <a href="my-bookings.php" class="status-tab <?= !$statusFilter ? 'active' : '' ?>"><?= t('all') ?></a>
    <?php foreach (['pending','approved','rejected','completed','cancelled'] as $s): ?>
      <a href="?status=<?= $s ?>" class="status-tab <?= $statusFilter === $s ? 'active' : '' ?>"><?= t($s) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (empty($bookings)): ?>
    <div class="empty-state center mt-8">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="60"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      <p><?= t('no_bookings') ?></p>
      <a href="services.php" class="btn btn-primary"><?= t('browse_services') ?></a>
    </div>
  <?php else: ?>
  <div class="bookings-list">
    <?php foreach ($bookings as $b): ?>
    <?php
      $isService  = $b['booking_type'] === 'service';
      $itemName   = $isService ? $b['svc_name'] : $b['res_name'];
      $provider   = $isService ? $b['svc_provider'] : $b['res_provider'];
      $location   = $isService ? $b['svc_location'] : $b['res_location'];
    ?>
    <div class="booking-card status-<?= $b['status'] ?>">
      <div class="booking-card-header">
        <div class="booking-id">
          <span class="booking-num"><?= t('booking_id') ?><?= $b['id'] ?></span>
          <span class="booking-type-tag <?= $isService ? 'tag-service' : 'tag-resource' ?>">
            <?= $isService ? ($lang==='sw'?'Huduma':'Service') : ($lang==='sw'?'Rasilimali':'Resource') ?>
          </span>
        </div>
        <div><?= statusBadge($b['status']) ?></div>
      </div>

      <div class="booking-card-body">
        <div class="booking-main">
          <h3><?= htmlspecialchars($itemName ?? '—') ?></h3>
          <div class="booking-meta-row">
            <?php if ($provider): ?>
            <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><?= htmlspecialchars($provider) ?></span>
            <?php endif; ?>
            <?php if ($location): ?>
            <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg><?= htmlspecialchars($location) ?></span>
            <?php endif; ?>
          </div>
          <div class="booking-dates">
            <div class="date-range">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              <?= formatDate($b['start_date']) ?> — <?= formatDate($b['end_date']) ?>
            </div>
            <?php if ($b['quantity'] > 1): ?>
            <div><?= $lang === 'sw' ? 'Idadi: ' : 'Qty: ' ?><?= $b['quantity'] ?></div>
            <?php endif; ?>
          </div>
          <?php if ($b['notes']): ?>
          <div class="booking-notes-show">
            <strong><?= $lang === 'sw' ? 'Maelezo: ' : 'Notes: ' ?></strong><?= htmlspecialchars($b['notes']) ?>
          </div>
          <?php endif; ?>
          <?php if ($b['admin_notes']): ?>
          <div class="admin-notes-show">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <strong><?= t('admin_notes') ?>:</strong> <?= htmlspecialchars($b['admin_notes']) ?>
          </div>
          <?php endif; ?>
        </div>

        <div class="booking-side">
          <div class="booking-cost">
            <div class="cost-main"><?= formatMoney((float)$b['total_cost']) ?></div>
            <?php if ((float)$b['overdue_amount'] > 0): ?>
            <div class="cost-overdue"><?= $lang === 'sw' ? 'Faini: ' : 'Overdue: ' ?><?= formatMoney((float)$b['overdue_amount']) ?></div>
            <?php endif; ?>
          </div>
          <div class="booking-submitted"><?= $lang === 'sw' ? 'Iliwasilishwa' : 'Submitted' ?>: <?= formatDate($b['created_at']) ?></div>
          <?php if ($b['status'] === 'pending'): ?>
          <form method="post" class="cancel-form" onsubmit="return confirm('<?= $lang === 'sw' ? 'Una uhakika ungependa kughairi uhifadhi huu?' : 'Are you sure you want to cancel this booking?' ?>')">
            <?= csrfField() ?>
            <input type="hidden" name="cancel_booking" value="1">
            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger"><?= t('cancel_booking') ?></button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
