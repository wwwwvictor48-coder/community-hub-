<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
define('PAGE_TITLE', 'Manage Users');

$pdo    = getDB();
$lang   = $_SESSION['lang'] ?? 'en';
$adminId = (int)$_SESSION['user_id'];
$errors = [];

// Add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $fullName = clean($_POST['full_name'] ?? '');
    $email    = clean($_POST['email'] ?? '');
    $phone    = clean($_POST['phone'] ?? '');
    $role     = in_array($_POST['role'], ['client','admin']) ? $_POST['role'] : 'client';
    $password = $_POST['password'] ?? 'Admin@1234';

    if (strlen($fullName) < 3) $errors['full_name'] = t('err_required');
    if (!validateEmail($email)) $errors['email'] = t('err_email_invalid');
    if (!validatePhone($phone))  $errors['phone'] = t('err_phone_invalid');

    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE email=?');
        $chk->execute([$email]);
        if ($chk->fetch()) { $errors['email'] = t('err_email_taken'); }
        else {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]);
            $pdo->prepare('INSERT INTO users (full_name,email,password,phone,role,language,status) VALUES (?,?,?,?,?,?,?)')
                ->execute([$fullName,$email,$hash,$phone,$role,$lang,'active']);
            logActivity($adminId,'user_added',"Added user: $email");
            setFlash('success', t('user_added'));
            header('Location: users.php'); exit;
        }
    }
}

// Delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $uid = (int)$_POST['user_id'];
    if ($uid !== $adminId) {
        $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
        logActivity($adminId,'user_deleted',"Deleted user ID: $uid");
        setFlash('success', t('user_deleted'));
    }
    header('Location: users.php'); exit;
}

// Toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $uid = (int)$_POST['user_id'];
    $u   = $pdo->prepare('SELECT status FROM users WHERE id=?');
    $u->execute([$uid]);
    $u = $u->fetch();
    $newStatus = $u['status'] === 'active' ? 'suspended' : 'active';
    $pdo->prepare('UPDATE users SET status=? WHERE id=?')->execute([$newStatus, $uid]);
    setFlash('success', $lang === 'sw' ? 'Hali ya mtumiaji imebadilishwa.' : 'User status updated.');
    header('Location: users.php'); exit;
}

$search = clean($_GET['search'] ?? '');
$roleFilter = clean($_GET['role'] ?? '');
$where = ['1=1'];
$params = [];
if ($search) { $where[] = '(full_name LIKE ? OR email LIKE ? OR phone LIKE ?)'; $params = ["%$search%","%$search%","%$search%"]; }
if ($roleFilter && in_array($roleFilter,['client','admin'])) { $where[] = 'role=?'; $params[] = $roleFilter; }
$whereStr = implode(' AND ', $where);

$users = $pdo->prepare("SELECT * FROM users WHERE $whereStr ORDER BY role='admin' DESC, created_at DESC");
$users->execute($params);
$users = $users->fetchAll();

$addMode = isset($_GET['action']) && $_GET['action'] === 'add';

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header admin-header">
  <div class="container">
    <div class="page-header-inner">
      <div>
        <h1><?= t('manage_users') ?></h1>
        <p class="page-subtitle"><?= $lang === 'sw' ? 'Ongeza, hariri au futa watumiaji' : 'Add, edit, or remove users from the system' ?></p>
      </div>
      <a href="?action=add" class="btn btn-primary"><?= t('add_user') ?></a>
    </div>
  </div>
</div>

<div class="admin-nav"><div class="container"><div class="admin-nav-tabs">
  <a href="index.php" class="atab"><?= $lang === 'sw' ? 'Dashibodi' : 'Dashboard' ?></a>
  <a href="bookings.php" class="atab"><?= t('manage_bookings') ?></a>
  <a href="services.php" class="atab"><?= t('manage_services') ?></a>
  <a href="resources.php" class="atab"><?= t('manage_resources') ?></a>
  <a href="users.php" class="atab active"><?= t('manage_users') ?></a>
  <a href="providers.php" class="atab"><?= t('manage_providers') ?></a>
  <a href="reports.php" class="atab"><?= t('manage_reports') ?></a>
  <a href="feedback.php" class="atab"><?= t('send_feedback') ?></a>
</div></div></div>

