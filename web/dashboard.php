<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

$a = require_login();
if ($a['role'] === 'admin') { redirect('admin'); }
$u = q_one('SELECT id_number FROM users WHERE id_number = ?', [$a['id']]);
if (!$u) { session_wipe(); redirect('login'); }
$uid = $u['id_number'];

$s      = scan_stats($uid);
$recent = scan_recent($uid, null, 4);
$series = threat_series($uid, 7);
$weekThreats = array_sum(array_column($series, 'count'));
$rate = $s['total'] > 0 ? round($s['safe'] / $s['total'] * 100, 1) . '%' : '—';

page_start(['title' => 'Dashboard', 'nav' => 'user', 'active' => 'dashboard', 'protected' => true, 'main' => 'scroll']);
shell_head(null, null, 'Welcome back!', 'Stay alert. Let PhishGuard help you stay safe online.');
?>
<section class="stat-cards" aria-label="Your scan summary">
  <article class="glass kpi">
    <div class="kpi-body"><span class="kpi-label">Links Scanned</span><span class="kpi-num"><?= number_format($s['links']) ?></span><span class="kpi-sub"><?= number_format($s['links_month']) ?> this month</span></div>
    <span class="kpi-ico"><?= icon('link') ?></span>
  </article>
  <article class="glass kpi">
    <div class="kpi-body"><span class="kpi-label">SMS Images Scanned</span><span class="kpi-num"><?= number_format($s['images']) ?></span><span class="kpi-sub"><?= number_format($s['images_month']) ?> this month</span></div>
    <span class="kpi-ico"><?= icon('image') ?></span>
  </article>
  <article class="glass kpi">
    <div class="kpi-body"><span class="kpi-label">Threats Detected</span><span class="kpi-num"><?= number_format($s['threats']) ?></span><span class="kpi-sub"><?= number_format($s['threats_month']) ?> this month</span></div>
    <span class="kpi-ico bad"><?= icon('alert') ?></span>
  </article>
  <article class="glass kpi">
    <div class="kpi-body"><span class="kpi-label">Safety Rate</span><span class="kpi-num"><?= h($rate) ?></span><span class="kpi-sub">Share of scans that look safe</span></div>
    <span class="kpi-ico ok"><?= icon('shield') ?></span>
  </article>
</section>

<div class="split">
  <section class="glass wide-card">
    <div class="card-title-row"><h3><?= icon('history') ?>Recent Scans</h3><a class="link-more" href="<?= h(url('scan_history')) ?>">View All →</a></div>
    <div class="scan-list">
      <?php foreach ($recent as $r): ?>
        <a class="scan-row" href="<?= h(url('scan_history')) ?>?view=<?= (int)$r['id'] ?>">
          <span class="scan-ico"><?= icon($r['scan_type'] === 'image' ? 'image' : 'link') ?></span>
          <span class="scan-main"><b><?= h($r['target']) ?></b><small><?= $r['scan_type'] === 'image' ? 'SMS image scan' : 'Link scan' ?> · <?= h(time_ago($r['created_at'])) ?></small></span>
          <?= scan_pill($r['result']) ?>
          <span class="scan-chev"><?= icon('chevron') ?></span>
        </a>
      <?php endforeach; ?>
      <?php if (!$recent): ?>
        <p class="muted">No scans yet. Try the <a href="<?= h(url('link_scanner')) ?>">Link Scanner</a>.</p>
      <?php endif; ?>
    </div>
  </section>

  <aside class="glass wide-card alert-card">
    <h3><?= icon('alert') ?>Stay Alert!</h3>
    <p>Scam attempts are on the rise. Always double-check links and messages, even if they look real.</p>
    <ul class="tip-list">
      <li>Avoid clicking suspicious links</li>
      <li>Never share personal information</li>
      <li>Verify the sender and source</li>
    </ul>
    <details class="tips">
      <summary>Security Tips →</summary>
      <ul>
        <li>Banks and e-wallets never ask for your OTP or password by text or chat.</li>
        <li>Type the official website address yourself instead of using a link from a message.</li>
        <li>Check for https, the spelling of the domain, and unusual endings like .zip or .xyz.</li>
        <li>When in doubt, call the company using the number on its official website.</li>
      </ul>
    </details>
  </aside>
</div>

<section class="glass wide-card">
  <div class="chart-head">
    <h3><?= icon('alert') ?>Threat Insights</h3>
    <span class="chip bad"><?= (int)$weekThreats ?> threat<?= $weekThreats === 1 ? '' : 's' ?></span>
  </div>
  <p class="muted">Last 7 days</p>
  <?= threat_chart_svg($series) ?>
</section>
<?php page_end(); ?>
