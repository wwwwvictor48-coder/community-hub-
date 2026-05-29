<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
define('PAGE_TITLE', 'Manage Providers');

$pdo     = getDB();
$lang    = $_SESSION['lang'] ?? 'en';
$adminId = (int)$_SESSION['user_id'];
$errors  = [];

// Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_provider']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $pid   = (int)($_POST['provider_id'] ?? 0);
    $name  = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $loc   = clean($_POST['location'] ?? '');
    $desc  = clean($_POST['description'] ?? '');
    $status = $_POST['status'] === 'active' ? 'active' : 'inactive';

    if (!$name)  $errors['name']  = t('err_required');
    if (!validateEmail($email)) $errors['email'] = t('err_email_invalid');
    if (!validatePhone($phone))  $errors['phone'] = t('err_phone_invalid');

    if (empty($errors)) {
        if ($pid) {
            $pdo->prepare("UPDATE service_providers SET name=?,email=?,phone=?,location=?,description=?,status=? WHERE id=?")
                ->execute([$name,$email,$phone,$loc,$desc,$status,$pid]);
            setFlash('success', $lang === 'sw' ? 'Mtoa huduma amesasishwa.' : 'Provider updated.');
        } else {
            $pdo->prepare("INSERT INTO service_providers (name,email,phone,location,description,status) VALUES (?,?,?,?,?,?)")
                ->execute([$name,$email,$phone,$loc,$desc,$status]);
            logActivity($adminId,'provider_added',"New provider: $name");
            setFlash('success', $lang === 'sw' ? 'Mtoa huduma ameongezwa.' : 'Provider added.');
        }
        header('Location: providers.php'); exit;
    }
}

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_provider']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $pid = (int)$_POST['provider_id'];
    $pdo->prepare('DELETE FROM service_providers WHERE id=?')->execute([$pid]);
    logActivity($adminId,'provider_deleted',"Provider $pid deleted");
    setFlash('success', $lang === 'sw' ? 'Mtoa huduma amefutwa.' : 'Provider deleted.');
    header('Location: providers.php'); exit;
}

$providers = $pdo->query("SELECT p.*, COUNT(DISTINCT s.id) AS svc_count, COUNT(DISTINCT r.id) AS res_count FROM service_providers p LEFT JOIN services s ON s.provider_id=p.id LEFT JOIN resources r ON r.provider_id=p.id GROUP BY p.id ORDER BY p.name")->fetchAll();

