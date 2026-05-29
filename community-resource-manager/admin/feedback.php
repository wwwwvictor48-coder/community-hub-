<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
define('PAGE_TITLE', 'Send Feedback');

$pdo     = getDB();
$lang    = $_SESSION['lang'] ?? 'en';
$adminId = (int)$_SESSION['user_id'];
$errors  = [];

// Send feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_feedback']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $clientId  = (int)($_POST['client_id'] ?? 0);
    $bookingId = (int)($_POST['booking_id'] ?? 0) ?: null;
    $subject   = clean($_POST['subject'] ?? '');
    $message   = clean($_POST['message'] ?? '');

    if (!$clientId)        $errors['client']  = $lang === 'sw' ? 'Chagua mteja.' : 'Select a client.';
    if (strlen($subject) < 3) $errors['subject'] = t('err_required');
    if (strlen($message) < 10) $errors['message'] = $lang === 'sw' ? 'Ujumbe ni mfupi sana.' : 'Message is too short.';

    if (empty($errors)) {
        $pdo->prepare("INSERT INTO feedback (admin_id,client_id,booking_id,subject,message) VALUES (?,?,?,?,?)")
            ->execute([$adminId,$clientId,$bookingId,$subject,$message]);
        // Notify client
        createNotification($clientId,'admin_feedback',
            "You have received feedback from admin: \"$subject\"",
            "Umepokea maoni kutoka kwa msimamizi: \"$subject\"",
            $bookingId);
        logActivity($adminId,'feedback_sent',"Feedback sent to client ID $clientId");
        setFlash('success', t('feedback_sent'));
        header('Location: feedback.php'); exit;
    }
}

$clients = $pdo->query("SELECT id, full_name, email FROM users WHERE role='client' AND status='active' ORDER BY full_name")->fetchAll();

