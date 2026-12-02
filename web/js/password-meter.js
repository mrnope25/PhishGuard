/* Live password strength meter: Weak / Medium / Strong (same formula as the server) */
(function () {
  const LABEL = {
    weak: 'Weak — use 10+ characters with at least 3 of: lowercase, uppercase, numbers, symbols.',
    medium: 'Medium — good. Use 12+ characters with all four kinds to make it Strong.',
    strong: 'Strong'
  };
  document.querySelectorAll('[data-meter]').forEach(function (meter) {
    const input = document.getElementById(meter.dataset.meter);
    const label = document.querySelector('[data-meter-label="' + meter.dataset.meter + '"]');
    if (!input) return;
    function update() {
      const form = input.form;
      const unameEl = document.getElementById('username');
      const uname = (form && form.dataset.username) || (unameEl ? unameEl.value : '');
      if (!input.value) { meter.removeAttribute('data-level'); if (label) { label.textContent = ''; label.removeAttribute('data-level'); } return; }
      const lvl = window.PGV.strength(input.value, uname);
      meter.dataset.level = lvl;
      if (label) { label.dataset.level = lvl; label.textContent = LABEL[lvl]; }
    }
    input.addEventListener('input', update);
    const u = document.getElementById('username');
    if (u) u.addEventListener('input', update);
    update();
  });
})();