$editProvider = null;
$addMode = false;
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'add') $addMode = true;
    if ($_GET['action'] === 'edit' && isset($_GET['id'])) {
        $ep = $pdo->prepare('SELECT * FROM service_providers WHERE id=?');
        $ep->execute([(int)$_GET['id']]);
        $editProvider = $ep->fetch();
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header admin-header"><div class="container">
  <div class="page-header-inner">
    <div><h1><?= t('manage_providers') ?></h1></div>
    <a href="?action=add" class="btn btn-primary"><?= t('add_provider') ?></a>
  </div>
</div></div>

<div class="admin-nav"><div class="container"><div class="admin-nav-tabs">
  <a href="index.php" class="atab"><?= $lang === 'sw' ? 'Dashibodi' : 'Dashboard' ?></a>
  <a href="bookings.php" class="atab"><?= t('manage_bookings') ?></a>
  <a href="services.php" class="atab"><?= t('manage_services') ?></a>
  <a href="resources.php" class="atab"><?= t('manage_resources') ?></a>
  <a href="users.php" class="atab"><?= t('manage_users') ?></a>
  <a href="providers.php" class="atab active"><?= t('manage_providers') ?></a>
  <a href="reports.php" class="atab"><?= t('manage_reports') ?></a>
  <a href="feedback.php" class="atab"><?= t('send_feedback') ?></a>
</div></div></div>

<div class="container">
  <?php showFlash(); ?>
  <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

  <?php if ($addMode || $editProvider): ?>
  <?php $p = $editProvider ?? []; ?>
  <div class="card mb-4">
    <div class="card-head">
      <h3><?= $editProvider ? ($lang === 'sw' ? 'Hariri Mtoa Huduma' : 'Edit Provider') : t('add_provider') ?></h3>
      <a href="providers.php" class="btn btn-sm btn-outline"><?= t('cancel') ?></a>
    </div>
    <div class="card-body">
      <form method="post" class="admin-form">
        <?= csrfField() ?>
        <?php if ($editProvider): ?><input type="hidden" name="provider_id" value="<?= $editProvider['id'] ?>"><?php endif; ?>
        <div class="form-row">
          <div class="form-group <?= !empty($errors['name']) ? 'has-error' : '' ?>">
            <label><?= $lang === 'sw' ? 'Jina la Mtoa Huduma' : 'Provider Name' ?> *</label>
            <input type="text" name="name" value="<?= htmlspecialchars($p['name'] ?? '') ?>" required>
            <?php if (!empty($errors['name'])): ?><span class="field-error"><?= $errors['name'] ?></span><?php endif; ?>
          </div>
          <div class="form-group <?= !empty($errors['email']) ? 'has-error' : '' ?>">
            <label><?= t('email') ?> *</label>
            <input type="email" name="email" value="<?= htmlspecialchars($p['email'] ?? '') ?>" required>
            <?php if (!empty($errors['email'])): ?><span class="field-error"><?= $errors['email'] ?></span><?php endif; ?>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group <?= !empty($errors['phone']) ? 'has-error' : '' ?>">
            <label><?= t('phone') ?> *</label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($p['phone'] ?? '') ?>" required>
            <?php if (!empty($errors['phone'])): ?><span class="field-error"><?= $errors['phone'] ?></span><?php endif; ?>
          </div>
          <div class="form-group">
            <label><?= $lang === 'sw' ? 'Mahali' : 'Location' ?> *</label>
            <input type="text" name="location" value="<?= htmlspecialchars($p['location'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label><?= $lang === 'sw' ? 'Maelezo' : 'Description' ?></label>
          <textarea name="description" rows="3"><?= htmlspecialchars($p['description'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label><?= t('status') ?></label>
          <select name="status" class="filter-select" style="width:200px">
            <option value="active" <?= ($p['status'] ?? 'active') === 'active' ? 'selected' : '' ?>><?= $lang === 'sw' ? 'Inafanya Kazi' : 'Active' ?></option>
            <option value="inactive" <?= ($p['status'] ?? '') === 'inactive' ? 'selected' : '' ?>><?= $lang === 'sw' ? 'Haifanyi Kazi' : 'Inactive' ?></option>
          </select>
        </div>
        <button type="submit" name="save_provider" class="btn btn-primary"><?= $editProvider ? t('save') : t('add_provider') ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-head"><h3><?= $lang === 'sw' ? 'Watoa Huduma Wote' : 'All Providers' ?> (<?= count($providers) ?>)</h3></div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table">
          <thead><tr>
            <th>#</th><th><?= $lang === 'sw' ? 'Jina' : 'Name' ?></th><th><?= t('email') ?></th>
            <th><?= t('phone') ?></th><th><?= $lang === 'sw' ? 'Mahali' : 'Location' ?></th>
            <th><?= $lang === 'sw' ? 'Huduma' : 'Services' ?></th><th><?= $lang === 'sw' ? 'Rasilimali' : 'Resources' ?></th>
            <th><?= t('status') ?></th><th><?= t('actions') ?></th>
          </tr></thead>
          <tbody>
          <?php foreach ($providers as $p): ?>
          <tr>
            <td><?= $p['id'] ?></td>
            <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
            <td><?= htmlspecialchars($p['email']) ?></td>
            <td><?= htmlspecialchars($p['phone']) ?></td>
            <td><?= htmlspecialchars($p['location']) ?></td>
            <td><?= $p['svc_count'] ?></td>
            <td><?= $p['res_count'] ?></td>
            <td><?= statusBadge($p['status']) ?></td>
            <td class="actions-cell">
              <a href="?action=edit&id=<?= $p['id'] ?>" class="btn btn-xs btn-outline"><?= t('edit') ?></a>
              <?php if ($p['svc_count'] == 0 && $p['res_count'] == 0): ?>
              <form method="post" class="inline-form" onsubmit="return confirm('<?= t('confirm_delete') ?>')">
                <?= csrfField() ?>
                <input type="hidden" name="provider_id" value="<?= $p['id'] ?>">
                <button name="delete_provider" class="btn btn-xs btn-danger"><?= t('delete') ?></button>
              </form>
              <?php else: ?>
              <span class="text-muted text-sm"><?= $lang === 'sw' ? 'Ina vipengele' : 'Has items' ?></span>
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
