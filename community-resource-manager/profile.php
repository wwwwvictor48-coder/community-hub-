<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
define('PAGE_TITLE', 'Profile');

$pdo    = getDB();
$userId = (int)$_SESSION['user_id'];
$lang   = $_SESSION['lang'] ?? 'en';

$user = $pdo->prepare('SELECT * FROM users WHERE id=?');
$user->execute([$userId]);
$user = $user->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } elseif (isset($_POST['update_profile'])) {
        $fullName  = clean($_POST['full_name'] ?? '');
        $phone     = clean($_POST['phone'] ?? '');
        $natId     = clean($_POST['national_id'] ?? '');

        if (strlen($fullName) < 3) $errors['full_name'] = t('err_required');
        if (!validatePhone($phone))  $errors['phone']    = t('err_phone_invalid');

        if (empty($errors)) {
            $pdo->prepare('UPDATE users SET full_name=?, phone=?, national_id=?, updated_at=NOW() WHERE id=?')
                ->execute([$fullName, $phone, $natId, $userId]);
            $_SESSION['full_name'] = $fullName;
            logActivity($userId, 'profile_updated', 'Profile updated');
            setFlash('success', t('success_profile'));
            header('Location: profile.php'); exit;
        }
    } elseif (isset($_POST['change_password'])) {
        $old  = $_POST['old_password'] ?? '';
        $new  = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_new'] ?? '';

        if (!password_verify($old, $user['password'])) $errors['old_password'] = t('err_old_password');
        if (!validatePassword($new)) $errors['new_password'] = t('err_password_weak');
        if ($new !== $conf)          $errors['confirm_new']  = t('err_password_match');

        if (empty($errors)) {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost'=>12]);
            $pdo->prepare('UPDATE users SET password=?, updated_at=NOW() WHERE id=?')->execute([$hash, $userId]);
            logActivity($userId, 'password_changed', 'Password changed');
            setFlash('success', $lang === 'sw' ? 'Nenosiri limebadilishwa kwa mafanikio.' : 'Password changed successfully.');
            header('Location: profile.php'); exit;
        }
    }
    // Re-fetch user after possible update
    $u2 = $pdo->prepare('SELECT * FROM users WHERE id=?');
    $u2->execute([$userId]);
    $user = $u2->fetch();
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><?= t('profile') ?></h1>
    <p class="page-subtitle"><?= $lang === 'sw' ? 'Simamia taarifa za akaunti yako' : 'Manage your account information' ?></p>
  </div>
</div>

