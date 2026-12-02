/* Link Scanner: shows a short scanning animation, then submits the form to the server for the real check. */
(function () {
  'use strict';
  const form = document.getElementById('linkForm');
  if (!form) return;
  const overlay = document.getElementById('scanOverlay');
  const pct = document.getElementById('scanPct');
  let busy = false;

  form.addEventListener('submit', function (e) {
    if (busy || !form.elements.url.value.trim()) return;   // empty input: let the browser/server report it
    e.preventDefault();
    busy = true;
    overlay.hidden = false;
    const start = performance.now();
    const duration = 1800;
    function step(now) {
      const p = Math.min(100, Math.round((now - start) / duration * 100));
      pct.textContent = p + '%';
      if (p < 100) requestAnimationFrame(step);
      else HTMLFormElement.prototype.submit.call(form);     // native submit, skips this handler
    }
    requestAnimationFrame(step);
  });
})();
