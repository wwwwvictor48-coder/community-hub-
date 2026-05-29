<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
define('PAGE_TITLE', 'Admin Dashboard');

$pdo  = getDB();
$lang = $_SESSION['lang'] ?? 'en';

// Key metrics
$stats = [
    'total_users'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn(),
    'total_services' => (int)$pdo->query("SELECT COUNT(*) FROM services")->fetchColumn(),
    'total_resources'=> (int)$pdo->query("SELECT COUNT(*) FROM resources")->fetchColumn(),
    'total_bookings' => (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn(),
    'pending'        => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn(),
    'approved'       => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status='approved'")->fetchColumn(),
    'revenue'        => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn(),
    'outstanding'    => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status IN ('pending','overdue')")->fetchColumn(),
];

// Recent bookings (latest 10)
$recentBookings = $pdo->query(
    "SELECT b.*, u.full_name AS client_name,
       COALESCE(s.name_en,'') AS svc_name,
       COALESCE(r.name_en,'') AS res_name
     FROM bookings b
     JOIN users u ON u.id=b.client_id
     LEFT JOIN services  s ON s.id=b.service_id
     LEFT JOIN resources r ON r.id=b.resource_id
     ORDER BY b.created_at DESC LIMIT 10"
)->fetchAll();

// Unread admin notifications
$adminNotifs = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
$adminNotifs->execute([$_SESSION['user_id']]);
$unreadAdmin = (int)$adminNotifs->fetchColumn();

// Booking status chart data
$statusData = $pdo->query(
    "SELECT status, COUNT(*) AS cnt FROM bookings GROUP BY status"
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header admin-header">
  <div class="container">
    <div class="page-header-inner">
      <div>
        <div class="admin-badge"><?= $lang === 'sw' ? '👤 Msimamizi' : '👤 Administrator' ?></div>
        <h1><?= t('admin_dashboard') ?></h1>
        <p class="page-subtitle"><?= $lang === 'sw' ? 'Muhtasari wa mfumo mzima' : 'System-wide overview and management' ?></p>
      </div>
      <div class="page-actions">
        <a href="bookings.php" class="btn btn-primary">
          <?= t('pending_approvals') ?>
          <?php if ($stats['pending'] > 0): ?><span class="badge badge-danger"><?= $stats['pending'] ?></span><?php endif; ?>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Admin nav tabs -->
<div class="admin-nav">
  <div class="container">
    <div class="admin-nav-tabs">
      <a href="index.php"       class="atab active"><?= $lang === 'sw' ? 'Dashibodi' : 'Dashboard' ?></a>
      <a href="bookings.php"    class="atab"><?= t('manage_bookings') ?><?php if ($stats['pending']>0): ?><span class="badge badge-danger"><?= $stats['pending'] ?></span><?php endif; ?></a>
      <a href="services.php"    class="atab"><?= t('manage_services') ?></a>
      <a href="resources.php"   class="atab"><?= t('manage_resources') ?></a>
      <a href="users.php"       class="atab"><?= t('manage_users') ?></a>
      <a href="providers.php"   class="atab"><?= t('manage_providers') ?></a>
      <a href="reports.php"     class="atab"><?= t('manage_reports') ?></a>
      <a href="feedback.php"    class="atab"><?= t('send_feedback') ?></a>
    </div>
  </div>
</div>

<div class="container">
  <?php showFlash(); ?>

  <!-- Stat Cards Row 1 -->
  <div class="stat-cards admin-stats">
    <div class="stat-card sc-blue">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= $stats['total_users'] ?></span><span class="sc-label"><?= t('total_users') ?></span></div>
      <a href="users.php" class="sc-link">→</a>
    </div>
    <div class="stat-card sc-purple">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 8 12 12 14 14"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= $stats['total_services'] ?></span><span class="sc-label"><?= t('services') ?></span></div>
      <a href="services.php" class="sc-link">→</a>
    </div>
    <div class="stat-card sc-teal">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= $stats['total_resources'] ?></span><span class="sc-label"><?= t('resources') ?></span></div>
      <a href="resources.php" class="sc-link">→</a>
    </div>
    <div class="stat-card sc-yellow">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= $stats['pending'] ?></span><span class="sc-label"><?= t('pending_approvals') ?></span></div>
      <a href="bookings.php?status=pending" class="sc-link">→</a>
    </div>
    <div class="stat-card sc-green">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= formatMoney($stats['revenue']) ?></span><span class="sc-label"><?= t('total_revenue') ?></span></div>
      <a href="reports.php" class="sc-link">→</a>
    </div>
    <div class="stat-card sc-red">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= formatMoney($stats['outstanding']) ?></span><span class="sc-label"><?= $lang === 'sw' ? 'Madeni Yanayosubiri' : 'Outstanding Dues' ?></span></div>
    </div>
  </div>

  <!-- Recent Bookings + Quick Actions -->
  <div class="dashboard-main">
    <div class="dashboard-col">
      <div class="card">
        <div class="card-head">
          <h3><?= t('recent_bookings') ?></h3>
          <a href="bookings.php" class="link-sm"><?= $lang === 'sw' ? 'Ona Zote' : 'View All' ?></a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table">
              <thead><tr>
                <th>#</th>
                <th><?= $lang === 'sw' ? 'Mteja' : 'Client' ?></th>
                <th><?= $lang === 'sw' ? 'Huduma/Rasilimali' : 'Item' ?></th>
                <th><?= t('status') ?></th>
                <th><?= t('total_cost') ?></th>
                <th><?= t('actions') ?></th>
              </tr></thead>
              <tbody>
              <?php foreach ($recentBookings as $b): ?>
              <tr>
                <td><?= $b['id'] ?></td>
                <td><?= htmlspecialchars($b['client_name']) ?></td>
                <td><?= htmlspecialchars($b['svc_name'] ?: $b['res_name'] ?: '—') ?></td>
                <td><?= statusBadge($b['status']) ?></td>
                <td><?= formatMoney((float)$b['total_cost']) ?></td>
                <td>
                  <a href="bookings.php?id=<?= $b['id'] ?>" class="btn btn-xs btn-primary"><?= t('view') ?></a>
                </td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="dashboard-side">
      <div class="card">
        <div class="card-head"><h3><?= $lang === 'sw' ? 'Vitendo vya Haraka' : 'Quick Actions' ?></h3></div>
        <div class="card-body">
          <div class="admin-quick-actions">
            <a href="bookings.php?status=pending" class="aqa-btn urgent">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
              <?= t('pending_approvals') ?> (<?= $stats['pending'] ?>)
            </a>
            <a href="services.php?action=add" class="aqa-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
              <?= t('add_service') ?>
            </a>
            <a href="resources.php?action=add" class="aqa-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
              <?= t('add_resource') ?>
            </a>
            <a href="users.php?action=add" class="aqa-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
              <?= t('add_user') ?>
            </a>
            <a href="feedback.php" class="aqa-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
              <?= t('send_feedback') ?>
            </a>
            <a href="reports.php" class="aqa-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
              <?= t('manage_reports') ?>
            </a>
          </div>
        </div>
      </div>

      <!-- Booking status breakdown -->
      <div class="card mt-4">
        <div class="card-head"><h3><?= $lang === 'sw' ? 'Muhtasari wa Miadi' : 'Booking Overview' ?></h3></div>
        <div class="card-body">
          <?php foreach ($statusData as $sd): ?>
          <div class="status-bar-item">
            <div class="sbi-label">
              <?= statusBadge($sd['status']) ?>
              <span><?= $sd['cnt'] ?></span>
            </div>
            <div class="sbi-bar">
              <div class="sbi-fill status-<?= $sd['status'] ?>" style="width:<?= $stats['total_bookings'] > 0 ? round(($sd['cnt']/$stats['total_bookings'])*100) : 0 ?>%"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
