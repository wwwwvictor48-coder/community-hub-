/**
 * Community Resource Manager — main.js
 */
'use strict';

// ── Dropdown menus ────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {

  // Nav dropdown toggle
  document.querySelectorAll('.nav-dropdown-toggle').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var expanded = this.getAttribute('aria-expanded') === 'true';
      // Close all
      document.querySelectorAll('.nav-dropdown-toggle').forEach(function (b) {
        b.setAttribute('aria-expanded', 'false');
        b.closest('.nav-dropdown')?.classList.remove('open');
      });
      if (!expanded) {
        this.setAttribute('aria-expanded', 'true');
        this.closest('.nav-dropdown')?.classList.add('open');
      }
    });
  });

  document.addEventListener('click', function () {
    document.querySelectorAll('.nav-dropdown.open').forEach(function (d) {
      d.classList.remove('open');
    });
  });

  // ── Password strength meter ────────────────────────────────────────────────
  var pwdInput = document.getElementById('regPwd');
  if (pwdInput) {
    pwdInput.addEventListener('input', function () {
      var val = this.value;
      var strength = 0;
      if (val.length >= 8) strength++;
      if (/[A-Z]/.test(val)) strength++;
      if (/[0-9]/.test(val)) strength++;
      if (/[\W_]/.test(val)) strength++;
      var bar = document.querySelector('#pwdStrength .pwd-bar');
      if (bar) {
        bar.style.width = (strength * 25) + '%';
        bar.className = 'pwd-bar ' + ['', 'weak', 'fair', 'good', 'strong'][strength];
      }
    });
  }

  // ── Auto-dismiss alerts ────────────────────────────────────────────────────
  document.querySelectorAll('.alert').forEach(function (alert) {
    setTimeout(function () {
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-8px)';
      setTimeout(function () { alert.remove(); }, 400);
    }, 5000);
  });

  // ── Scroll-reveal animations ───────────────────────────────────────────────
  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });

    document.querySelectorAll('.card, .step-card, .stat-item, .hero-card').forEach(function (el) {
      el.classList.add('reveal');
      observer.observe(el);
    });
  }

  // ── Mobile nav close on link click ────────────────────────────────────────
  document.querySelectorAll('.nav-menu .nav-link').forEach(function (link) {
    link.addEventListener('click', function () {
      document.querySelector('.nav-menu')?.classList.remove('open');
    });
  });

  // ── Table row clickable ────────────────────────────────────────────────────
  document.querySelectorAll('tr[data-href]').forEach(function (row) {
    row.style.cursor = 'pointer';
    row.addEventListener('click', function () {
      window.location.href = this.dataset.href;
    });
  });

  // ── Smooth number counter animation ───────────────────────────────────────
  document.querySelectorAll('.stat-number, .sc-value').forEach(function (el) {
    var target = parseFloat(el.textContent.replace(/[^0-9.]/g, ''));
    if (!isNaN(target) && target > 0 && target < 10000) {
      var start = 0;
      var duration = 1200;
      var startTime = null;
      function step(timestamp) {
        if (!startTime) startTime = timestamp;
        var progress = Math.min((timestamp - startTime) / duration, 1);
        var current = Math.floor(progress * target);
        el.dataset.originalText = el.dataset.originalText || el.textContent;
        // Only animate pure numbers
        if (/^[\d,]+$/.test(el.textContent.trim())) {
          el.textContent = current.toLocaleString();
        }
        if (progress < 1) requestAnimationFrame(step);
        else {
          if (el.dataset.originalText) el.textContent = el.dataset.originalText;
        }
      }
      requestAnimationFrame(step);
    }
  });

  // ── Language radio auto-highlight ─────────────────────────────────────────
  document.querySelectorAll('.lang-option input[type=radio]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      document.querySelectorAll('.lang-option').forEach(function (opt) { opt.classList.remove('selected'); });
      this.closest('.lang-option')?.classList.add('selected');
    });
  });

  // ── Table sort ────────────────────────────────────────────────────────────
  document.querySelectorAll('table.table thead th').forEach(function (th, idx) {
    th.style.cursor = 'pointer';
    th.addEventListener('click', function () {
      var table = th.closest('table');
      var tbody = table.querySelector('tbody');
      var rows = Array.from(tbody.querySelectorAll('tr'));
      var asc = th.dataset.sort !== 'asc';
      th.dataset.sort = asc ? 'asc' : 'desc';

      rows.sort(function (a, b) {
        var aVal = a.cells[idx]?.textContent.trim() ?? '';
        var bVal = b.cells[idx]?.textContent.trim() ?? '';
        return asc ? aVal.localeCompare(bVal, undefined, { numeric: true }) : bVal.localeCompare(aVal, undefined, { numeric: true });
      });
      rows.forEach(function (row) { tbody.appendChild(row); });
    });
  });

});

// ── Password visibility toggle ────────────────────────────────────────────────
function togglePwd(id) {
  var input = document.getElementById(id);
  if (!input) return;
  input.type = input.type === 'password' ? 'text' : 'password';
}

// ── Confirm dialog helper ─────────────────────────────────────────────────────
function confirmAction(message) {
  return window.confirm(message);
}

// ── Print current page ────────────────────────────────────────────────────────
function printPage() {
  window.print();
}
