/* Idle timeout: warn 1 minute before the 15-minute limit, then log out. The server enforces it too. */
(function () {
  'use strict';
  const body = document.body;
  if (!body.dataset.idle) return;
  const IDLE = parseInt(body.dataset.idle, 10) * 1000;
  const WARN = parseInt(body.dataset.warn, 10) * 1000;
  const modal = document.getElementById('idleModal');
  const left = document.getElementById('idleLeft');
  const base = window.PG.base;
  let last = Date.now(), lastPing = Date.now();

  async function ping() {
    lastPing = Date.now();
    const r = await window.PG.post(base + '/php/session_ping', {});
    return r.ok === true;
  }
  function activity() {
    if (!modal.hidden) return;                                   // once warned, only the button keeps the session
    last = Date.now();
    if (last - lastPing > 60000) ping();                         // tell the server we are still here (at most once a minute)
  }
  ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(ev => window.addEventListener(ev, activity, { passive: true }));

  document.getElementById('idleStay').addEventListener('click', async () => {
    if (await ping()) { last = Date.now(); modal.hidden = true; }
    else location.href = base + '/login';
  });

  setInterval(() => {
    const remaining = IDLE - (Date.now() - last);
    if (remaining <= 0) { location.href = base + '/dashboard'; return; }   // server wipes the session and shows the log-in page
    if (remaining <= WARN) { modal.hidden = false; left.textContent = Math.ceil(remaining / 1000); }
  }, 1000);
})();
