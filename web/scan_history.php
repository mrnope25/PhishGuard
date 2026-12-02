<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

$a = require_login();
if ($a['role'] === 'admin') { redirect('admin'); }
$uid = $a['id'];

$f = [
    'q'      => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100),
    'type'   => in_array($_GET['type'] ?? '', ['link', 'image'], true) ? (string)$_GET['type'] : '',
    'result' => in_array($_GET['result'] ?? '', ['safe', 'review', 'threat'], true) ? (string)$_GET['result'] : '',
];

// CSV export of everything matching the current filters
if (($_GET['export'] ?? '') === 'csv') {
    $rows = scan_page($uid, $f, 1, 5000);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="phishguard-scans-' . date('Ymd-His') . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Scan Date', 'Scan Type', 'Link / File Name', 'Result', 'Score', 'Reasons']);
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_safe', [
            $r['created_at'], $r['scan_type'], $r['target'], scan_label($r['scan_type'], $r['result']), $r['score'], str_replace(' | ', '; ', (string)$r['reasons']),
        ]));
    }
    fclose($out);
    exit;
}

$per   = 8;
$total = scan_count($uid, $f);
$pages = max(1, (int)ceil($total / $per));
$page  = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$rows  = scan_page($uid, $f, $page, $per);
$stats = scan_stats($uid);
$view  = (int)($_GET['view'] ?? 0);
$detail = $view > 0 ? scan_owned($uid, $view) : null;

$keep = array_filter(['q' => $f['q'], 'type' => $f['type'], 'result' => $f['result']], fn($v) => $v !== '');
$pageUrl = fn(int $p) => url('scan_history') . '?' . http_build_query($keep + ['page' => $p]);

page_start(['title' => 'Scan History', 'nav' => 'user', 'active' => 'scan_history', 'protected' => true, 'main' => 'scroll']);
shell_head('history', 'Scan History', 'Scan History', 'Review and manage your previous link and message scans.');
?>
<section class="summary-cards" aria-label="Your security activity">
  <article class="glass kpi"><div class="kpi-body"><span class="kpi-label">Total Scans</span><span class="kpi-num"><?= number_format($stats['total']) ?></span><span class="kpi-sub">All activity</span></div><span class="kpi-ico"><?= icon('search') ?></span></article>
  <article class="glass kpi"><div class="kpi-body"><span class="kpi-label">Safe Results</span><span class="kpi-num"><?= number_format($stats['safe']) ?></span><span class="kpi-sub">Looks safe</span></div><span class="kpi-ico ok"><?= icon('check') ?></span></article>
  <article class="glass kpi"><div class="kpi-body"><span class="kpi-label">Threats Found</span><span class="kpi-num"><?= number_format($stats['threats']) ?></span><span class="kpi-sub">Flagged items</span></div><span class="kpi-ico bad"><?= icon('alert') ?></span></article>
  <article class="glass kpi"><div class="kpi-body"><span class="kpi-label">Image Scans</span><span class="kpi-num"><?= number_format($stats['images']) ?></span><span class="kpi-sub">Uploaded screenshots</span></div><span class="kpi-ico"><?= icon('image') ?></span></article>
</section>

<?php if ($detail): ?>
  <?php $reasons = array_filter(explode(' | ', (string)$detail['reasons'])); ?>
  <section class="glass wide-card detail-card">
    <div class="card-title-row"><h3><?= icon('doc') ?>Scan #<?= (int)$detail['id'] ?> details</h3><a class="link-more" href="<?= h(url('scan_history')) ?>">Close ×</a></div>
    <dl class="kv">
      <dt>Scan Date</dt><dd><?= h(fmt_ts($detail['created_at'])) ?></dd>
      <dt>Scan Type</dt><dd><?= $detail['scan_type'] === 'image' ? 'Image Scan' : 'Link Scan' ?></dd>
      <dt>Link / File Name</dt><dd><?= h($detail['target']) ?></dd>
      <dt>Scan Result</dt><dd><?= h(scan_label($detail['scan_type'], $detail['result'])) ?> · score <?= (int)$detail['score'] ?>/100</dd>
    </dl>
    <ul class="reasons detail-reasons"><?php foreach ($reasons as $rs): ?><li><?= h($rs) ?></li><?php endforeach; ?></ul>
  </section>
