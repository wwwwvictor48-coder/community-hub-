<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
define('PAGE_TITLE', 'Manage Resources');

$pdo     = getDB();
$lang    = $_SESSION['lang'] ?? 'en';
$adminId = (int)$_SESSION['user_id'];
$errors  = [];

$providers = $pdo->query("SELECT * FROM service_providers WHERE status='active' ORDER BY name")->fetchAll();

// Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_resource']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $resId   = (int)($_POST['resource_id'] ?? 0);
    $provId  = (int)($_POST['provider_id'] ?? 0);
    $nameEn  = clean($_POST['name_en'] ?? '');
    $nameSw  = clean($_POST['name_sw'] ?? '');
    $descEn  = clean($_POST['description_en'] ?? '');
    $descSw  = clean($_POST['description_sw'] ?? '');
    $cat     = clean($_POST['category'] ?? '');
    $cpd     = (float)($_POST['cost_per_day'] ?? 0);
    $ocpd    = (float)($_POST['overdue_cost_per_day'] ?? 0);
    $loc     = clean($_POST['location'] ?? '');
    $totalQ  = max(1,(int)($_POST['total_quantity'] ?? 1));
    $availQ  = max(0,(int)($_POST['available_quantity'] ?? $totalQ));
    $status  = $_POST['status'] === 'available' ? 'available' : 'unavailable';

    if (!$nameEn || !$nameSw) $errors['name'] = $lang === 'sw' ? 'Majina yote mawili yanahitajika.' : 'Both names required.';
    if (!$provId)              $errors['provider'] = t('err_required');

    if (empty($errors)) {
        if ($resId) {
            $pdo->prepare("UPDATE resources SET provider_id=?,name_en=?,name_sw=?,description_en=?,description_sw=?,category=?,cost_per_day=?,overdue_cost_per_day=?,location=?,total_quantity=?,available_quantity=?,status=? WHERE id=?")
                ->execute([$provId,$nameEn,$nameSw,$descEn,$descSw,$cat,$cpd,$ocpd,$loc,$totalQ,$availQ,$status,$resId]);
            setFlash('success', $lang === 'sw' ? 'Rasilimali imesasishwa.' : 'Resource updated.');
        } else {
            $pdo->prepare("INSERT INTO resources (provider_id,name_en,name_sw,description_en,description_sw,category,cost_per_day,overdue_cost_per_day,location,total_quantity,available_quantity,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$provId,$nameEn,$nameSw,$descEn,$descSw,$cat,$cpd,$ocpd,$loc,$totalQ,$availQ,$status]);
            logActivity($adminId,'resource_added',"New resource: $nameEn");
            setFlash('success', t('resource_added'));
        }
        header('Location: resources.php'); exit;
    }
}

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_resource']) && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $resId = (int)$_POST['resource_id'];
    $pdo->prepare('DELETE FROM resources WHERE id=?')->execute([$resId]);
    logActivity($adminId,'resource_deleted',"Resource $resId deleted");
    setFlash('success', t('resource_deleted'));
    header('Location: resources.php'); exit;
}

$search = clean($_GET['search'] ?? '');
$where  = ['1=1'];
$params = [];
if ($search) { $where[] = "(r.name_en LIKE ? OR r.category LIKE ?)"; $params=["%$search%","%$search%"]; }
$whereStr = implode(' AND ', $where);

$resources = $pdo->prepare("SELECT r.*, sp.name AS provider_name FROM resources r JOIN service_providers sp ON sp.id=r.provider_id WHERE $whereStr ORDER BY r.created_at DESC");
$resources->execute($params);
$resources = $resources->fetchAll();

