<?php
/**
 * Common HTML Head & Opening Tags
 * Community Resource Manager System
 */
if (!defined('PAGE_TITLE')) define('PAGE_TITLE', 'Community Resource Manager');
$lang = $_SESSION['lang'] ?? 'en';
$isAdmin = isAdmin();
$unread  = isLoggedIn() ? countUnreadNotifications((int)$_SESSION['user_id']) : 0;
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Community Resource Manager — connecting communities with services and resources">
<title><?= htmlspecialchars(PAGE_TITLE) ?> | <?= t('site_name') ?></title>
<link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>assets/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
</head>
<body class="lang-<?= $lang ?>">

<!-- Skip to content -->
<a href="#main-content" class="skip-link"><?= $lang === 'sw' ? 'Ruka hadi maudhui' : 'Skip to content' ?></a>

<!-- Top bar -->
<div class="topbar">
  <div class="topbar-inner container">
    <span class="topbar-brand">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
      <?= t('site_name') ?>
    </span>
    <div class="topbar-actions">
      <!-- Language Switcher -->
      <form method="post" action="<?= BASE_URL ?>lang.php" class="lang-form">
        <?= csrfField() ?>
        <button type="submit" name="lang" value="<?= $lang === 'en' ? 'sw' : 'en' ?>" class="lang-btn" title="<?= $lang === 'en' ? 'Badili kwenda Kiswahili' : 'Switch to English' ?>">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2z"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/></svg>
          <?= $lang === 'en' ? 'Kiswahili' : 'English' ?>
        </button>
      </form>
      <?php if (!isLoggedIn()): ?>
        <a href="<?= BASE_URL ?>login.php" class="btn btn-sm btn-ghost"><?= t('login') ?></a>
        <a href="<?= BASE_URL ?>register.php" class="btn btn-sm btn-primary"><?= t('register') ?></a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Main Navigation -->
<nav class="navbar" role="navigation" aria-label="Main navigation">
  <div class="navbar-inner container">
    <a href="<?= BASE_URL ?>" class="navbar-logo">
      <svg class="logo-icon" viewBox="0 0 40 40" fill="none">
        <circle cx="20" cy="20" r="20" fill="var(--primary)"/>
        <path d="M10 28 Q20 8 30 28" stroke="white" stroke-width="3" fill="none"/>
        <circle cx="20" cy="15" r="5" fill="white" opacity="0.9"/>
        <line x1="10" y1="28" x2="30" y2="28" stroke="white" stroke-width="2.5"/>
      </svg>
      <span class="logo-text"><?= $lang === 'sw' ? 'Rasilimali za Jamii' : 'CRM System' ?></span>
    </a>

    <button class="nav-toggle" aria-label="Toggle menu" onclick="document.querySelector('.nav-menu').classList.toggle('open')">
      <span></span><span></span><span></span>
    </button>

    <ul class="nav-menu" role="menubar">
      <li><a href="<?= BASE_URL ?>" class="nav-link"><?= t('home') ?></a></li>
      <li><a href="<?= BASE_URL ?>services.php" class="nav-link"><?= t('services') ?></a></li>
      <li><a href="<?= BASE_URL ?>resources.php" class="nav-link"><?= t('resources') ?></a></li>

      <?php if (isLoggedIn()): ?>
        <li><a href="<?= BASE_URL ?>dashboard.php" class="nav-link"><?= t('dashboard') ?></a></li>
        <li><a href="<?= BASE_URL ?>my-bookings.php" class="nav-link"><?= t('my_bookings') ?></a></li>
        <li><a href="<?= BASE_URL ?>payments.php" class="nav-link"><?= t('payments') ?></a></li>

        <li class="nav-dropdown">
          <button class="nav-link nav-dropdown-toggle" aria-expanded="false">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
            <?= sanitize($_SESSION['full_name']) ?>
            <?php if ($unread > 0): ?>
              <span class="badge-dot"><?= $unread ?></span>
            <?php endif; ?>
          </button>
          <ul class="dropdown-menu">
            <li><a href="<?= BASE_URL ?>notifications.php" class="dropdown-item">
              <?= t('notifications') ?>
              <?php if ($unread > 0): ?><span class="badge badge-danger ml-1"><?= $unread ?></span><?php endif; ?>
            </a></li>
            <li><a href="<?= BASE_URL ?>profile.php" class="dropdown-item"><?= t('profile') ?></a></li>
            <?php if ($isAdmin): ?>
              <li class="dropdown-divider"></li>
              <li><a href="<?= BASE_URL ?>admin/index.php" class="dropdown-item admin-link">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1L3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5L12 1z"/></svg>
                <?= t('admin_panel') ?>
              </a></li>
            <?php endif; ?>
            <li class="dropdown-divider"></li>
            <li><a href="<?= BASE_URL ?>logout.php" class="dropdown-item text-danger"><?= t('logout') ?></a></li>
          </ul>
        </li>
      <?php endif; ?>
    </ul>
  </div>
</nav>

<main id="main-content" class="main-content">
