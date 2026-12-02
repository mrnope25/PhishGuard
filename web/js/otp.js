/* OTP page: 6 digit boxes, expiry countdown, resend with 60 s cooldown */
(function () {
  'use strict';
  const form = document.getElementById('otpForm');
  if (!form) return;
  const boxes = [...document.querySelectorAll('.otp-box')];
  const hidden = document.getElementById('otpCode');
  const err = form.querySelector('.err[data-err="code"]');
  const ttlEl = document.getElementById('otpTtl');
  const resendBtn = document.getElementById('resendBtn');
  const info = document.getElementById('resendInfo');

  /* ---- digit boxes ---- */
  boxes.forEach((b, i) => {
    b.addEventListener('input', () => {
      b.value = b.value.replace(/\D/g, '').slice(-1);
      if (b.value && boxes[i + 1]) boxes[i + 1].focus();
    });
    b.addEventListener('keydown', e => {
      if (e.key === 'Backspace' && !b.value && boxes[i - 1]) { boxes[i - 1].focus(); boxes[i - 1].value = ''; }
      if (e.key === 'ArrowLeft' && boxes[i - 1]) boxes[i - 1].focus();
      if (e.key === 'ArrowRight' && boxes[i + 1]) boxes[i + 1].focus();
    });
    b.addEventListener('paste', e => {
      const d = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
      if (!d) return;
      e.preventDefault();
      d.split('').forEach((ch, k) => { if (boxes[k]) boxes[k].value = ch; });
      (boxes[Math.min(d.length, 5)]).focus();
    });
  });
  boxes[0].focus();

  form.addEventListener('submit', e => {
    const code = boxes.map(b => b.value).join('');
    hidden.value = code;
    if (!/^\d{6}$/.test(code)) {
      e.preventDefault();
      err.textContent = 'Enter the 6-digit code.';
      boxes.forEach(b => b.classList.add('invalid'));
    }
  });

  /* ---- expiry countdown ---- */
  let ttl = parseInt(ttlEl.dataset.ttl, 10) || 0;
  function paintTtl() {
    if (ttl > 0) {
      const m = Math.floor(ttl / 60), s = String(ttl % 60).padStart(2, '0');
      ttlEl.textContent = 'Code expires in ' + m + ':' + s;
    } else ttlEl.textContent = 'This code has expired. Request a new one below.';
  }
  paintTtl();
  setInterval(() => { if (ttl > 0) { ttl--; paintTtl(); } }, 1000);

  /* ---- resend ---- */
  let cool = parseInt(resendBtn.dataset.cooldown, 10) || 0;
  function paintCool() {
    resendBtn.disabled = cool > 0;
    resendBtn.textContent = cool > 0 ? 'Resend code (' + cool + 's)' : 'Resend code';
  }
  paintCool();
  setInterval(() => { if (cool > 0) { cool--; paintCool(); } }, 1000);

  resendBtn.addEventListener('click', async () => {
    resendBtn.disabled = true; info.textContent = 'Sending…';
    const r = await window.PG.post(window.PG.base + '/php/otp_resend', {});
    if (r.expired) { location.href = window.PG.base + '/login'; return; }
    if (r.ok) {
      info.textContent = 'A new code was sent. The old one no longer works.';
      cool = r.cooldown || 60; ttl = r.ttl || 300; paintTtl();
      boxes.forEach(b => { b.value = ''; b.classList.remove('invalid'); }); err.textContent = ''; boxes[0].focus();
    } else {
      info.textContent = r.error || 'Could not resend the code.';
      cool = r.cooldown || 0;
    }
    paintCool();
  });
})();
