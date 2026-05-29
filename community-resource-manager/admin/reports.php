<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
define('PAGE_TITLE', 'Reports');

$pdo     = getDB();
$lang    = $_SESSION['lang'] ?? 'en';
$adminId = (int)$_SESSION['user_id'];

// Generate + save report
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gen_report']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $type   = $_POST['report_type'] ?? 'bookings';
    $from   = clean($_POST['date_from'] ?? '');
    $to     = clean($_POST['date_to'] ?? '');
    $title  = clean($_POST['title'] ?? ($lang === 'sw' ? "Ripoti ya ".date('d M Y') : "Report ".date('d M Y')));

    // Build report content
    $content = '';
    switch ($type) {
        case 'bookings':
            $q = $pdo->prepare("SELECT b.id, u.full_name, b.booking_type, b.status, b.total_cost, b.created_at FROM bookings b JOIN users u ON u.id=b.client_id WHERE b.created_at BETWEEN ? AND ? ORDER BY b.created_at DESC");
            $q->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
            $rows = $q->fetchAll();
            $total = array_sum(array_column($rows, 'total_cost'));
            $content = "Total bookings: ".count($rows)."\nTotal value: ".formatMoney($total)."\n\n";
            foreach ($rows as $r) { $content .= "#{$r['id']} | {$r['full_name']} | {$r['booking_type']} | {$r['status']} | ".formatMoney($r['total_cost'])." | {$r['created_at']}\n"; }
            break;
        case 'payments':
            $q = $pdo->prepare("SELECT p.id, u.full_name, p.amount, p.status, p.due_date, p.paid_date FROM payments p JOIN users u ON u.id=p.client_id WHERE p.created_at BETWEEN ? AND ? ORDER BY p.due_date");
            $q->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
            $rows = $q->fetchAll();
            $paid = array_sum(array_map(fn($r) => $r['status'] === 'paid' ? $r['amount'] : 0, $rows));
            $pending = array_sum(array_map(fn($r) => $r['status'] !== 'paid' ? $r['amount'] : 0, $rows));
            $content = "Total payments: ".count($rows)."\nPaid: ".formatMoney($paid)."\nPending/Overdue: ".formatMoney($pending)."\n\n";
            foreach ($rows as $r) { $content .= "#{$r['id']} | {$r['full_name']} | ".formatMoney($r['amount'])." | {$r['status']} | Due: {$r['due_date']}\n"; }
            break;
        case 'users':
            $rows = $pdo->query("SELECT id, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC")->fetchAll();
            $content = "Total users: ".count($rows)."\n\n";
            foreach ($rows as $r) { $content .= "#{$r['id']} | {$r['full_name']} | {$r['email']} | {$r['role']} | {$r['status']} | {$r['created_at']}\n"; }
            break;
        case 'services':
            $rows = $pdo->query("SELECT s.id, s.name_en, sp.name AS provider, s.cost, s.status FROM services s JOIN service_providers sp ON sp.id=s.provider_id")->fetchAll();
            $content = "Total services: ".count($rows)."\n\n";
            foreach ($rows as $r) { $content .= "#{$r['id']} | {$r['name_en']} | {$r['provider']} | ".formatMoney($r['cost'])." | {$r['status']}\n"; }
            break;
        case 'resources':
            $rows = $pdo->query("SELECT r.id, r.name_en, sp.name AS provider, r.cost_per_day, r.available_quantity, r.total_quantity FROM resources r JOIN service_providers sp ON sp.id=r.provider_id")->fetchAll();
            $content = "Total resources: ".count($rows)."\n\n";
            foreach ($rows as $r) { $content .= "#{$r['id']} | {$r['name_en']} | {$r['provider']} | ".formatMoney($r['cost_per_day'])."/day | {$r['available_quantity']}/{$r['total_quantity']}\n"; }
            break;
    }

    $pdo->prepare("INSERT INTO reports (admin_id,title,report_type,content,date_from,date_to) VALUES (?,?,?,?,?,?)")
        ->execute([$adminId,$title,$type,$content,$from?:null,$to?:null]);
    logActivity($adminId,'report_generated',"Report: $title");
    setFlash('success', $lang === 'sw' ? 'Ripoti imezalishwa kwa mafanikio.' : 'Report generated successfully.');
    header('Location: reports.php'); exit;
}

