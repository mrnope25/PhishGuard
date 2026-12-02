/* Log-in / Forgot Password page: lockout countdown (the real lock is enforced on the server) */
(function () {
  'use strict';
  const bar = document.getElementById('lockbar');
  if (!bar) return;
  let left = parseInt(bar.dataset.lock, 10) || 0;
  const num = document.getElementById('lockLeft');
  const buttons = document.querySelectorAll('[data-lockable]');
  const links = document.querySelectorAll('[data-lockable-link]');

  function lockUI(on) {
    bar.hidden = !on;
    buttons.forEach(b => { b.disabled = on; });
    links.forEach(a => {
      if (on) { a.classList.add('disabled'); a.setAttribute('aria-disabled', 'true'); a.removeAttribute('href'); a.tabIndex = -1; }
      else { a.classList.remove('disabled'); a.removeAttribute('aria-disabled'); a.setAttribute('href', a.dataset.href); a.tabIndex = 0; }
    });
  }

  if (left > 0) {
    lockUI(true);
    const t = setInterval(() => {
      left--;
      if (num) num.textContent = Math.max(0, left);
      if (left <= 0) {
        clearInterval(t);
        lockUI(false);
        if (window.PG) window.PG.refreshCaptcha();
      }
    }, 1000);
  }
})();
