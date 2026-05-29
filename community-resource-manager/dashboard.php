<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
define('PAGE_TITLE', 'Dashboard');

$pdo    = getDB();
$userId = (int)$_SESSION['user_id'];
$lang   = $_SESSION['lang'] ?? 'en';

// Stats for this client
$totalBookings  = (int)$pdo->prepare('SELECT COUNT(*) FROM bookings WHERE client_id=?')->execute([$userId]) ? $pdo->query("SELECT COUNT(*) FROM bookings WHERE client_id=$userId")->fetchColumn() : 0;
$pendingCount   = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE client_id=$userId AND status='pending'")->fetchColumn();
$approvedCount  = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE client_id=$userId AND status='approved'")->fetchColumn();
$rejectedCount  = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE client_id=$userId AND status='rejected'")->fetchColumn();

// Outstanding payments
$outstanding = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE client_id=$userId AND status='pending'")->fetchColumn();

// Recent bookings (5)
$recentBookings = $pdo->prepare(
    "SELECT b.*, 
       COALESCE(s.name_{$lang}, s.name_en) AS svc_name,
       COALESCE(r.name_{$lang}, r.name_en) AS res_name
     FROM bookings b
     LEFT JOIN services  s ON s.id=b.service_id
     LEFT JOIN resources r ON r.id=b.resource_id
     WHERE b.client_id=?
     ORDER BY b.created_at DESC LIMIT 5"
);
$recentBookings->execute([$userId]);
$recentBookings = $recentBookings->fetchAll();

// Unread notifications
$notifications = $pdo->prepare(
    "SELECT * FROM notifications WHERE user_id=? AND is_read=0 ORDER BY created_at DESC LIMIT 5"
);
$notifications->execute([$userId]);
$notifications = $notifications->fetchAll();

// Feedback from admin
$feedbacks = $pdo->prepare(
    "SELECT f.*, u.full_name AS admin_name FROM feedback f
     JOIN users u ON u.id=f.admin_id
     WHERE f.client_id=? AND f.is_read=0 ORDER BY f.created_at DESC LIMIT 3"
);
$feedbacks->execute([$userId]);
$feedbacks = $feedbacks->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <div class="page-header-inner">
      <div>
        <h1><?= t('dashboard') ?></h1>
        <p class="page-subtitle">
          <?= $lang === 'sw' ? 'Karibu, ' : 'Welcome back, ' ?><strong><?= sanitize($_SESSION['full_name']) ?></strong>!
        </p>
      </div>
      <div class="page-actions">
        <a href="<?= BASE_URL ?>services.php" class="btn btn-primary"><?= t('browse_services') ?></a>
        <a href="<?= BASE_URL ?>resources.php" class="btn btn-outline"><?= t('browse_resources') ?></a>
      </div>
    </div>
  </div>
</div>

