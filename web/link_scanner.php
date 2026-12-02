<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

$a = require_login();
if ($a['role'] === 'admin') { redirect('admin'); }
$uid = $a['id'];

if (is_post()) {
    csrf_require();
    $r = analyze_link((string)($_POST['url'] ?? ''));
    if (!$r['ok']) {
        flash_set('error', $r['error']);
    } else {
        $sid = save_scan($uid, 'link', $r['target'], $r);
        log_event('SCAN_LINK', null, $uid, 'result=' . $r['result'] . ' score=' . $r['score']);
        flash_set('scan', (string)$sid);
    }
    redirect('link_scanner');
}

$error  = flash_get('error');
$sid    = (int)(flash_get('scan') ?? 0);
$last   = $sid ? scan_owned($uid, $sid) : null;
$recent = scan_recent($uid, 'link', 4);

$verdict = [
    'safe'   => ['SAFETY', 'ok', 'check', 'This link looks safe'],
    'review' => ['REVIEW', 'warn', 'alert', 'Be careful with this link'],
    'threat' => ['SCAM!!!', 'bad', 'alert', 'This link looks dangerous'],
];

page_start(['title' => 'Link Scanner', 'nav' => 'user', 'active' => 'link_scanner', 'protected' => true, 'main' => 'scroll']);
shell_head('link', 'Link Scanner', 'Link Scanner', 'Check if a link is safe or potentially malicious.');
?>
<section class="glass wide-card">
  <form method="post" action="<?= h(url('link_scanner')) ?>" class="scan-form" id="linkForm" autocomplete="off">
    <?= csrf_field() ?>
    <div class="scan-field">
      <label for="url" class="form-title">Enter Link to Scan</label>
      <div class="scan-input-row">
        <div class="search-wrap">
          <?= icon('link') ?>
          <input type="text" id="url" name="url" maxlength="500" required placeholder="https://example.com or paste suspicious link here…">
        </div>
        <button type="submit" class="btn primary scan-btn">Scan Link</button>
      </div>
      <p class="hint-line">Paste the complete URL, including https://, to check for suspicious patterns.</p>
    </div>
  </form>
  <?php if ($error): ?><div class="alert bad" role="alert"><?= h($error) ?></div><?php endif; ?>
</section>

<div class="scan-grid">
  <section class="glass wide-card">
    <?php if ($last): ?>
      <?php
        $safety = max(0, 100 - (int)$last['score']);
        [$label, $tone, $ic, $title] = $verdict[$last['result']];
        $reasons = array_filter(explode(' | ', (string)$last['reasons']));
      ?>
      <div class="result-row">
        <div class="result-visual"><?= icon($ic) ?></div>
        <div class="result-body">
          <span class="score <?= h($tone) ?>"><?= $safety ?>%<small><?= h($label) ?></small></span>
          <p class="result-title"><?= h($title) ?></p>
          <dl class="kv">
            <dt>Link</dt><dd><?= h($last['target']) ?></dd>
            <dt>Scanned At</dt><dd><?= h(fmt_ts($last['created_at'])) ?></dd>
          </dl>
          <ul class="reasons">
            <?php foreach ($reasons as $rs): ?><li><?= h($rs) ?></li><?php endforeach; ?>
          </ul>
          <p class="disclaimer">PhishGuard checks for known scam patterns. A safe result is not a guarantee, so never share passwords or OTPs.</p>
        </div>
      </div>
    <?php else: ?>
      <div class="result-row">
        <div class="result-visual"><?= icon('scan') ?></div>
        <div class="result-body">
          <span class="page-badge"><?= icon('scan') ?>Sample Result</span>
          <p class="result-title">Your scan results will appear here</p>
          <p class="muted">Enter a URL above and select Scan Link. PhishGuard will display the scan result in this section.</p>
          <dl class="kv">
            <dt>Link</dt><dd class="muted">No link scanned yet</dd>
            <dt>Scanned At</dt><dd>—</dd>
          </dl>
        </div>
      </div>
    <?php endif; ?>
  </section>

  <aside class="glass wide-card">
    <h3><?= icon('bulb') ?>Scan Tips</h3>
    <ul class="tips-list">
      <li>Be cautious with shortened links (e.g. bit.ly, tinyurl).</li>
      <li>Avoid clicking suspicious links from unknown sources.</li>
      <li>Double-check URLs before sharing or providing personal information.</li>
    </ul>
  </aside>
</div>

<section class="glass wide-card">
  <div class="card-title-row"><h3><?= icon('history') ?>Recent Scans</h3><a class="link-more" href="<?= h(url('scan_history')) ?>?type=link">View All →</a></div>
  <div class="table-scroll">
    <table class="data-table">
      <thead><tr><th>Date &amp; Time</th><th>Link</th><th>Result</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td><?= h(fmt_ts($r['created_at'])) ?></td>
            <td class="wrap"><?= h($r['target']) ?></td>
            <td><?= h(scan_label('link', $r['result'])) ?></td>
            <td><?= scan_pill($r['result']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td class="empty-row" colspan="4">No link scans yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="glass wide-card report-bar">
  <div>
    <b class="danger-text"><?= icon('alert') ?> Stay Alert!</b>
    <p>Think before you click. Never share passwords, OTPs, or personal information through suspicious links.</p>
  </div>
  <form method="post" action="<?= h(url('report_threat')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="scan_id" value="<?= (int)($last['id'] ?? 0) ?>">
    <input type="hidden" name="details" value="Reported from Link Scanner">
    <input type="hidden" name="return" value="link_scanner">
    <button type="submit" class="btn outline-bad"><?= icon('flag') ?>Report a Threat →</button>
  </form>
</section>

<div class="scan-overlay" id="scanOverlay" hidden role="status" aria-live="polite">
  <div class="glass scan-box">
    <div class="scan-hex"><span id="scanPct">0%</span></div>
    <h3>Scanning link…</h3>
    <p>Checking for scam patterns</p>
  </div>
</div>
<?php page_end(['link-scanner']); ?>
