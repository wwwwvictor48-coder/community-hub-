<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
define('PAGE_TITLE', 'Notifications');

$pdo    = getDB();
$userId = (int)$_SESSION['user_id'];
$lang   = $_SESSION['lang'] ?? 'en';

// Mark all read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$userId]);
        setFlash('success', $lang === 'sw' ? 'Arifa zote zimewekwa kama zimesomwa.' : 'All notifications marked as read.');
    }
    header('Location: notifications.php'); exit;
}

// Mark one read
if (isset($_GET['mark'])) {
    $nid = (int)$_GET['mark'];
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$nid, $userId]);
    header('Location: notifications.php'); exit;
}

$notifications = $pdo->prepare(
    "SELECT * FROM notifications WHERE user_id=? ORDER BY is_read ASC, created_at DESC"
);
$notifications->execute([$userId]);
$notifications = $notifications->fetchAll();
$unread = array_filter($notifications, fn($n) => !$n['is_read']);

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <div class="page-header-inner">
      <div>
        <h1><?= t('notifications_title') ?></h1>
        <p class="page-subtitle"><?= $lang === 'sw' ? 'Arifa na taarifa zako zote' : 'All your alerts and updates' ?></p>
      </div>
      <?php if (!empty($unread)): ?>
      <form method="post">
        <?= csrfField() ?>
        <button name="mark_all_read" class="btn btn-outline"><?= t('mark_all_read') ?></button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="container">
  <?php showFlash(); ?>

  <?php if (empty($notifications)): ?>
    <div class="empty-state center mt-8">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="60"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      <p><?= t('no_notifications') ?></p>
    </div>
  <?php else: ?>
  <div class="notif-full-list">
    <?php foreach ($notifications as $n): ?>
    <div class="notif-full-item <?= !$n['is_read'] ? 'unread' : 'read' ?>">
      <div class="notif-full-icon type-<?= $n['type'] ?>">
        <?php if (strpos($n['type'], 'approved') !== false): ?>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        <?php elseif (strpos($n['type'], 'rejected') !== false): ?>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        <?php elseif (strpos($n['type'], 'conflict') !== false): ?>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <?php else: ?>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        <?php endif; ?>
      </div>
      <div class="notif-full-body">
        <p class="notif-full-msg"><?= htmlspecialchars($lang === 'sw' ? $n['message_sw'] : $n['message_en']) ?></p>
        <div class="notif-full-meta">
          <span class="notif-time"><?= formatDate($n['created_at'], 'd M Y \a\t H:i') ?></span>
          <?php if (!$n['is_read']): ?>
            <a href="?mark=<?= $n['id'] ?>" class="notif-mark-read"><?= t('mark_read') ?></a>
          <?php else: ?>
            <span class="notif-read-tag"><?= $lang === 'sw' ? 'Imesomwa' : 'Read' ?></span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