<div class="container">
  <?php showFlash(); ?>
  <?php if (!empty($errors['general'])): ?><div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div><?php endif; ?>

  <!-- Add User Panel -->
  <?php if ($addMode): ?>
  <div class="card mb-4">
    <div class="card-head"><h3><?= t('add_user') ?></h3><a href="users.php" class="btn btn-sm btn-outline"><?= t('cancel') ?></a></div>
    <div class="card-body">
      <form method="post">
        <?= csrfField() ?>
        <div class="form-row">
          <div class="form-group <?= !empty($errors['full_name']) ? 'has-error' : '' ?>">
            <label><?= t('full_name') ?></label>
            <input type="text" name="full_name" required>
            <?php if (!empty($errors['full_name'])): ?><span class="field-error"><?= $errors['full_name'] ?></span><?php endif; ?>
          </div>
          <div class="form-group <?= !empty($errors['email']) ? 'has-error' : '' ?>">
            <label><?= t('email') ?></label>
            <input type="email" name="email" required>
            <?php if (!empty($errors['email'])): ?><span class="field-error"><?= $errors['email'] ?></span><?php endif; ?>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group <?= !empty($errors['phone']) ? 'has-error' : '' ?>">
            <label><?= t('phone') ?></label>
            <input type="tel" name="phone" required>
            <?php if (!empty($errors['phone'])): ?><span class="field-error"><?= $errors['phone'] ?></span><?php endif; ?>
          </div>
          <div class="form-group">
            <label><?= $lang === 'sw' ? 'Jukumu' : 'Role' ?></label>
            <select name="role" class="filter-select" style="width:100%">
              <option value="client"><?= $lang === 'sw' ? 'Mteja' : 'Client' ?></option>
              <option value="admin"><?= $lang === 'sw' ? 'Msimamizi' : 'Admin' ?></option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label><?= t('password') ?> <small>(<?= $lang === 'sw' ? 'Chaguo-msingi: Admin@1234' : 'Default: Admin@1234' ?>)</small></label>
          <input type="text" name="password" value="Admin@1234">
        </div>
        <button type="submit" name="add_user" class="btn btn-primary"><?= t('add_user') ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- Filter + Table -->
  <form method="get" class="filter-bar mb-4">
    <div class="filter-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="<?= $lang === 'sw' ? 'Tafuta mtumiaji...' : 'Search users...' ?>">
    </div>
    <select name="role" class="filter-select">
      <option value=""><?= t('all') ?></option>
      <option value="client" <?= $roleFilter==='client' ? 'selected' : '' ?>><?= $lang === 'sw' ? 'Wateja' : 'Clients' ?></option>
      <option value="admin"  <?= $roleFilter==='admin'  ? 'selected' : '' ?>><?= $lang === 'sw' ? 'Wasimamizi' : 'Admins' ?></option>
    </select>
    <button type="submit" class="btn btn-primary"><?= t('filter') ?></button>
    <a href="users.php" class="btn btn-outline"><?= $lang === 'sw' ? 'Futa' : 'Clear' ?></a>
  </form>

  <div class="card">
    <div class="card-head"><h3><?= $lang === 'sw' ? 'Watumiaji Wote' : 'All Users' ?> (<?= count($users) ?>)</h3></div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table">
          <thead><tr>
            <th>#</th>
            <th><?= t('full_name') ?></th>
            <th><?= t('email') ?></th>
            <th><?= t('phone') ?></th>
            <th><?= $lang === 'sw' ? 'Jukumu' : 'Role' ?></th>
            <th><?= t('status') ?></th>
            <th><?= $lang === 'sw' ? 'Alijiunga' : 'Joined' ?></th>
            <th><?= t('actions') ?></th>
          </tr></thead>
          <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td><?= $u['id'] ?></td>
            <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['phone']) ?></td>
            <td><?= $u['role'] === 'admin' ? '<span class="badge badge-info">'.($lang==='sw'?'Msimamizi':'Admin').'</span>' : ($lang==='sw'?'Mteja':'Client') ?></td>
            <td><?= statusBadge($u['status']) ?></td>
            <td><?= formatDate($u['created_at']) ?></td>
            <td class="actions-cell">
              <?php if ($u['id'] !== $adminId): ?>
              <form method="post" class="inline-form">
                <?= csrfField() ?>
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button name="toggle_status" class="btn btn-xs <?= $u['status'] === 'active' ? 'btn-warning' : 'btn-success' ?>">
                  <?= $u['status'] === 'active' ? ($lang === 'sw' ? 'Simamisha' : 'Suspend') : ($lang === 'sw' ? 'Wezesha' : 'Activate') ?>
                </button>
              </form>
              <form method="post" class="inline-form" onsubmit="return confirm('<?= t('confirm_delete') ?>')">
                <?= csrfField() ?>
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button name="delete_user" class="btn btn-xs btn-danger"><?= t('delete') ?></button>
              </form>
              <?php else: ?>
              <span class="text-muted"><?= $lang === 'sw' ? 'Wewe' : 'You' ?></span>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
