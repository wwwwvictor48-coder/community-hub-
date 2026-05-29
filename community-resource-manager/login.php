<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) { header('Location: ' . BASE_URL . 'dashboard.php'); exit; }

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid request. Please try again.';
    } else {
        $email    = clean($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email))    $errors['email']    = t('err_required');
        elseif (!validateEmail($email)) $errors['email'] = t('err_email_invalid');
        if (empty($password)) $errors['password'] = t('err_required');

        if (empty($errors)) {
            $pdo  = getDB();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $errors['general'] = t('err_login_invalid');
                logActivity(null, 'login_failed', "Attempt for: {$email}");
            } elseif ($user['status'] === 'suspended') {
                $errors['general'] = t('err_account_suspended');
            } else {
                loginUser($user);
                logActivity($user['id'], 'login_success', "User logged in");
                setFlash('success', t('success_login'));
                $redirect = $_SESSION['redirect_after_login'] ?? BASE_URL . ($user['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
                unset($_SESSION['redirect_after_login']);
                header('Location: ' . $redirect); exit;
            }
        }
    }
}

define('PAGE_TITLE', t('login'));
$lang = $_SESSION['lang'] ?? 'en';
require_once __DIR__ . '/includes/functions.php';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('login') ?> | <?= t('site_name') ?></title>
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
        <h1><?= $lang === 'sw' ? 'Karibu Tena' : 'Welcome Back' ?></h1>
        <p><?= t('tagline') ?></p>
      </div>
      <div class="auth-features">
        <?php
        $features = $lang === 'sw' ? [
            ['Pata huduma za jumuiya yako kwa urahisi','Huduma'],
            ['Hifadhi rasilimali kwa tarehe unazotaka','Rasilimali'],
            ['Fuatilia malipo na miadi yako','Malipo'],
        ] : [
            ['Browse and access community services easily','Services'],
            ['Reserve resources on your preferred dates','Resources'],
            ['Track payments and your booking history','Payments'],
        ];
        foreach ($features as [$desc, $label]):
        ?>
        <div class="auth-feature">
          <div class="auth-feature-dot"></div>
          <div>
            <strong><?= $label ?></strong>
            <p><?= $desc ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="auth-right">
    <div class="auth-form-wrap">
      <div class="auth-form-header">
        <!-- Language toggle -->
        <form method="post" action="<?= BASE_URL ?>lang.php" class="lang-form-inline">
          <?= csrfField() ?>
          <button type="submit" name="lang" value="<?= $lang === 'en' ? 'sw' : 'en' ?>" class="lang-btn-sm">
            <?= $lang === 'en' ? '🇰🇪 Kiswahili' : '🇬🇧 English' ?>
          </button>
        </form>
      </div>

      <h2><?= t('welcome_back') ?></h2>
      <p class="auth-subtitle"><?= t('login_subtitle') ?></p>

      <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
      <?php endif; ?>

      <?php $flash = getFlash(); if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>"><?= htmlspecialchars($flash['message']) ?></div>
      <?php endif; ?>

      <form method="post" action="" novalidate class="auth-form" id="loginForm">
        <?= csrfField() ?>

        <div class="form-group <?= !empty($errors['email']) ? 'has-error' : '' ?>">
          <label for="email"><?= t('email') ?></label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>"
                   placeholder="your@email.com" autocomplete="email" required>
          </div>
          <?php if (!empty($errors['email'])): ?><span class="field-error"><?= $errors['email'] ?></span><?php endif; ?>
        </div>

        <div class="form-group <?= !empty($errors['password']) ? 'has-error' : '' ?>">
          <label for="password"><?= t('password') ?></label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
            <button type="button" class="pwd-toggle" onclick="togglePwd('password')" aria-label="Show password">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <?php if (!empty($errors['password'])): ?><span class="field-error"><?= $errors['password'] ?></span><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg"><?= t('login_btn') ?></button>
      </form>

      <p class="auth-switch"><?= t('no_account') ?> <a href="<?= BASE_URL ?>register.php"><?= t('register') ?></a></p>

      <div class="auth-demo-hint">
        <strong><?= $lang === 'sw' ? 'Akaunti za Demo:' : 'Demo Accounts:' ?></strong><br>
        <?= $lang === 'sw' ? 'Msimamizi:' : 'Admin:' ?> admin@crm.local | Client: amina@example.com<br>
        <?= $lang === 'sw' ? 'Nenosiri:' : 'Password:' ?> <code>secret</code> <?= $lang === 'sw' ? '(zinahitaji kusasishwa kwenye db.php na database)' : '(update password hash in DB)' ?>
      </div>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>js/main.js"></script>
</body>
</html>
