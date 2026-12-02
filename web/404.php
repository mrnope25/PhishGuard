<?php
if (!defined('PG')) {
    define('PG', true);
    require __DIR__ . '/php/bootstrap.php';
}
http_response_code(404);
page_start(['title' => 'Page Not Found', 'nav' => auth() ? 'app' : 'public', 'main' => 'scroll']);
?>
<section class="glass auth-card center" aria-labelledby="t">
  <div class="card-head">
    <div class="badge-ico"><?= logo_svg() ?></div>
    <h2 id="t">Page Not Found</h2>
    <p class="muted">The page you are looking for does not exist.</p>
  </div>
  <a class="btn primary block" href="<?= h(url(auth() ? (auth()['role'] === 'admin' ? 'admin' : 'dashboard') : '')) ?>">Go to Home</a>
</section>
<?php page_end(); ?>
