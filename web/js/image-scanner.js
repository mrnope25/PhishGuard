/* Image Scanner: file checks in the browser (the server checks again), drag and drop, and reset. */
(function () {
  'use strict';
  const form = document.getElementById('imgForm');
  if (!form) return;
  const file = form.elements.screenshot;
  const msg = form.elements.message_text;
  const btn = document.getElementById('scanBtn');
  const resetBtn = document.getElementById('resetBtn');
  const nameEl = document.getElementById('fileName');
  const drop = document.getElementById('dropZone');
  const previewImg = document.getElementById('shotImg');
  const MAX = 10 * 1024 * 1024;
  const TYPES = ['image/png', 'image/jpeg', 'image/webp'];
  let previewUrl = null;

  function setName(text, state) {
    nameEl.textContent = text;
    if (state) nameEl.dataset.state = state; else delete nameEl.dataset.state;
  }
  function showPreview(f) {
    clearPreview();
    if (!f || !previewImg) return;
    try {
      previewUrl = URL.createObjectURL(f);
      previewImg.src = previewUrl;
      previewImg.hidden = false;
      drop.classList.add('has-file');
    } catch (e) { /* preview is optional; the scan still works */ }
  }
  function clearPreview() {
    if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
    if (previewImg) { previewImg.removeAttribute('src'); previewImg.hidden = true; }
    drop.classList.remove('has-file');
  }
  function pick(f) {
    if (!f) { setName('', ''); clearPreview(); check(); return; }
    if (!TYPES.includes(f.type)) { file.value = ''; setName('Only PNG, JPG, JPEG, and WEBP images are allowed.', 'bad'); clearPreview(); }
    else if (f.size > MAX) { file.value = ''; setName('The file is too large. Maximum size is 10 MB.', 'bad'); clearPreview(); }
    else { setName('Selected: ' + f.name, 'ok'); showPreview(f); }
    check();
  }
  function check() {
    const ocrOn = form.dataset.ocr === '1';   // server reads the screenshot, so typed text is optional
    const ready = file.files.length > 0 && TYPES.includes(file.files[0].type) && file.files[0].size <= MAX
      && (ocrOn || msg.value.trim().length >= 10);
    btn.disabled = !ready;
  }

  // Same scanning animation as the Link Scanner, then the real submit to the server.
  const overlay = document.getElementById('scanOverlay');
  const pctEl = document.getElementById('scanPct');
  let busy = false;
  form.addEventListener('submit', e => {
    if (busy || btn.disabled || !file.files.length || !overlay || !pctEl) return;   // let server validation report problems
    e.preventDefault();
    busy = true;
    overlay.hidden = false;
    const start = performance.now();
    const duration = 1800;
    function step(now) {
      const p = Math.min(100, Math.round((now - start) / duration * 100));
      pctEl.textContent = p + '%';
      if (p < 100) requestAnimationFrame(step);
      else HTMLFormElement.prototype.submit.call(form);   // native submit, skips this handler
    }
    requestAnimationFrame(step);
  });

  file.addEventListener('change', () => pick(file.files[0] || null));
  msg.addEventListener('input', check);
  drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('over'); });
  drop.addEventListener('dragleave', () => drop.classList.remove('over'));
  drop.addEventListener('drop', e => {
    e.preventDefault();
    drop.classList.remove('over');
    const f = e.dataTransfer && e.dataTransfer.files[0];
    if (!f) return;
    const dt = new DataTransfer();
    dt.items.add(f);
    file.files = dt.files;
    pick(f);
  });
  resetBtn.addEventListener('click', () => { form.reset(); setName('', ''); clearPreview(); check(); });
  check();
})();