<?php endif; ?>

<section class="glass wide-card">
  <form method="get" action="<?= h(url('scan_history')) ?>" class="toolbar" autocomplete="off">
    <div class="field search-wrap">
      <?= icon('search') ?>
      <label for="q" class="visually-hidden">Search URL or file name</label>
      <input type="text" id="q" name="q" maxlength="100" value="<?= h($f['q']) ?>" placeholder="Search URL or file name…">
    </div>
    <div class="field">
      <label for="type" class="visually-hidden">Scan type</label>
      <select id="type" name="type">
        <option value="">All Scan Types</option>
        <option value="link" <?= $f['type'] === 'link' ? 'selected' : '' ?>>Link Scan</option>
        <option value="image" <?= $f['type'] === 'image' ? 'selected' : '' ?>>Image Scan</option>
      </select>
    </div>
    <div class="field">
      <label for="result" class="visually-hidden">Result</label>
      <select id="result" name="result">
        <option value="">All Results</option>
        <option value="safe" <?= $f['result'] === 'safe' ? 'selected' : '' ?>>Safe</option>
        <option value="review" <?= $f['result'] === 'review' ? 'selected' : '' ?>>Review</option>
        <option value="threat" <?= $f['result'] === 'threat' ? 'selected' : '' ?>>Threat</option>
      </select>
    </div>
    <button type="submit" class="btn ghost">Apply</button>
  </form>
  <div class="toolbar-row">
    <h3><?= icon('doc') ?>All Scan Records</h3>
    <div class="form-actions">
      <span class="muted small"><?= $total ?> record<?= $total === 1 ? '' : 's' ?></span>
      <a class="btn primary sm" href="<?= h(url('scan_history')) ?>?<?= h(http_build_query($keep + ['export' => 'csv'])) ?>"><?= icon('download') ?> Export CSV</a>
    </div>
  </div>

  <div class="table-scroll">
    <table class="data-table">
      <thead><tr><th>Scan Date</th><th>Scan Type</th><th>Link / File Name</th><th>Scan Result</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= h(fmt_ts($r['created_at'])) ?></td>
            <td><?= $r['scan_type'] === 'image' ? 'Image Scan' : 'Link Scan' ?></td>
            <td><span class="trunc" title="<?= h($r['target']) ?>"><?= h($r['target']) ?></span></td>
            <td><?= h(scan_first_reason((string)$r['reasons']) ?: scan_label($r['scan_type'], $r['result'])) ?></td>
            <td><?= scan_pill($r['result']) ?></td>
            <td><a class="act-link" href="<?= h($pageUrl($page)) ?>&amp;view=<?= (int)$r['id'] ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td class="empty-row" colspan="6">No scans match these filters yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <nav class="pager" aria-label="Pagination">
    <span>Showing <?= $rows ? (($page - 1) * $per + 1) : 0 ?>–<?= (($page - 1) * $per) + count($rows) ?> of <?= $total ?></span>
    <div class="pager-links">
      <a href="<?= h($pageUrl(max(1, $page - 1))) ?>" class="<?= $page <= 1 ? 'disabled' : '' ?>" aria-label="Previous page">‹</a>
      <a href="<?= h($pageUrl($page)) ?>" class="current" aria-current="page"><?= $page ?></a>
      <a href="<?= h($pageUrl(min($pages, $page + 1))) ?>" class="<?= $page >= $pages ? 'disabled' : '' ?>" aria-label="Next page">›</a>
    </div>
  </nav>
</section>

<section class="glass wide-card security-note">
  <p class="muted small"><b>Security note:</b> Scan history is stored for your account only. A “Safe” result should not be treated as a guarantee that a link or message is harmless.</p>
</section>
<?php page_end(); ?>
