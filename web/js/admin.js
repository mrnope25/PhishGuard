/* Security dashboard: renders JSON from php/admin_data, auto-refreshes every 60 s. All text goes in via textContent. */
(function () {
  'use strict';
  const root = document.getElementById('adminRoot');
  if (!root) return;
  const feed = root.dataset.feed;
  let chart = null, lastChart = null;

  const cssVar = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
  function cell(tr, text, cls) { const td = document.createElement('td'); td.textContent = text == null ? '' : String(text); if (cls) td.className = cls; tr.appendChild(td); return td; }
  function fill(tbody, rows, empty, cols) {
    tbody.textContent = '';
    if (!rows.length) { const tr = document.createElement('tr'); const td = cell(tr, empty); td.colSpan = cols; td.className = 'muted'; tbody.appendChild(tr); return; }
    rows.forEach(r => tbody.appendChild(r));
  }

  function drawChart(c) {
    lastChart = c;
    const canvas = document.getElementById('failChart');
    const col = 'rgb(' + cssVar('--ac-soft') + ')';
    const muted = cssVar('--muted');
    if (window.Chart) {
      if (chart) { chart.data.labels = c.labels; chart.data.datasets[0].data = c.values; chart.data.datasets[0].backgroundColor = col; chart.update(); return; }
      chart = new Chart(canvas, {
        type: 'bar',
        data: { labels: c.labels, datasets: [{ label: 'Failed log-ins', data: c.values, backgroundColor: col, borderRadius: 6 }] },
        options: {
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0, color: muted }, grid: { color: 'rgba(255,255,255,.07)' } },
            x: { ticks: { color: muted, maxRotation: 0, autoSkip: true }, grid: { display: false } }
          }
        }
      });
      return;
    }
    // Fallback if js/chart.min.js (Chart.js) has not been added yet: plain canvas bars
    const dpr = window.devicePixelRatio || 1;
    const w = canvas.parentElement.clientWidth, h = 200;
    canvas.width = w * dpr; canvas.height = h * dpr; canvas.style.width = w + 'px'; canvas.style.height = h + 'px';
    const ctx = canvas.getContext('2d'); ctx.scale(dpr, dpr); ctx.clearRect(0, 0, w, h);
    const max = Math.max(1, ...c.values), bw = (w - 20) / c.values.length;
    ctx.font = '11px sans-serif'; ctx.textAlign = 'center';
    c.values.forEach((v, i) => {
      const bh = (h - 40) * v / max, x = 10 + i * bw + bw * .15;
      ctx.fillStyle = col; ctx.fillRect(x, h - 22 - bh, bw * .7, bh);
      ctx.fillStyle = muted; if (i % 3 === 0) ctx.fillText(c.labels[i], x + bw * .35, h - 6);
      if (v) ctx.fillText(v, x + bw * .35, h - 26 - bh);
    });
  }

  function render(d) {
    document.getElementById('updated').textContent = d.generated_at;
    Object.keys(d.cards).forEach(k => { const el = document.querySelector('[data-card="' + k + '"]'); if (el) el.textContent = d.cards[k]; });
    drawChart(d.chart);

    fill(document.getElementById('topIps'), d.top_ips.map(r => {
      const tr = document.createElement('tr');
      cell(tr, r.ip_address); cell(tr, r.failures); cell(tr, r.blocked ? 'Yes' : 'No', r.blocked ? 'tag-blocked' : 'tag-ok');
      return tr;
    }), 'No failed log-ins in the last 24 hours.', 3);

    fill(document.getElementById('flags'), d.flags.map(r => {
      const tr = document.createElement('tr');
      cell(tr, r.pattern); cell(tr, r.target); cell(tr, r.flag_date); cell(tr, r.details);
      return tr;
    }), 'No flags yet. Run: php scripts/monitor.php', 4);

    fill(document.getElementById('events'), d.events.map(r => {
      const tr = document.createElement('tr');
      cell(tr, r.created_at); cell(tr, r.event_type); cell(tr, r.username_typed); cell(tr, r.user_id); cell(tr, r.ip_address);
      const ua = cell(tr, (r.user_agent || '').slice(0, 60)); ua.title = r.user_agent || '';
      cell(tr, r.details);
      return tr;
    }), 'No events match these filters.', 7);
  }

  function query() {
    const p = new URLSearchParams(new FormData(document.getElementById('filters')));
    [...p.keys()].forEach(k => { if (!p.get(k)) p.delete(k); });
    return p.toString();
  }

  async function refresh() {
    try {
      const r = await fetch(feed + (query() ? '?' + query() : ''), { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, cache: 'no-store' });
      if (r.status === 401 || r.status === 403) { location.reload(); return; }
      const d = await r.json();
      if (d.ok) render(d);
    } catch (e) { /* keep the last data on screen */ }
  }

  document.getElementById('filters').addEventListener('submit', e => { e.preventDefault(); refresh(); });
  window.addEventListener('resize', () => { if (!window.Chart && lastChart) drawChart(lastChart); });

  try { render(JSON.parse(root.dataset.init)); } catch (e) { refresh(); }
  setInterval(refresh, 60000);
})();