// Existing feedback
$feedbacks = $pdo->query(
    "SELECT f.*, u.full_name AS client_name, a.full_name AS admin_name, b.id AS bid
     FROM feedback f
     JOIN users u ON u.id=f.client_id
     JOIN users a ON a.id=f.admin_id
     LEFT JOIN bookings b ON b.id=f.booking_id
     ORDER BY f.created_at DESC"
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header admin-header"><div class="container">
  <h1><?= t('send_feedback') ?></h1>
  <p class="page-subtitle"><?= $lang === 'sw' ? 'Tuma maoni au majibu kwa wateja' : 'Send feedback and responses to clients' ?></p>
</div></div>

<div class="admin-nav"><div class="container"><div class="admin-nav-tabs">
  <a href="index.php" class="atab"><?= $lang === 'sw' ? 'Dashibodi' : 'Dashboard' ?></a>
  <a href="bookings.php" class="atab"><?= t('manage_bookings') ?></a>
  <a href="services.php" class="atab"><?= t('manage_services') ?></a>
  <a href="resources.php" class="atab"><?= t('manage_resources') ?></a>
  <a href="users.php" class="atab"><?= t('manage_users') ?></a>
  <a href="providers.php" class="atab"><?= t('manage_providers') ?></a>
  <a href="reports.php" class="atab"><?= t('manage_reports') ?></a>
  <a href="feedback.php" class="atab active"><?= t('send_feedback') ?></a>
</div></div></div>

<div class="container">
  <?php showFlash(); ?>
  <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

  <div class="dashboard-main">
    <div class="dashboard-col">
      <!-- Send Form -->
      <div class="card mb-4">
        <div class="card-head"><h3><?= $lang === 'sw' ? 'Tuma Maoni Mapya' : 'Send New Feedback' ?></h3></div>
        <div class="card-body">
          <form method="post" class="admin-form">
            <?= csrfField() ?>
            <div class="form-row">
              <div class="form-group <?= !empty($errors['client']) ? 'has-error' : '' ?>">
                <label><?= $lang === 'sw' ? 'Chagua Mteja' : 'Select Client' ?> *</label>
                <select name="client_id" required class="filter-select" style="width:100%" onchange="loadClientBookings(this.value)">
                  <option value=""><?= $lang === 'sw' ? 'Chagua mteja...' : 'Select a client...' ?></option>
                  <?php foreach ($clients as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['full_name']) ?> (<?= htmlspecialchars($c['email']) ?>)</option>
                  <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['client'])): ?><span class="field-error"><?= $errors['client'] ?></span><?php endif; ?>
              </div>
              <div class="form-group">
                <label><?= $lang === 'sw' ? 'Uhifadhi Unaohusiana (Hiari)' : 'Related Booking (Optional)' ?></label>
                <select name="booking_id" id="bookingSelect" class="filter-select" style="width:100%">
                  <option value=""><?= $lang === 'sw' ? 'Uhifadhi wowote' : 'No specific booking' ?></option>
                </select>
              </div>
            </div>
            <div class="form-group <?= !empty($errors['subject']) ? 'has-error' : '' ?>">
              <label><?= $lang === 'sw' ? 'Kichwa cha Ujumbe' : 'Subject' ?> *</label>
              <input type="text" name="subject" placeholder="<?= $lang === 'sw' ? 'Mada ya maoni...' : 'Feedback subject...' ?>" required>
              <?php if (!empty($errors['subject'])): ?><span class="field-error"><?= $errors['subject'] ?></span><?php endif; ?>
            </div>
            <div class="form-group <?= !empty($errors['message']) ? 'has-error' : '' ?>">
              <label><?= $lang === 'sw' ? 'Ujumbe' : 'Message' ?> *</label>
              <textarea name="message" rows="6" placeholder="<?= $lang === 'sw' ? 'Andika ujumbe wako hapa...' : 'Type your message here...' ?>" required></textarea>
              <?php if (!empty($errors['message'])): ?><span class="field-error"><?= $errors['message'] ?></span><?php endif; ?>
            </div>
            <button type="submit" name="send_feedback" class="btn btn-primary">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
              <?= t('send_feedback') ?>
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="dashboard-side">
      <!-- Recent feedback -->
      <div class="card">
        <div class="card-head"><h3><?= $lang === 'sw' ? 'Maoni Yaliyotumwa' : 'Sent Feedback' ?> (<?= count($feedbacks) ?>)</h3></div>
        <div class="card-body p-0">
          <?php if (empty($feedbacks)): ?>
          <div class="empty-state center p-4"><p><?= $lang === 'sw' ? 'Bado hakuna maoni yaliyotumwa.' : 'No feedback sent yet.' ?></p></div>
          <?php else: ?>
          <?php foreach ($feedbacks as $fb): ?>
          <div class="feedback-item">
            <div class="feedback-from">
              <div>
                <strong><?= htmlspecialchars($fb['client_name']) ?></strong>
                <?php if ($fb['bid']): ?><span class="booking-tag">Booking #<?= $fb['bid'] ?></span><?php endif; ?>
              </div>
              <small><?= formatDate($fb['created_at'],'d M Y') ?></small>
            </div>
            <p class="feedback-subject"><strong><?= htmlspecialchars($fb['subject']) ?></strong></p>
            <p class="feedback-msg"><?= htmlspecialchars(mb_substr($fb['message'],0,150)) ?><?= strlen($fb['message']) > 150 ? '...' : '' ?></p>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Dynamically load client bookings
var clientBookings = <?= json_encode(
    array_reduce(
        $pdo->query("SELECT b.id, b.client_id, CONCAT('#', b.id, ' — ', b.booking_type, ' — ', b.status, ' (', b.start_date, ')') AS label FROM bookings b ORDER BY b.created_at DESC")->fetchAll(),
        function($carry, $row) {
            $carry[$row['client_id']][] = ['id' => $row['id'], 'label' => $row['label']];
            return $carry;
        },
        []
    )
) ?>;

function loadClientBookings(clientId) {
    var sel = document.getElementById('bookingSelect');
    sel.innerHTML = '<option value=""><?= $lang === 'sw' ? 'Uhifadhi wowote' : 'No specific booking' ?></option>';
    var bookings = clientBookings[clientId] || [];
    bookings.forEach(function(b) {
        var opt = document.createElement('option');
        opt.value = b.id;
        opt.textContent = b.label;
        sel.appendChild(opt);
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