// Delete report
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_report']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $rid = (int)$_POST['report_id'];
    $pdo->prepare('DELETE FROM reports WHERE id=?')->execute([$rid]);
    setFlash('success', $lang === 'sw' ? 'Ripoti imefutwa.' : 'Report deleted.');
    header('Location: reports.php'); exit;
}

$reports = $pdo->query("SELECT r.*, u.full_name AS admin_name FROM reports r JOIN users u ON u.id=r.admin_id ORDER BY r.created_at DESC")->fetchAll();

$viewReport = null;
if (isset($_GET['view'])) {
    foreach ($reports as $rep) { if ($rep['id'] == (int)$_GET['view']) { $viewReport = $rep; break; } }
}

// Quick stats
$stats = [
    'total_bookings'  => (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn(),
    'total_revenue'   => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn(),
    'outstanding'     => (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status IN ('pending','overdue')")->fetchColumn(),
    'total_users'     => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn(),
];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header admin-header"><div class="container">
  <h1><?= t('manage_reports') ?></h1>
  <p class="page-subtitle"><?= $lang === 'sw' ? 'Tengeneza na angalia ripoti za mfumo' : 'Generate and view system reports' ?></p>
</div></div>

<div class="admin-nav"><div class="container"><div class="admin-nav-tabs">
  <a href="index.php" class="atab"><?= $lang === 'sw' ? 'Dashibodi' : 'Dashboard' ?></a>
  <a href="bookings.php" class="atab"><?= t('manage_bookings') ?></a>
  <a href="services.php" class="atab"><?= t('manage_services') ?></a>
  <a href="resources.php" class="atab"><?= t('manage_resources') ?></a>
  <a href="users.php" class="atab"><?= t('manage_users') ?></a>
  <a href="providers.php" class="atab"><?= t('manage_providers') ?></a>
  <a href="reports.php" class="atab active"><?= t('manage_reports') ?></a>
  <a href="feedback.php" class="atab"><?= t('send_feedback') ?></a>
</div></div></div>

<div class="container">
  <?php showFlash(); ?>

  <!-- Quick Stats -->
  <div class="stat-cards mb-6">
    <div class="stat-card sc-blue"><div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div><div class="sc-data"><span class="sc-value"><?= $stats['total_users'] ?></span><span class="sc-label"><?= t('total_users') ?></span></div></div>
    <div class="stat-card sc-green"><div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div><div class="sc-data"><span class="sc-value"><?= formatMoney($stats['total_revenue']) ?></span><span class="sc-label"><?= t('total_revenue') ?></span></div></div>
    <div class="stat-card sc-yellow"><div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/></svg></div><div class="sc-data"><span class="sc-value"><?= $stats['total_bookings'] ?></span><span class="sc-label"><?= t('total_bookings') ?></span></div></div>
    <div class="stat-card sc-red"><div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/></svg></div><div class="sc-data"><span class="sc-value"><?= formatMoney($stats['outstanding']) ?></span><span class="sc-label"><?= $lang === 'sw' ? 'Madeni' : 'Outstanding' ?></span></div></div>
  </div>

  <!-- Generate Report -->
  <div class="card mb-4">
    <div class="card-head"><h3><?= $lang === 'sw' ? 'Tengeneza Ripoti Mpya' : 'Generate New Report' ?></h3></div>
    <div class="card-body">
      <form method="post" class="admin-form">
        <?= csrfField() ?>
        <div class="form-row">
          <div class="form-group">
            <label><?= $lang === 'sw' ? 'Kichwa cha Ripoti' : 'Report Title' ?></label>
            <input type="text" name="title" placeholder="<?= $lang === 'sw' ? 'Mfano: Ripoti ya Juni 2026' : 'e.g. June 2026 Bookings Report' ?>">
          </div>
          <div class="form-group">
            <label><?= $lang === 'sw' ? 'Aina ya Ripoti' : 'Report Type' ?></label>
            <select name="report_type" class="filter-select" style="width:100%" required>
              <option value="bookings"><?= $lang === 'sw' ? 'Miadi' : 'Bookings' ?></option>
              <option value="payments"><?= $lang === 'sw' ? 'Malipo' : 'Payments' ?></option>
              <option value="users"><?= $lang === 'sw' ? 'Watumiaji' : 'Users' ?></option>
              <option value="services"><?= $lang === 'sw' ? 'Huduma' : 'Services' ?></option>
              <option value="resources"><?= $lang === 'sw' ? 'Rasilimali' : 'Resources' ?></option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label><?= t('start_date') ?></label>
            <input type="date" name="date_from" value="<?= date('Y-m-01') ?>">
          </div>
          <div class="form-group">
            <label><?= t('end_date') ?></label>
            <input type="date" name="date_to" value="<?= date('Y-m-d') ?>">
          </div>
        </div>
        <button type="submit" name="gen_report" class="btn btn-primary"><?= $lang === 'sw' ? 'Tengeneza Ripoti' : 'Generate Report' ?></button>
      </form>
    </div>
  </div>

  <!-- Saved Reports -->
  <div class="card">
    <div class="card-head"><h3><?= $lang === 'sw' ? 'Ripoti Zilizohifadhiwa' : 'Saved Reports' ?> (<?= count($reports) ?>)</h3></div>
    <div class="card-body p-0">
      <?php if (empty($reports)): ?>
      <div class="empty-state center p-6"><p><?= $lang === 'sw' ? 'Bado hakuna ripoti zilizohifadhiwa.' : 'No reports generated yet.' ?></p></div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead><tr>
            <th>#</th><th><?= $lang === 'sw' ? 'Kichwa' : 'Title' ?></th><th><?= $lang === 'sw' ? 'Aina' : 'Type' ?></th>
            <th><?= $lang === 'sw' ? 'Kipindi' : 'Period' ?></th><th><?= $lang === 'sw' ? 'Ilizalishwa Na' : 'Generated By' ?></th>
            <th><?= t('date') ?></th><th><?= t('actions') ?></th>
          </tr></thead>
          <tbody>
          <?php foreach ($reports as $rep): ?>
          <tr>
            <td><?= $rep['id'] ?></td>
            <td><strong><?= htmlspecialchars($rep['title']) ?></strong></td>
            <td><?= ucfirst($rep['report_type']) ?></td>
            <td><?= $rep['date_from'] ? formatDate($rep['date_from']).' — '.formatDate($rep['date_to']) : '—' ?></td>
            <td><?= htmlspecialchars($rep['admin_name']) ?></td>
            <td><?= formatDate($rep['created_at']) ?></td>
            <td class="actions-cell">
              <a href="?view=<?= $rep['id'] ?>" class="btn btn-xs btn-outline"><?= t('view') ?></a>
              <form method="post" class="inline-form" onsubmit="return confirm('<?= t('confirm_delete') ?>')">
                <?= csrfField() ?>
                <input type="hidden" name="report_id" value="<?= $rep['id'] ?>">
                <button name="delete_report" class="btn btn-xs btn-danger"><?= t('delete') ?></button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- View Report Modal -->
<?php if ($viewReport): ?>
<div class="modal-overlay open" onclick="if(event.target===this)window.history.back()">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h2><?= htmlspecialchars($viewReport['title']) ?></h2>
      <button class="modal-close" onclick="window.history.back()">×</button>
    </div>
    <div class="modal-body">
      <div class="report-meta">
        <span><?= $lang === 'sw' ? 'Aina: ' : 'Type: ' ?><strong><?= ucfirst($viewReport['report_type']) ?></strong></span>
        <?php if ($viewReport['date_from']): ?>
        <span><?= $lang === 'sw' ? 'Kipindi: ' : 'Period: ' ?><strong><?= formatDate($viewReport['date_from']) ?> — <?= formatDate($viewReport['date_to']) ?></strong></span>
        <?php endif; ?>
        <span><?= $lang === 'sw' ? 'Ilizalishwa: ' : 'Generated: ' ?><strong><?= formatDate($viewReport['created_at'],'d M Y H:i') ?></strong></span>
      </div>
      <pre class="report-content"><?= htmlspecialchars($viewReport['content']) ?></pre>
    </div>
    <div class="modal-footer">
      <button onclick="window.print()" class="btn btn-outline"><?= t('print') ?></button>
      <button class="btn btn-primary" onclick="window.history.back()"><?= t('close') ?></button>
    </div>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
