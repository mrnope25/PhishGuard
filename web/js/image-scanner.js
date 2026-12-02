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
  const MAX = 10 * 1024 * 1024;
  const TYPES = ['image/png', 'image/jpeg', 'image/webp'];

  function setName(text, state) {
    nameEl.textContent = text;
    if (state) nameEl.dataset.state = state; else delete nameEl.dataset.state;
  }
  function pick(f) {
    if (!f) { setName('', ''); return; }
    if (!TYPES.includes(f.type)) { file.value = ''; setName('Only PNG, JPG, JPEG, and WEBP images are allowed.', 'bad'); }
    else if (f.size > MAX) { file.value = ''; setName('The file is too large. Maximum size is 10 MB.', 'bad'); }
    else setName('Selected: ' + f.name, 'ok');
    check();
  }
  function check() {
    const ready = file.files.length > 0 && TYPES.includes(file.files[0].type) && file.files[0].size <= MAX && msg.value.trim().length >= 10;
    btn.disabled = !ready;
  }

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
  resetBtn.addEventListener('click', () => { form.reset(); setName('', ''); check(); });
  check();
})();
