<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) { header('Location: ' . BASE_URL . 'dashboard.php'); exit; }

$errors = [];
$vals   = ['full_name'=>'','email'=>'','phone'=>'','national_id'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request.';
    } else {
        $vals['full_name']  = clean($_POST['full_name'] ?? '');
        $vals['email']      = clean($_POST['email'] ?? '');
        $vals['phone']      = clean($_POST['phone'] ?? '');
        $vals['national_id']= clean($_POST['national_id'] ?? '');
        $password           = $_POST['password'] ?? '';
        $confirm            = $_POST['confirm_password'] ?? '';

        if (strlen($vals['full_name']) < 3) $errors['full_name'] = t('err_required');
        if (!validateEmail($vals['email']))  $errors['email']     = t('err_email_invalid');
        if (!validatePhone($vals['phone']))  $errors['phone']     = t('err_phone_invalid');
        if (!validatePassword($password))    $errors['password']  = t('err_password_weak');
        if ($password !== $confirm)          $errors['confirm_password'] = t('err_password_match');

        if (empty($errors)) {
            $pdo  = getDB();
            $chk  = $pdo->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
            $chk->execute([$vals['email']]);
            if ($chk->fetch()) {
                $errors['email'] = t('err_email_taken');
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]);
                $lang = $_SESSION['lang'] ?? 'en';
                $ins  = $pdo->prepare(
                    'INSERT INTO users (full_name,email,password,phone,national_id,role,language,status)
                     VALUES (?,?,?,?,?,?,?,?)'
                );
                $ins->execute([$vals['full_name'],$vals['email'],$hash,$vals['phone'],
                               $vals['national_id'],'client',$lang,'active']);
                $newId = (int)$pdo->lastInsertId();
                logActivity($newId, 'register', 'New client registered: '.$vals['email']);

                // Welcome notification
                createNotification($newId,'welcome',
                    'Welcome to Community Resource Manager! Start exploring services and resources.',
                    'Karibu kwenye Mfumo wa Rasilimali za Jamii! Anza kuchunguza huduma na rasilimali.',
                    null
                );

                setFlash('success', t('success_register'));
                header('Location: ' . BASE_URL . 'login.php'); exit;
            }
        }
    }
}

$lang = $_SESSION['lang'] ?? 'en';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('register') ?> | <?= t('site_name') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
</head>
<body class="auth-body lang-<?= $lang ?>">

<div class="auth-container">
  <div class="auth-left">
    <div class="auth-left-inner">
      <a href="<?= BASE_URL ?>" class="auth-logo">
        <svg viewBox="0 0 40 40" fill="none" width="48" height="48">
          <circle cx="20" cy="20" r="20" fill="white" opacity="0.2"/>
          <path d="M10 28 Q20 8 30 28" stroke="white" stroke-width="3" fill="none"/>
          <circle cx="20" cy="15" r="5" fill="white" opacity="0.9"/>
          <line x1="10" y1="28" x2="30" y2="28" stroke="white" stroke-width="2.5"/>
        </svg>
        <span><?= t('site_name') ?></span>
      </a>
      <div class="auth-hero">
        <h1><?= $lang === 'sw' ? 'Jiunge Nasi' : 'Join Our Community' ?></h1>
        <p><?= t('register_subtitle') ?></p>
      </div>
    </div>
  </div>

  <div class="auth-right">
    <div class="auth-form-wrap">
      <div class="auth-form-header">
        <form method="post" action="<?= BASE_URL ?>lang.php" class="lang-form-inline">
          <?= csrfField() ?>
          <button type="submit" name="lang" value="<?= $lang === 'en' ? 'sw' : 'en' ?>" class="lang-btn-sm">
            <?= $lang === 'en' ? '🇰🇪 Kiswahili' : '🇬🇧 English' ?>
          </button>
        </form>
      </div>

      <h2><?= t('register_title') ?></h2>
      <p class="auth-subtitle"><?= t('register_subtitle') ?></p>

      <?php if (!empty($errors['general'])): ?><div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div><?php endif; ?>

      <form method="post" action="" novalidate class="auth-form" id="regForm">
        <?= csrfField() ?>

        <div class="form-row">
          <div class="form-group <?= !empty($errors['full_name']) ? 'has-error' : '' ?>">
            <label><?= t('full_name') ?></label>
            <div class="input-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              <input type="text" name="full_name" value="<?= htmlspecialchars($vals['full_name']) ?>" placeholder="<?= $lang === 'sw' ? 'Jina lako kamili' : 'Your full name' ?>" required>
            </div>
            <?php if (!empty($errors['full_name'])): ?><span class="field-error"><?= $errors['full_name'] ?></span><?php endif; ?>
          </div>

          <div class="form-group <?= !empty($errors['phone']) ? 'has-error' : '' ?>">
            <label><?= t('phone') ?></label>
            <div class="input-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L7.91 8.6a16 16 0 0 0 6 6l.94-.94a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
              <input type="tel" name="phone" value="<?= htmlspecialchars($vals['phone']) ?>" placeholder="0712 345 678" required>
            </div>
            <?php if (!empty($errors['phone'])): ?><span class="field-error"><?= $errors['phone'] ?></span><?php endif; ?>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group <?= !empty($errors['email']) ? 'has-error' : '' ?>">
            <label><?= t('email') ?></label>
            <div class="input-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              <input type="email" name="email" value="<?= htmlspecialchars($vals['email']) ?>" placeholder="you@email.com" required>
            </div>
            <?php if (!empty($errors['email'])): ?><span class="field-error"><?= $errors['email'] ?></span><?php endif; ?>
          </div>

          <div class="form-group">
            <label><?= t('national_id') ?></label>
            <div class="input-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="9" x2="17" y2="9"/><line x1="7" y1="13" x2="14" y2="13"/></svg>
              <input type="text" name="national_id" value="<?= htmlspecialchars($vals['national_id']) ?>" placeholder="ID / Passport No.">
            </div>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group <?= !empty($errors['password']) ? 'has-error' : '' ?>">
            <label><?= t('password') ?></label>
            <div class="input-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input type="password" name="password" id="regPwd" placeholder="Min 8 chars" required>
              <button type="button" class="pwd-toggle" onclick="togglePwd('regPwd')" aria-label="Show">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <?php if (!empty($errors['password'])): ?><span class="field-error"><?= $errors['password'] ?></span><?php endif; ?>
            <div class="pwd-strength" id="pwdStrength"><div class="pwd-bar"></div></div>
          </div>

          <div class="form-group <?= !empty($errors['confirm_password']) ? 'has-error' : '' ?>">
            <label><?= t('confirm_password') ?></label>
            <div class="input-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input type="password" name="confirm_password" id="confPwd" placeholder="Repeat password" required>
            </div>
            <?php if (!empty($errors['confirm_password'])): ?><span class="field-error"><?= $errors['confirm_password'] ?></span><?php endif; ?>
          </div>
        </div>

        <p class="pwd-hint"><?= $lang === 'sw' ? 'Nenosiri lazima liwe na herufi kubwa, ndogo, nambari na alama (mfano: Admin@123)' : 'Password must contain uppercase, lowercase, a number and special character (e.g. Admin@123)' ?></p>

        <button type="submit" class="btn btn-primary btn-block btn-lg"><?= t('register_btn') ?></button>
      </form>

      <p class="auth-switch"><?= t('have_account') ?> <a href="<?= BASE_URL ?>login.php"><?= t('login') ?></a></p>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>js/main.js"></script>
</body>
</html>
