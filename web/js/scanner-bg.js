/* Scanner background: beam, radar, scanned targets (from the homepage design) */
(function () {
  const c = document.getElementById('net');
  if (!c) return;
  const ctx = c.getContext('2d');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const MONO = 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
  const SAFE = ['github.com', 'wikipedia.org', 'gov.ph', 'mozilla.org', 'python.org', 'openstreetmap.org'];
  const BAD = ['secure-bank-login.xyz', 'free-gift-claim.top', 'verify-account.cc', 'bit.ly/3xClaim', 'otp-confirm.live', 'prize-winner.win', 'acct-update.top'];
  const TAU = Math.PI * 2;
  const PERIOD = 7500;
  let W, H, dpr, targets = [];
  const mouse = { x: -9999, y: -9999 };
  const C = {};

  function readColors() {
    const cs = getComputedStyle(document.documentElement);
    const g = n => cs.getPropertyValue(n).trim();
    C.ac = g('--ac'); C.soft = g('--ac-soft'); C.light = g('--ac-light');
    C.grid = g('--cv-grid'); C.boost = g('--cv-boost'); C.idle = g('--cv-idle'); C.text = g('--cv-text');
  }
  readColors();
  window.__readCanvasColors = function () { readColors(); if (reduce && W) frame(2600); };

  const rand = (a, b) => a + Math.random() * (b - a);

  function rr(x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  }

  function build() {
    targets = [];
    const narrow = innerWidth < 900;
    let items = [];
    SAFE.forEach(l => items.push({ kind: 'link', label: l, bad: false }));
    BAD.forEach(l => items.push({ kind: 'link', label: l, bad: true }));
    items.push({ kind: 'msg', bad: true }, { kind: 'msg', bad: true }, { kind: 'msg', bad: false });
    items.sort(() => Math.random() - .5);
    if (narrow) items = items.slice(0, 7);
    ctx.font = (11 * dpr) + 'px ' + MONO;
    items.forEach((it, i) => {
      if (it.kind === 'link') { it.w = ctx.measureText(it.label).width + 20 * dpr; it.h = 26 * dpr; }
      else { it.w = 128 * dpr; it.h = 48 * dpr; }
      for (let n = 0; n < 40; n++) {
        let x;
        if (narrow) x = rand(.02 * W, Math.max(.02 * W, W - it.w - .02 * W));
        else {
          const left = (i % 2 === 0);
          const a = left ? .03 * W : .73 * W;
          const b = left ? .27 * W - it.w : .97 * W - it.w;
          x = rand(a, Math.max(a, b));
        }
        const y = rand(.14 * H, .84 * H);
        const ok = targets.every(o =>
          Math.abs((o.x + o.w / 2) - (x + it.w / 2)) > (o.w + it.w) / 2 + 24 * dpr ||
          Math.abs((o.y + o.h / 2) - (y + it.h / 2)) > (o.h + it.h) / 2 + 24 * dpr);
        if (ok) {
          targets.push(Object.assign({}, it, {
            x, y, vy: rand(.08, .2) * dpr * (Math.random() < .5 ? -1 : 1),
            ph: rand(0, TAU), scan: -1e9, pct: Math.round(rand(90, 99))
          }));
          break;
        }
      }
    });
  }

  function resize() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    W = c.width = innerWidth * dpr;
    H = c.height = innerHeight * dpr;
    c.style.width = innerWidth + 'px';
    c.style.height = innerHeight + 'px';
    build();
    if (reduce) frame(2600);
  }

  function brackets(x, y, w, h, L, col, a, out) {
    x -= out; y -= out; w += out * 2; h += out * 2;
    ctx.strokeStyle = 'rgba(' + col + ',' + a + ')';
    ctx.lineWidth = 1.3 * dpr;
    ctx.beginPath();
    ctx.moveTo(x, y + L); ctx.lineTo(x, y); ctx.lineTo(x + L, y);
    ctx.moveTo(x + w - L, y); ctx.lineTo(x + w, y); ctx.lineTo(x + w, y + L);
    ctx.moveTo(x + w, y + h - L); ctx.lineTo(x + w, y + h); ctx.lineTo(x + w - L, y + h);
    ctx.moveTo(x + L, y + h); ctx.lineTo(x, y + h); ctx.lineTo(x, y + h - L);
    ctx.stroke();
  }

  function drawGrid(by) {
    const s = 46 * dpr;
    ctx.fillStyle = 'rgba(' + C.grid + ',.09)';
    for (let y = s / 2; y < H; y += s)
      for (let x = s / 2; x < W; x += s) ctx.fillRect(x - dpr * .6, y - dpr * .6, dpr * 1.2, dpr * 1.2);
    const R = 130 * dpr;
    for (let y = s / 2; y < H; y += s) {
      const d = Math.abs(y - by);
      if (d > R) continue;
      ctx.fillStyle = 'rgba(' + C.boost + ',' + ((1 - d / R) * .5) + ')';
      for (let x = s / 2; x < W; x += s) ctx.fillRect(x - dpr, y - dpr, dpr * 2, dpr * 2);
    }
  }

  function drawBeam(by) {
    const th = 170 * dpr;
    const trail = ctx.createLinearGradient(0, by - th, 0, by);
    trail.addColorStop(0, 'rgba(' + C.ac + ',0)');
    trail.addColorStop(1, 'rgba(' + C.ac + ',.13)');
    ctx.fillStyle = trail;
    ctx.fillRect(0, by - th, W, th);
    const lg = ctx.createLinearGradient(0, 0, W, 0);
    lg.addColorStop(0, 'rgba(' + C.soft + ',0)');
    lg.addColorStop(.5, 'rgba(' + C.light + ',.95)');
    lg.addColorStop(1, 'rgba(' + C.soft + ',0)');
    ctx.save();
    ctx.shadowColor = 'rgba(' + C.ac + ',.9)';
    ctx.shadowBlur = 18 * dpr;
    ctx.strokeStyle = lg;
    ctx.lineWidth = 1.6 * dpr;
    ctx.beginPath(); ctx.moveTo(0, by); ctx.lineTo(W, by); ctx.stroke();
    ctx.restore();
  }

  function drawTarget(t, now, by) {
    const x = t.x + (reduce ? 0 : Math.sin(now / 1800 + t.ph) * 6 * dpr);
    const y = t.y, cy = y + t.h / 2;
    const mc = Math.hypot(mouse.x - (x + t.w / 2), mouse.y - cy);
    if ((Math.abs(cy - by) < 12 * dpr || mc < 70 * dpr) && now - t.scan > 3600) t.scan = now;
    const age = now - t.scan;
    const on = age >= 0 && age < 3200;
    const col = t.bad ? '240,81,122' : '52,211,153';
    let fade = 1, k = 1;
    if (on) {
      k = 1 - Math.pow(1 - Math.min(age / 380, 1), 3);
      fade = age > 2400 ? 1 - (age - 2400) / 800 : 1;
    }
    ctx.lineWidth = dpr;
    ctx.strokeStyle = 'rgba(' + C.idle + ',.14)';
    rr(x, y, t.w, t.h, 5 * dpr); ctx.stroke();
    brackets(x, y, t.w, t.h, 6 * dpr, C.idle, .35, 0);
    if (t.kind === 'link') {
      ctx.font = (11 * dpr) + 'px ' + MONO;
      ctx.textBaseline = 'middle';
      ctx.fillStyle = 'rgba(' + C.text + ',.5)';
      ctx.fillText(t.label, x + 10 * dpr, cy);
    } else {
      ctx.fillStyle = 'rgba(' + C.text + ',.28)';
      ctx.beginPath(); ctx.arc(x + 12 * dpr, y + 14 * dpr, 4.5 * dpr, 0, TAU); ctx.fill();
      rr(x + 24 * dpr, y + 10 * dpr, t.w - 36 * dpr, 4 * dpr, 2 * dpr); ctx.fill();
      rr(x + 12 * dpr, y + 24 * dpr, t.w - 24 * dpr, 4 * dpr, 2 * dpr); ctx.fill();
      rr(x + 12 * dpr, y + 34 * dpr, (t.w - 24 * dpr) * .55, 4 * dpr, 2 * dpr); ctx.fill();
    }
    if (on) {
      ctx.fillStyle = 'rgba(' + col + ',' + (.09 * fade) + ')';
      rr(x, y, t.w, t.h, 5 * dpr); ctx.fill();
      ctx.strokeStyle = 'rgba(' + col + ',' + (.55 * fade) + ')';
      rr(x, y, t.w, t.h, 5 * dpr); ctx.stroke();
      brackets(x, y, t.w, t.h, 7 * dpr, col, .95 * fade, (1 - k) * 10 * dpr);
      if (t.kind === 'link') {
        ctx.font = (11 * dpr) + 'px ' + MONO;
        ctx.textBaseline = 'middle';
        ctx.fillStyle = 'rgba(' + col + ',' + (.95 * fade) + ')';
        ctx.fillText(t.label, x + 10 * dpr, cy);
      }
      ctx.font = '600 ' + (9.5 * dpr) + 'px ' + MONO;
      ctx.textBaseline = 'alphabetic';
      ctx.fillStyle = 'rgba(' + col + ',' + (fade * k) + ')';
      ctx.fillText((t.bad ? 'THREAT ' : 'SAFE ') + t.pct + '%', x, y - 8 * dpr);
    }
  }

  function drawReticle(now) {
    if (mouse.x < 0) return;
    const r = 34 * dpr, a = now / 900, tick = 8 * dpr;
    ctx.save();
    ctx.translate(mouse.x, mouse.y);
    ctx.strokeStyle = 'rgba(' + C.light + ',.6)';
    ctx.lineWidth = 1.2 * dpr;
    ctx.setLineDash([6 * dpr, 6 * dpr]);
    ctx.rotate(a);
    ctx.beginPath(); ctx.arc(0, 0, r, 0, TAU); ctx.stroke();
    ctx.setLineDash([]);
    ctx.rotate(-a);
    ctx.beginPath();
    ctx.moveTo(-r - tick, 0); ctx.lineTo(-r + tick, 0);
    ctx.moveTo(r - tick, 0); ctx.lineTo(r + tick, 0);
    ctx.moveTo(0, -r - tick); ctx.lineTo(0, -r + tick);
    ctx.moveTo(0, r - tick); ctx.lineTo(0, r + tick);
    ctx.stroke();
    ctx.restore();
  }

  function frame(now) {
    ctx.clearRect(0, 0, W, H);
    const p = (now % PERIOD) / PERIOD;
    const by = -80 * dpr + p * (H + 160 * dpr);
    drawGrid(by);
    drawBeam(by);
    for (const t of targets) {
      if (!reduce) {
        t.y += t.vy;
        if (t.y > H * .86) t.vy = -Math.abs(t.vy);
        if (t.y < H * .12) t.vy = Math.abs(t.vy);
      }
      drawTarget(t, now, by);
    }
    drawReticle(now);
    if (!reduce) requestAnimationFrame(frame);
  }

  addEventListener('resize', resize);
  addEventListener('mousemove', e => { mouse.x = e.clientX * dpr; mouse.y = e.clientY * dpr; });
  document.documentElement.addEventListener('mouseleave', () => { mouse.x = mouse.y = -9999; });
  resize();
  if (!reduce) requestAnimationFrame(frame);
})();
