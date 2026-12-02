/* My Profile: preview the chosen photo before saving. */
(function () {
  'use strict';
  const input = document.getElementById('photo');
  const preview = document.getElementById('photoPreview');
  const initial = document.getElementById('photoInitial');
  if (!input || !preview) return;
  input.addEventListener('change', () => {
    const f = input.files[0];
    if (!f || !f.type.startsWith('image/')) return;
    preview.src = URL.createObjectURL(f);
    preview.hidden = false;
    if (initial) initial.hidden = true;
  });
})();
