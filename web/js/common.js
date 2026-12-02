/* Shared behaviour: theme switcher, ripple, card tilt, show-password, CAPTCHA refresh, back-button guard */
(function () {
  'use strict';
  const root = document.documentElement;
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const meta = n => (document.querySelector('meta[name="' + n + '"]') || {}).content || '';

  window.PG = {
    base: meta('base'),
    csrf: meta('csrf'),
    /** POST form data / object with the CSRF header; resolves to parsed JSON (or {ok:false}). */
    async post(url, data) {
      const body = data instanceof FormData ? data : new URLSearchParams(data || {});
      try {
        const r = await fetch(url, { method: 'POST', body, credentials: 'same-origin', headers: { 'X-CSRF-Token': window.PG.csrf, 'Accept': 'application/json' } });
        return await r.json();
      } catch (e) { return { ok: false, error: 'Network problem. Please check your connection and try again.' }; }
    },
    refreshCaptcha() {
      document.querySelectorAll('[data-captcha]').forEach(img => {
        const src = (img.dataset.src || img.getAttribute('src') || '').split('?')[0];
        img.dataset.src = src;
        img.src = src + '?t=' + Date.now();
      });
      document.querySelectorAll('input[name="captcha"]').forEach(i => { i.value = ''; });
    }
  };

  /* ---------- Theme switcher (footer dots), remembered between pages ---------- */
  (function () {
    const dots = [...document.querySelectorAll('.dots button')];
    let current = root.getAttribute('data-theme') || 'blue';
    function mark() {
      dots.forEach(d => {
        const on = d.dataset.pick === current;
        d.classList.toggle('active', on);
        d.setAttribute('aria-pressed', on);
      });
    }
    function apply(name) {
      current = name;
      if (name === 'blue') root.removeAttribute('data-theme'); else root.setAttribute('data-theme', name);
      try { localStorage.setItem('pg-theme', name); } catch (e) { /* ignore */ }
      mark();
      if (window.__readCanvasColors) window.__readCanvasColors();
    }
    dots.forEach(d => d.addEventListener('click', () => {
      const name = d.dataset.pick;
      if (name === current) return;
      const r = d.getBoundingClientRect();
      const x = r.left + r.width / 2, y = r.top + r.height / 2;
      if (document.startViewTransition && !reduceMotion) {
        const vt = document.startViewTransition(() => apply(name));
        vt.ready.then(() => {
          const rad = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
          root.animate(
            { clipPath: ['circle(0px at ' + x + 'px ' + y + 'px)', 'circle(' + rad + 'px at ' + x + 'px ' + y + 'px)'] },
            { duration: 750, easing: 'ease-in-out', pseudoElement: '::view-transition-new(root)' });
        }).catch(() => {});
      } else apply(name);
    }));
    mark();
  })();

  /* ---------- Card tilt + cursor glow ---------- */
  document.querySelectorAll('.cards .card').forEach(card => {
    card.addEventListener('mousemove', e => {
      const r = card.getBoundingClientRect();
      const x = e.clientX - r.left, y = e.clientY - r.top;
      card.style.setProperty('--mx', x + 'px');
      card.style.setProperty('--my', y + 'px');
      card.style.transform = 'translateY(-5px) rotateX(' + (((y / r.height) - .5) * -10) + 'deg) rotateY(' + (((x / r.width) - .5) * 10) + 'deg)';
    });
    card.addEventListener('mouseleave', () => { card.style.transform = ''; });
  });

  /* ---------- Button ripple ---------- */
  document.addEventListener('click', e => {
    const b = e.target.closest('.btn.primary, .cta');
    if (!b || b.disabled) return;
    const r = b.getBoundingClientRect();
    const s = document.createElement('span');
    const size = Math.max(r.width, r.height) * 2;
    s.className = 'ripple';
    Object.assign(s.style, { width: size + 'px', height: size + 'px', left: (e.clientX - r.left - size / 2) + 'px', top: (e.clientY - r.top - size / 2) + 'px' });
    b.appendChild(s);
    requestAnimationFrame(() => { s.style.transform = 'scale(1)'; s.style.opacity = 0; });
    setTimeout(() => s.remove(), 650);
  });

  /* ---------- Show Password toggles: <input type=checkbox data-toggle-pass="id1,id2"> ---------- */
  document.querySelectorAll('[data-toggle-pass]').forEach(cb => {
    cb.addEventListener('change', () => {
      cb.dataset.togglePass.split(',').forEach(id => {
        const el = document.getElementById(id.trim());
        if (el) el.type = cb.checked ? 'text' : 'password';
      });
    });
  });

  /* ---------- CAPTCHA refresh button ---------- */
  document.querySelectorAll('[data-captcha-refresh]').forEach(btn => btn.addEventListener('click', () => window.PG.refreshCaptcha()));

  /* ---------- Back button after log-out: never show a cached protected page ---------- */
  window.addEventListener('pageshow', e => {
    if (e.persisted && document.body.dataset.protected) location.reload();
  });
})();