$editResource = null;
$addMode = false;
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'add') $addMode = true;
    if ($_GET['action'] === 'edit' && isset($_GET['id'])) {
        $er = $pdo->prepare('SELECT * FROM resources WHERE id=?');
        $er->execute([(int)$_GET['id']]);
        $editResource = $er->fetch();
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header admin-header"><div class="container">
  <div class="page-header-inner">
    <div><h1><?= t('manage_resources') ?></h1></div>
    <a href="?action=add" class="btn btn-primary"><?= t('add_resource') ?></a>
  </div>
</div></div>

<div class="admin-nav"><div class="container"><div class="admin-nav-tabs">
  <a href="index.php" class="atab"><?= $lang === 'sw' ? 'Dashibodi' : 'Dashboard' ?></a>
  <a href="bookings.php" class="atab"><?= t('manage_bookings') ?></a>
  <a href="services.php" class="atab"><?= t('manage_services') ?></a>
  <a href="resources.php" class="atab active"><?= t('manage_resources') ?></a>
  <a href="users.php" class="atab"><?= t('manage_users') ?></a>
  <a href="providers.php" class="atab"><?= t('manage_providers') ?></a>
  <a href="reports.php" class="atab"><?= t('manage_reports') ?></a>
  <a href="feedback.php" class="atab"><?= t('send_feedback') ?></a>
</div></div></div>

<div class="container">
  <?php showFlash(); ?>
  <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

  <?php if ($addMode || $editResource): ?>
  <?php $r = $editResource ?? []; ?>
  <div class="card mb-4">
    <div class="card-head">
      <h3><?= $editResource ? ($lang === 'sw' ? 'Hariri Rasilimali' : 'Edit Resource') : t('add_resource') ?></h3>
      <a href="resources.php" class="btn btn-sm btn-outline"><?= t('cancel') ?></a>
    </div>
    <div class="card-body">
      <form method="post" class="admin-form">
        <?= csrfField() ?>
        <?php if ($editResource): ?><input type="hidden" name="resource_id" value="<?= $editResource['id'] ?>"><?php endif; ?>
        <div class="form-row">
          <div class="form-group"><label><?= t('resource_name') ?> (English) *</label><input type="text" name="name_en" value="<?= htmlspecialchars($r['name_en'] ?? '') ?>" required></div>
          <div class="form-group"><label><?= t('resource_name') ?> (Kiswahili) *</label><input type="text" name="name_sw" value="<?= htmlspecialchars($r['name_sw'] ?? '') ?>" required></div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label><?= t('resource_provider') ?> *</label>
            <select name="provider_id" required class="filter-select" style="width:100%">
              <option value=""><?= $lang === 'sw' ? 'Chagua mtoa' : 'Select provider' ?></option>
              <?php foreach ($providers as $p): ?>
                <option value="<?= $p['id'] ?>" <?= ($r['provider_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label><?= t('resource_category') ?></label><input type="text" name="category" value="<?= htmlspecialchars($r['category'] ?? '') ?>" list="catList2"><datalist id="catList2"><option value="Equipment"><option value="Technology"><option value="Furniture"><option value="Transport"></datalist></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label><?= $lang === 'sw' ? 'Maelezo (EN)' : 'Description (EN)' ?></label><textarea name="description_en" rows="3"><?= htmlspecialchars($r['description_en'] ?? '') ?></textarea></div>
          <div class="form-group"><label><?= $lang === 'sw' ? 'Maelezo (SW)' : 'Description (SW)' ?></label><textarea name="description_sw" rows="3"><?= htmlspecialchars($r['description_sw'] ?? '') ?></textarea></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label><?= t('cost_per_day') ?> (KES) *</label><input type="number" name="cost_per_day" min="0" step="0.01" value="<?= $r['cost_per_day'] ?? 0 ?>" required></div>
          <div class="form-group"><label><?= t('overdue_cost_day') ?> (KES) *</label><input type="number" name="overdue_cost_per_day" min="0" step="0.01" value="<?= $r['overdue_cost_per_day'] ?? 0 ?>" required></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label><?= t('resource_location') ?> *</label><input type="text" name="location" value="<?= htmlspecialchars($r['location'] ?? '') ?>" required></div>
          <div class="form-group"><label><?= t('total_qty') ?></label><input type="number" name="total_quantity" min="1" value="<?= $r['total_quantity'] ?? 1 ?>"></div>
          <div class="form-group"><label><?= t('available_qty') ?></label><input type="number" name="available_quantity" min="0" value="<?= $r['available_quantity'] ?? 1 ?>"></div>
        </div>
        <div class="form-group">
          <label><?= t('status') ?></label>
          <select name="status" class="filter-select" style="width:200px">
            <option value="available" <?= ($r['status'] ?? 'available') === 'available' ? 'selected' : '' ?>><?= $lang === 'sw' ? 'Inapatikana' : 'Available' ?></option>
            <option value="unavailable" <?= ($r['status'] ?? '') === 'unavailable' ? 'selected' : '' ?>><?= $lang === 'sw' ? 'Haipatikani' : 'Unavailable' ?></option>
          </select>
        </div>
        <button type="submit" name="save_resource" class="btn btn-primary"><?= $editResource ? t('save') : t('add_resource') ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <form method="get" class="filter-bar mb-4">
    <div class="filter-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="<?= $lang === 'sw' ? 'Tafuta rasilimali...' : 'Search resources...' ?>">
    </div>
    <button type="submit" class="btn btn-primary"><?= t('search') ?></button>
    <?php if ($search): ?><a href="resources.php" class="btn btn-outline"><?= $lang === 'sw' ? 'Futa' : 'Clear' ?></a><?php endif; ?>
  </form>

  <div class="card">
    <div class="card-head"><h3><?= $lang === 'sw' ? 'Rasilimali Zote' : 'All Resources' ?> (<?= count($resources) ?>)</h3></div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table">
          <thead><tr>
            <th>#</th><th><?= t('resource_name') ?></th><th><?= t('resource_provider') ?></th>
            <th><?= t('cost_per_day') ?></th><th><?= t('overdue_cost_day') ?></th>
            <th><?= t('available_qty') ?>/<?= t('total_qty') ?></th><th><?= t('status') ?></th><th><?= t('actions') ?></th>
          </tr></thead>
          <tbody>
          <?php foreach ($resources as $r): ?>
          <tr>
            <td><?= $r['id'] ?></td>
            <td><strong><?= htmlspecialchars($r['name_en']) ?></strong><div class="text-muted text-sm"><?= htmlspecialchars($r['name_sw']) ?></div></td>
            <td><?= htmlspecialchars($r['provider_name']) ?></td>
            <td><?= formatMoney((float)$r['cost_per_day']) ?></td>
            <td><?= formatMoney((float)$r['overdue_cost_per_day']) ?></td>
            <td><?= $r['available_quantity'] ?>/<?= $r['total_quantity'] ?></td>
            <td><?= statusBadge($r['status']) ?></td>
            <td class="actions-cell">
              <a href="?action=edit&id=<?= $r['id'] ?>" class="btn btn-xs btn-outline"><?= t('edit') ?></a>
              <form method="post" class="inline-form" onsubmit="return confirm('<?= t('confirm_delete') ?>')">
                <?= csrfField() ?>
                <input type="hidden" name="resource_id" value="<?= $r['id'] ?>">
                <button name="delete_resource" class="btn btn-xs btn-danger"><?= t('delete') ?></button>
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