<div class="container profile-layout">
  <?php showFlash(); ?>
  <?php if (!empty($errors['general'])): ?><div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div><?php endif; ?>

  <div class="profile-left">
    <div class="card profile-card">
      <div class="profile-avatar">
        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
      </div>
      <h2><?= htmlspecialchars($user['full_name']) ?></h2>
      <p class="profile-role"><?= $user['role'] === 'admin' ? ($lang === 'sw' ? 'Msimamizi' : 'Administrator') : ($lang === 'sw' ? 'Mteja' : 'Client') ?></p>
      <p class="profile-email"><?= htmlspecialchars($user['email']) ?></p>
      <div class="profile-status"><?= statusBadge($user['status']) ?></div>
      <div class="profile-joined"><?= $lang === 'sw' ? 'Alijiunga: ' : 'Member since: ' ?><?= formatDate($user['created_at']) ?></div>
    </div>
  </div>

  <div class="profile-right">
    <!-- Update Profile -->
    <div class="card mb-4">
      <div class="card-head"><h3><?= $lang === 'sw' ? 'Sasisha Taarifa' : 'Update Profile' ?></h3></div>
      <div class="card-body">
        <form method="post">
          <?= csrfField() ?>
          <div class="form-row">
            <div class="form-group <?= !empty($errors['full_name']) ? 'has-error' : '' ?>">
              <label><?= t('full_name') ?></label>
              <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
              <?php if (!empty($errors['full_name'])): ?><span class="field-error"><?= $errors['full_name'] ?></span><?php endif; ?>
            </div>
            <div class="form-group <?= !empty($errors['phone']) ? 'has-error' : '' ?>">
              <label><?= t('phone') ?></label>
              <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required>
              <?php if (!empty($errors['phone'])): ?><span class="field-error"><?= $errors['phone'] ?></span><?php endif; ?>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label><?= t('email') ?></label>
              <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled class="input-disabled">
              <small><?= $lang === 'sw' ? 'Barua pepe haiwezi kubadilishwa. Wasiliana na msimamizi.' : 'Email cannot be changed. Contact admin to update.' ?></small>
            </div>
            <div class="form-group">
              <label><?= t('national_id') ?></label>
              <input type="text" name="national_id" value="<?= htmlspecialchars($user['national_id'] ?? '') ?>">
            </div>
          </div>
          <button type="submit" name="update_profile" class="btn btn-primary"><?= t('save') ?></button>
        </form>
      </div>
    </div>

    <!-- Change Password -->
    <div class="card mb-4">
      <div class="card-head"><h3><?= $lang === 'sw' ? 'Badilisha Nenosiri' : 'Change Password' ?></h3></div>
      <div class="card-body">
        <form method="post">
          <?= csrfField() ?>
          <div class="form-group <?= !empty($errors['old_password']) ? 'has-error' : '' ?>">
            <label><?= $lang === 'sw' ? 'Nenosiri la Sasa' : 'Current Password' ?></label>
            <input type="password" name="old_password" required>
            <?php if (!empty($errors['old_password'])): ?><span class="field-error"><?= $errors['old_password'] ?></span><?php endif; ?>
          </div>
          <div class="form-row">
            <div class="form-group <?= !empty($errors['new_password']) ? 'has-error' : '' ?>">
              <label><?= $lang === 'sw' ? 'Nenosiri Jipya' : 'New Password' ?></label>
              <input type="password" name="new_password" required>
              <?php if (!empty($errors['new_password'])): ?><span class="field-error"><?= $errors['new_password'] ?></span><?php endif; ?>
            </div>
            <div class="form-group <?= !empty($errors['confirm_new']) ? 'has-error' : '' ?>">
              <label><?= $lang === 'sw' ? 'Thibitisha Nenosiri Jipya' : 'Confirm New Password' ?></label>
              <input type="password" name="confirm_new" required>
              <?php if (!empty($errors['confirm_new'])): ?><span class="field-error"><?= $errors['confirm_new'] ?></span><?php endif; ?>
            </div>
          </div>
          <p class="pwd-hint"><?= $lang === 'sw' ? 'Lazima liwe na herufi kubwa, ndogo, nambari na alama.' : 'Must contain uppercase, lowercase, number and special character.' ?></p>
          <button type="submit" name="change_password" class="btn btn-outline"><?= $lang === 'sw' ? 'Badilisha Nenosiri' : 'Change Password' ?></button>
        </form>
      </div>
    </div>

    <!-- Language preference -->
    <div class="card">
      <div class="card-head"><h3><?= t('language') ?></h3></div>
      <div class="card-body">
        <form method="post" action="<?= BASE_URL ?>lang.php" class="lang-pref-form">
          <?= csrfField() ?>
          <div class="lang-options">
            <label class="lang-option <?= $lang === 'en' ? 'selected' : '' ?>">
              <input type="radio" name="lang" value="en" <?= $lang === 'en' ? 'checked' : '' ?>> 🇬🇧 English
            </label>
            <label class="lang-option <?= $lang === 'sw' ? 'selected' : '' ?>">
              <input type="radio" name="lang" value="sw" <?= $lang === 'sw' ? 'checked' : '' ?>> 🇰🇪 Kiswahili
            </label>
          </div>
          <button type="submit" class="btn btn-outline mt-3"><?= t('save') ?></button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