<div class="container dashboard-layout">
<?php showFlash(); ?>

  <!-- STAT CARDS -->
  <div class="stat-cards">
    <div class="stat-card sc-blue">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= $totalBookings ?></span><span class="sc-label"><?= t('total_bookings') ?></span></div>
    </div>
    <div class="stat-card sc-yellow">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= $pendingCount ?></span><span class="sc-label"><?= t('pending') ?></span></div>
    </div>
    <div class="stat-card sc-green">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= $approvedCount ?></span><span class="sc-label"><?= t('approved') ?></span></div>
    </div>
    <div class="stat-card sc-red">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= formatMoney($outstanding) ?></span><span class="sc-label"><?= t('total_outstanding') ?></span></div>
    </div>
  </div>

  <div class="dashboard-main">
    <!-- RECENT BOOKINGS -->
    <div class="dashboard-col">
      <div class="card">
        <div class="card-head">
          <h3><?= t('recent_bookings') ?></h3>
          <a href="<?= BASE_URL ?>my-bookings.php" class="link-sm"><?= $lang === 'sw' ? 'Ona Zote' : 'View All' ?></a>
        </div>
        <div class="card-body p-0">
          <?php if (empty($recentBookings)): ?>
            <div class="empty-state">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              <p><?= t('no_bookings') ?></p>
              <a href="<?= BASE_URL ?>services.php" class="btn btn-sm btn-primary"><?= t('book_now') ?></a>
            </div>
          <?php else: ?>
          <table class="table">
            <thead><tr>
              <th>#</th>
              <th><?= t('booking_type') ?></th>
              <th><?= $lang === 'sw' ? 'Huduma/Rasilimali' : 'Item' ?></th>
              <th><?= t('status') ?></th>
              <th><?= t('total_cost') ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($recentBookings as $b): ?>
            <tr>
              <td><?= $b['id'] ?></td>
              <td><?= $b['booking_type'] === 'service' ? ($lang === 'sw' ? 'Huduma' : 'Service') : ($lang === 'sw' ? 'Rasilimali' : 'Resource') ?></td>
              <td><?= htmlspecialchars($b['svc_name'] ?: $b['res_name'] ?: '—') ?></td>
              <td><?= statusBadge($b['status']) ?></td>
              <td><?= formatMoney((float)$b['total_cost']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>

      <!-- NOTIFICATIONS -->
      <?php if (!empty($notifications)): ?>
      <div class="card mt-4">
        <div class="card-head">
          <h3><?= t('notifications') ?></h3>
          <a href="<?= BASE_URL ?>notifications.php" class="link-sm"><?= $lang === 'sw' ? 'Ona Zote' : 'View All' ?></a>
        </div>
        <div class="card-body p-0">
          <ul class="notif-list">
          <?php foreach ($notifications as $n): ?>
            <li class="notif-item unread">
              <div class="notif-dot"></div>
              <div class="notif-text">
                <p><?= htmlspecialchars($lang === 'sw' ? $n['message_sw'] : $n['message_en']) ?></p>
                <small><?= formatDate($n['created_at'], 'd M Y H:i') ?></small>
              </div>
            </li>
          <?php endforeach; ?>
          </ul>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- SIDEBAR -->
    <div class="dashboard-side">
      <!-- Quick actions -->
      <div class="card">
        <div class="card-head"><h3><?= $lang === 'sw' ? 'Vitendo vya Haraka' : 'Quick Actions' ?></h3></div>
        <div class="card-body">
          <div class="quick-actions">
            <a href="<?= BASE_URL ?>services.php" class="qa-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 8 12 12 14 14"/></svg>
              <?= t('browse_services') ?>
            </a>
            <a href="<?= BASE_URL ?>resources.php" class="qa-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
              <?= t('browse_resources') ?>
            </a>
            <a href="<?= BASE_URL ?>my-bookings.php" class="qa-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              <?= t('my_bookings') ?>
            </a>
            <a href="<?= BASE_URL ?>payments.php" class="qa-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
              <?= t('payments') ?>
            </a>
          </div>
        </div>
      </div>

      <!-- Admin Feedback -->
      <?php if (!empty($feedbacks)): ?>
      <div class="card mt-4">
        <div class="card-head"><h3><?= $lang === 'sw' ? 'Maoni ya Msimamizi' : 'Admin Feedback' ?></h3></div>
        <div class="card-body p-0">
          <?php foreach ($feedbacks as $fb): ?>
          <div class="feedback-item">
            <div class="feedback-from">
              <strong><?= htmlspecialchars($fb['admin_name']) ?></strong>
              <small><?= formatDate($fb['created_at']) ?></small>
            </div>
            <p class="feedback-subject"><?= htmlspecialchars($fb['subject']) ?></p>
            <p class="feedback-msg"><?= htmlspecialchars(mb_substr($fb['message'], 0, 120)) ?>...</p>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Payment summary -->
      <?php if ($outstanding > 0): ?>
      <div class="card mt-4 card-warning">
        <div class="card-head"><h3><?= $lang === 'sw' ? 'Malipo Yanayosubiri' : 'Outstanding Payments' ?></h3></div>
        <div class="card-body">
          <div class="outstanding-amount"><?= formatMoney($outstanding) ?></div>
          <p><?= $lang === 'sw' ? 'Una malipo yanayosubiri. Tafadhali lipia ili kuepuka faini.' : 'You have pending payments. Please pay to avoid penalties.' ?></p>
          <a href="<?= BASE_URL ?>payments.php" class="btn btn-primary btn-sm btn-block"><?= t('payments') ?></a>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
