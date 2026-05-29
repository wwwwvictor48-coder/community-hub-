<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
define('PAGE_TITLE', 'Payments');

$pdo    = getDB();
$userId = (int)$_SESSION['user_id'];
$lang   = $_SESSION['lang'] ?? 'en';

// Total outstanding
$outstanding = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE client_id=$userId AND status IN ('pending','overdue')")->fetchColumn();
$totalPaid   = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE client_id=$userId AND status='paid'")->fetchColumn();

// Update overdue status
$pdo->prepare("UPDATE payments SET status='overdue' WHERE client_id=? AND status='pending' AND due_date < CURDATE()")->execute([$userId]);

$payments = $pdo->prepare(
    "SELECT p.*,
       COALESCE(s.name_{$lang}, s.name_en) AS svc_name,
       COALESCE(r.name_{$lang}, r.name_en) AS res_name,
       b.booking_type, b.start_date, b.end_date
     FROM payments p
     JOIN bookings b ON b.id = p.booking_id
     LEFT JOIN services  s ON s.id = b.service_id
     LEFT JOIN resources r ON r.id = b.resource_id
     WHERE p.client_id = ?
     ORDER BY p.created_at DESC"
);
$payments->execute([$userId]);
$payments = $payments->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><?= t('payments_title') ?></h1>
    <p class="page-subtitle"><?= $lang === 'sw' ? 'Fuatilia malipo na madeni yako yote' : 'Track all your payments and outstanding dues' ?></p>
  </div>
</div>

<div class="container">
  <?php showFlash(); ?>

  <!-- Summary Cards -->
  <div class="stat-cards mb-6">
    <div class="stat-card sc-red">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= formatMoney($outstanding) ?></span><span class="sc-label"><?= t('total_outstanding') ?></span></div>
    </div>
    <div class="stat-card sc-green">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= formatMoney($totalPaid) ?></span><span class="sc-label"><?= t('paid') ?></span></div>
    </div>
    <div class="stat-card sc-blue">
      <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div>
      <div class="sc-data"><span class="sc-value"><?= count($payments) ?></span><span class="sc-label"><?= $lang === 'sw' ? 'Rekodi Zote' : 'Total Records' ?></span></div>
    </div>
  </div>

  <?php if ($outstanding > 0): ?>
  <div class="alert alert-warning mb-4">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <?= $lang === 'sw'
      ? "Una malipo yanayosubiri ya jumla ya <strong>" . formatMoney($outstanding) . "</strong>. Tafadhali lipia haraka ili kuepuka faini za kuchelewa."
      : "You have outstanding payments totalling <strong>" . formatMoney($outstanding) . "</strong>. Please pay promptly to avoid additional overdue charges." ?>
  </div>
  <?php endif; ?>

  <?php if (empty($payments)): ?>
    <div class="empty-state center mt-8">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="60"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
      <p><?= t('no_payments') ?></p>
    </div>
  <?php else: ?>
  <div class="card">
    <div class="card-head">
      <h3><?= $lang === 'sw' ? 'Historia ya Malipo' : 'Payment History' ?></h3>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th><?= $lang === 'sw' ? 'Nambari' : 'Ref #' ?></th>
              <th><?= $lang === 'sw' ? 'Huduma/Rasilimali' : 'Item' ?></th>
              <th><?= t('payment_type') ?></th>
              <th><?= t('amount') ?></th>
              <th><?= t('payment_status') ?></th>
              <th><?= t('due_date') ?></th>
              <th><?= t('paid_date') ?></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($payments as $p): ?>
          <tr class="<?= $p['status'] === 'overdue' ? 'row-danger' : '' ?>">
            <td><strong>PMT-<?= str_pad($p['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
            <td>
              <?= htmlspecialchars($p['svc_name'] ?: $p['res_name'] ?: '—') ?>
              <div class="text-muted text-sm"><?= formatDate($p['start_date']) ?> — <?= formatDate($p['end_date']) ?></div>
            </td>
            <td><?= ucfirst(str_replace('_', ' ', $p['payment_type'])) ?></td>
            <td class="font-bold"><?= formatMoney((float)$p['amount']) ?></td>
            <td><?= statusBadge($p['status']) ?></td>
            <td><?= formatDate($p['due_date']) ?></td>
            <td><?= $p['paid_date'] ? formatDate($p['paid_date']) : '<span class="text-muted">—</span>' ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="payment-instructions mt-6">
    <h3><?= $lang === 'sw' ? 'Jinsi ya Kulipa' : 'How to Pay' ?></h3>
    <div class="pay-methods">
      <div class="pay-method">
        <div class="pay-method-icon">M-PESA</div>
        <div>
          <strong>M-Pesa Paybill</strong>
          <p><?= $lang === 'sw' ? 'Paybill: 123456 | Akaunti: Nambari yako ya Kitambulisho' : 'Paybill: 123456 | Account: Your ID Number' ?></p>
        </div>
      </div>
      <div class="pay-method">
        <div class="pay-method-icon">🏦</div>
        <div>
          <strong><?= $lang === 'sw' ? 'Uhamisho wa Benki' : 'Bank Transfer' ?></strong>
          <p><?= $lang === 'sw' ? 'Benki ya KCB | Akaunti: 1234567890 | Jina: Community Resource Manager' : 'KCB Bank | Account: 1234567890 | Name: Community Resource Manager' ?></p>
        </div>
      </div>
      <div class="pay-method">
        <div class="pay-method-icon">💵</div>
        <div>
          <strong><?= $lang === 'sw' ? 'Pesa Taslimu' : 'Cash' ?></strong>
          <p><?= $lang === 'sw' ? 'Lipa ofisini wakati wa saa za kazi (Jumatatu-Ijumaa, 8am-5pm)' : 'Pay at our office during working hours (Mon-Fri, 8am-5pm)' ?></p>
        </div>
      </div>
    </div>
    <p class="pay-note"><?= $lang === 'sw' ? 'Baada ya kulipa, tuma risiti yako kwa barua pepe: admin@crm.local au wasiliana na ofisi yetu.' : 'After paying, send your receipt to admin@crm.local or visit our office for confirmation.' ?></p>
  </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
