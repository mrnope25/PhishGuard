/* Runs in <head> before first paint so the saved theme never flashes. */
(function () {
  try {
    var t = localStorage.getItem('pg-theme');
    if (t === 'green' || t === 'black') document.documentElement.setAttribute('data-theme', t);
  } catch (e) { /* storage blocked: stay on the default blue theme */ }
})();
