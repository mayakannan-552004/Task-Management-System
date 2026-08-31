/**
 * Admin / Employee Panel - Sidebar, modals, counters
 */
(function () {
  'use strict';

  // Sidebar toggle (mobile)
  const sidebar = document.querySelector('.sidebar');
  const toggleBtn = document.querySelector('.sidebar-toggle');
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', function () {
      sidebar.classList.toggle('open');
    });
  }

  // Animated counters
  document.querySelectorAll('.stat-value[data-target]').forEach(function (el) {
    const target = parseInt(el.dataset.target, 10);
    let current = 0;
    const duration = 1200;
    const start = performance.now();

    function update(now) {
      const elapsed = now - start;
      const progress = Math.min(elapsed / duration, 1);
      current = Math.floor(progress * target);
      el.textContent = current;
      if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
  });

  // Modal open/close
  document.querySelectorAll('[data-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const id = this.dataset.modal;
      const modal = document.getElementById(id);
      if (modal) modal.classList.add('active');
    });
  });

  document.querySelectorAll('.modal-close, .modal-cancel').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const modal = this.closest('.modal');
      if (modal) modal.classList.remove('active');
    });
  });

  document.querySelectorAll('.modal').forEach(function (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) modal.classList.remove('active');
    });
  });
  // Notifications toggle
  const notifBell = document.getElementById('notifBell');
  const notifMenu = document.getElementById('notifMenu');
  if (notifBell && notifMenu) {
    notifBell.addEventListener('click', function (e) {
      e.stopPropagation();
      notifMenu.style.display = notifMenu.style.display === 'none' ? 'block' : 'none';
    });
    document.addEventListener('click', function () {
      notifMenu.style.display = 'none';
    });
    notifMenu.addEventListener('click', function (e) {
      e.stopPropagation();
    });
  }

  // Mark all as read
  const markReadBtn = document.getElementById('markAllRead');
  if (markReadBtn) {
    markReadBtn.addEventListener('click', function () {
      fetch((window.BASE_URL || '') + '/common/mark_notifs_read.php', { method: 'POST' })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            const badge = document.querySelector('.notif-badge');
            if (badge) badge.remove();
            if (notifMenu) notifMenu.querySelector('.notif-list').innerHTML = '<p class=\"muted\" style=\"font-size: 0.85rem; padding: 10px; text-align: center;\">No new notifications</p>';
            markReadBtn.remove();
          }
        });
    });
  }
})();
