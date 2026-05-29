</main><!-- /main-content -->

<footer class="site-footer">
  <div class="footer-top container">
    <div class="footer-brand">
      <div class="footer-logo">
        <svg class="logo-icon" viewBox="0 0 40 40" fill="none">
          <circle cx="20" cy="20" r="20" fill="var(--primary)"/>
          <path d="M10 28 Q20 8 30 28" stroke="white" stroke-width="3" fill="none"/>
          <circle cx="20" cy="15" r="5" fill="white" opacity="0.9"/>
          <line x1="10" y1="28" x2="30" y2="28" stroke="white" stroke-width="2.5"/>
        </svg>
        <span><?= t('site_name') ?></span>
      </div>
      <p class="footer-tagline"><?= t('footer_tagline') ?></p>
    </div>
    <div class="footer-links">
      <div class="footer-col">
        <h4><?= $lang === 'sw' ? 'Huduma' : 'Services' ?></h4>
        <ul>
          <li><a href="<?= BASE_URL ?>services.php"><?= t('services') ?></a></li>
          <li><a href="<?= BASE_URL ?>resources.php"><?= t('resources') ?></a></li>
          <?php if (isLoggedIn()): ?>
          <li><a href="<?= BASE_URL ?>my-bookings.php"><?= t('my_bookings') ?></a></li>
          <li><a href="<?= BASE_URL ?>payments.php"><?= t('payments') ?></a></li>
          <?php endif; ?>
        </ul>
      </div>
      <div class="footer-col">
        <h4><?= $lang === 'sw' ? 'Akaunti' : 'Account' ?></h4>
        <ul>
          <?php if (isLoggedIn()): ?>
          <li><a href="<?= BASE_URL ?>dashboard.php"><?= t('dashboard') ?></a></li>
          <li><a href="<?= BASE_URL ?>profile.php"><?= t('profile') ?></a></li>
          <li><a href="<?= BASE_URL ?>logout.php"><?= t('logout') ?></a></li>
          <?php else: ?>
          <li><a href="<?= BASE_URL ?>login.php"><?= t('login') ?></a></li>
          <li><a href="<?= BASE_URL ?>register.php"><?= t('register') ?></a></li>
          <?php endif; ?>
        </ul>
      </div>
      <div class="footer-col">
        <h4><?= t('contact_us') ?></h4>
        <ul class="footer-contact">
          <li>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
           community_hub@gmail.com
          </li>
          <li>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.6a16 16 0 0 0 6 6l.94-.94a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            +254 796755593
          </li>
          <li>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            Nairobi, Kenya
          </li>
        </ul>
      </div>
    </div>
  </div>
  <div class="footer-bottom container">
    <p><?= t('footer_copy') ?></p>
    <div class="footer-legal">
      <a href="#"><?= t('terms') ?></a>
      <a href="#"><?= t('privacy') ?></a>
    </div>
  </div>
</footer>

<script src="<?= BASE_URL ?>js/main.js"></script>
</body>
</html>
