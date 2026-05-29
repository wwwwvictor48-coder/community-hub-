<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
define('PAGE_TITLE', 'Manage Services');

$pdo    = getDB();
$lang   = $_SESSION['lang'] ?? 'en';
$adminId = (int)$_SESSION['user_id'];
$errors = [];

$providers = $pdo->query("SELECT * FROM service_providers WHERE status='active' ORDER BY name")->fetchAll();

// Add/Edit service
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_service']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $svcId    = (int)($_POST['service_id'] ?? 0);
    $provId   = (int)($_POST['provider_id'] ?? 0);
    $nameEn   = clean($_POST['name_en'] ?? '');
    $nameSw   = clean($_POST['name_sw'] ?? '');
    $descEn   = clean($_POST['description_en'] ?? '');
    $descSw   = clean($_POST['description_sw'] ?? '');
    $category = clean($_POST['category'] ?? '');
    $cost     = (float)($_POST['cost'] ?? 0);
    $overdue  = (float)($_POST['overdue_cost'] ?? 0);
    $location = clean($_POST['location'] ?? '');
    $duration = max(1,(int)($_POST['duration_days'] ?? 1));
    $status   = $_POST['status'] === 'active' ? 'active' : 'inactive';

    if (!$nameEn || !$nameSw) $errors['name'] = $lang === 'sw' ? 'Majina yote mawili yanahitajika.' : 'Both names are required.';
    if (!$provId)  $errors['provider'] = $lang === 'sw' ? 'Chagua mtoa huduma.' : 'Select a provider.';
    if (!$location) $errors['location'] = t('err_required');

    if (empty($errors)) {
        if ($svcId) {
            $pdo->prepare("UPDATE services SET provider_id=?,name_en=?,name_sw=?,description_en=?,description_sw=?,category=?,cost=?,overdue_cost=?,location=?,duration_days=?,status=? WHERE id=?")
                ->execute([$provId,$nameEn,$nameSw,$descEn,$descSw,$category,$cost,$overdue,$location,$duration,$status,$svcId]);
            logActivity($adminId,'service_updated',"Service ID $svcId updated");
            setFlash('success', $lang === 'sw' ? 'Huduma imesasishwa.' : 'Service updated.');
        } else {
            $pdo->prepare("INSERT INTO services (provider_id,name_en,name_sw,description_en,description_sw,category,cost,overdue_cost,location,duration_days,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$provId,$nameEn,$nameSw,$descEn,$descSw,$category,$cost,$overdue,$location,$duration,$status]);
            logActivity($adminId,'service_added',"New service: $nameEn");
            setFlash('success', t('service_added'));
        }
        header('Location: services.php'); exit;
    }
}

// Delete service
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_service']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $svcId = (int)$_POST['service_id'];
    $pdo->prepare('DELETE FROM services WHERE id=?')->execute([$svcId]);
    logActivity($adminId,'service_deleted',"Service ID $svcId deleted");
    setFlash('success', t('service_deleted'));
    header('Location: services.php'); exit;
}

$search = clean($_GET['search'] ?? '');
$where  = ['1=1'];
$params = [];
if ($search) { $where[] = "(s.name_en LIKE ? OR s.category LIKE ? OR sp.name LIKE ?)"; $params=["%$search%","%$search%","%$search%"]; }
$whereStr = implode(' AND ', $where);

$services = $pdo->prepare(
    "SELECT s.*, sp.name AS provider_name FROM services s JOIN service_providers sp ON sp.id=s.provider_id WHERE $whereStr ORDER BY s.created_at DESC"
);
$services->execute($params);
$services = $services->fetchAll();

$editService = null;
$addMode = false;
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'add') $addMode = true;
    if ($_GET['action'] === 'edit' && isset($_GET['id'])) {
        $es = $pdo->prepare('SELECT * FROM services WHERE id=?');
        $es->execute([(int)$_GET['id']]);
        $editService = $es->fetch();
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header admin-header"><div class="container">
  <div class="page-header-inner">
    <div><h1><?= t('manage_services') ?></h1></div>
    <a href="?action=add" class="btn btn-primary"><?= t('add_service') ?></a>
  </div>
</div></div>

<div class="admin-nav"><div class="container"><div class="admin-nav-tabs">
  <a href="index.php" class="atab"><?= $lang === 'sw' ? 'Dashibodi' : 'Dashboard' ?></a>
  <a href="bookings.php" class="atab"><?= t('manage_bookings') ?></a>
  <a href="services.php" class="atab active"><?= t('manage_services') ?></a>
  <a href="resources.php" class="atab"><?= t('manage_resources') ?></a>
  <a href="users.php" class="atab"><?= t('manage_users') ?></a>
  <a href="providers.php" class="atab"><?= t('manage_providers') ?></a>
  <a href="reports.php" class="atab"><?= t('manage_reports') ?></a>
  <a href="feedback.php" class="atab"><?= t('send_feedback') ?></a>
</div></div></div>

<div class="container">
  <?php showFlash(); ?>
  <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

  <!-- Form Panel -->
  <?php if ($addMode || $editService): ?>
  <?php $s = $editService ?? []; ?>
  <div class="card mb-4">
    <div class="card-head">
      <h3><?= $editService ? ($lang === 'sw' ? 'Hariri Huduma' : 'Edit Service') : t('add_service') ?></h3>
      <a href="services.php" class="btn btn-sm btn-outline"><?= t('cancel') ?></a>
    </div>
    <div class="card-body">
      <form method="post" class="admin-form">
        <?= csrfField() ?>
        <?php if ($editService): ?><input type="hidden" name="service_id" value="<?= $editService['id'] ?>"><?php endif; ?>
        <div class="form-row">
          <div class="form-group">
            <label><?= t('service_name') ?> (English) *</label>
            <input type="text" name="name_en" value="<?= htmlspecialchars($s['name_en'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label><?= t('service_name') ?> (Kiswahili) *</label>
            <input type="text" name="name_sw" value="<?= htmlspecialchars($s['name_sw'] ?? '') ?>" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label><?= t('service_provider') ?> *</label>
            <select name="provider_id" required class="filter-select" style="width:100%">
              <option value=""><?= $lang === 'sw' ? 'Chagua mtoa huduma' : 'Select provider' ?></option>
              <?php foreach ($providers as $p): ?>
                <option value="<?= $p['id'] ?>" <?= ($s['provider_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label><?= t('service_category') ?></label>
            <input type="text" name="category" value="<?= htmlspecialchars($s['category'] ?? '') ?>" list="catList">
            <datalist id="catList"><option value="Facilities"><option value="Advisory"><option value="Legal"><option value="Training"><option value="Technology"><option value="Health"><option value="Equipment"></datalist>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label><?= $lang === 'sw' ? 'Maelezo (Kiingereza)' : 'Description (English)' ?></label>
            <textarea name="description_en" rows="3"><?= htmlspecialchars($s['description_en'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label><?= $lang === 'sw' ? 'Maelezo (Kiswahili)' : 'Description (Kiswahili)' ?></label>
            <textarea name="description_sw" rows="3"><?= htmlspecialchars($s['description_sw'] ?? '') ?></textarea>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label><?= t('service_cost') ?> (KES) *</label>
            <input type="number" name="cost" min="0" step="0.01" value="<?= $s['cost'] ?? 0 ?>" required>
          </div>
          <div class="form-group">
            <label><?= t('overdue_cost') ?> (KES/<?= t('per_day') ?>) *</label>
            <input type="number" name="overdue_cost" min="0" step="0.01" value="<?= $s['overdue_cost'] ?? 0 ?>" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label><?= t('service_location') ?> *</label>
            <input type="text" name="location" value="<?= htmlspecialchars($s['location'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label><?= t('service_duration') ?> (<?= t('days') ?>)</label>
            <input type="number" name="duration_days" min="1" value="<?= $s['duration_days'] ?? 1 ?>">
          </div>
        </div>
        <div class="form-group">
          <label><?= t('status') ?></label>
          <select name="status" class="filter-select" style="width:200px">
            <option value="active" <?= ($s['status'] ?? 'active') === 'active' ? 'selected' : '' ?>><?= $lang === 'sw' ? 'Inafanya Kazi' : 'Active' ?></option>
            <option value="inactive" <?= ($s['status'] ?? '') === 'inactive' ? 'selected' : '' ?>><?= $lang === 'sw' ? 'Haifanyi Kazi' : 'Inactive' ?></option>
          </select>
        </div>
        <button type="submit" name="save_service" class="btn btn-primary"><?= $editService ? t('save') : t('add_service') ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- Search + Table -->
  <form method="get" class="filter-bar mb-4">
    <div class="filter-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="<?= $lang === 'sw' ? 'Tafuta huduma...' : 'Search services...' ?>">
    </div>
    <button type="submit" class="btn btn-primary"><?= t('search') ?></button>
    <?php if ($search): ?><a href="services.php" class="btn btn-outline"><?= $lang === 'sw' ? 'Futa' : 'Clear' ?></a><?php endif; ?>
  </form>

  <div class="card">
    <div class="card-head"><h3><?= $lang === 'sw' ? 'Huduma Zote' : 'All Services' ?> (<?= count($services) ?>)</h3></div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table">
          <thead><tr>
            <th>#</th><th><?= $lang === 'sw' ? 'Huduma (EN)' : 'Service (EN)' ?></th><th><?= t('service_provider') ?></th>
            <th><?= t('service_category') ?></th><th><?= t('service_cost') ?></th><th><?= t('overdue_cost') ?></th>
            <th><?= t('service_location') ?></th><th><?= t('status') ?></th><th><?= t('actions') ?></th>
          </tr></thead>
          <tbody>
          <?php foreach ($services as $s): ?>
          <tr>
            <td><?= $s['id'] ?></td>
            <td><strong><?= htmlspecialchars($s['name_en']) ?></strong><div class="text-muted text-sm"><?= htmlspecialchars($s['name_sw']) ?></div></td>
            <td><?= htmlspecialchars($s['provider_name']) ?></td>
            <td><?= htmlspecialchars($s['category'] ?? '') ?></td>
            <td><?= formatMoney((float)$s['cost']) ?></td>
            <td><?= formatMoney((float)$s['overdue_cost']) ?>/<?= t('per_day') ?></td>
            <td><?= htmlspecialchars($s['location']) ?></td>
            <td><?= statusBadge($s['status']) ?></td>
            <td class="actions-cell">
              <a href="?action=edit&id=<?= $s['id'] ?>" class="btn btn-xs btn-outline"><?= t('edit') ?></a>
              <form method="post" class="inline-form" onsubmit="return confirm('<?= t('confirm_delete') ?>')">
                <?= csrfField() ?>
                <input type="hidden" name="service_id" value="<?= $s['id'] ?>">
                <button name="delete_service" class="btn btn-xs btn-danger"><?= t('delete') ?></button>
              </form>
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
