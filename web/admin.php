<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';
require __DIR__ . '/php/admin_queries.php';

$a = require_login();

if ($a['role'] !== 'admin') {                         // normal users never see the dashboard
    log_event('ADMIN_ACCESS_DENIED', $a['username'], $a['id'], 'admin.php');
    http_response_code(403);
    page_start(['title' => 'Access denied', 'nav' => 'app', 'protected' => true, 'main' => 'scroll']);
    ?>
    <section class="glass auth-card center" aria-labelledby="t">
      <div class="card-head"><div class="badge-ico"><?= logo_svg() ?></div>
        <h2 id="t">Access denied</h2><p class="muted">This area is for administrators only.</p></div>
      <a class="btn primary block" href="<?= h(url('dashboard')) ?>">Back to my dashboard</a>
    </section>
    <?php
    page_end();
    exit;
}

log_event('ADMIN_VIEWED_DASHBOARD', $a['username'], $a['id']);
$filters = admin_filters_from($_GET);
$init = ['ok' => true] + admin_dashboard_data($filters);

page_start(['title' => 'Security Dashboard', 'nav' => 'app', 'protected' => true, 'main' => 'scroll']);
?>
<div class="dash admin" id="adminRoot" data-init="<?= h(json_encode($init, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}') ?>" data-feed="<?= h(url('php/admin_data')) ?>">
  <section class="glass wide-card head-row">
    <div><h2>Security dashboard</h2><p class="muted">Read-only view · auto-refreshes every 60 seconds · last update <b id="updated"></b></p></div>
  </section>

  <section class="stat-grid" id="cards" aria-label="Today's summary">
    <div class="glass stat"><span class="stat-n" data-card="login_success">0</span><span class="stat-l">Successful log-ins</span></div>
    <div class="glass stat"><span class="stat-n" data-card="login_failed">0</span><span class="stat-l">Failed log-ins</span></div>
    <div class="glass stat"><span class="stat-n" data-card="locked_now">0</span><span class="stat-l">Accounts locked now</span></div>
    <div class="glass stat"><span class="stat-n" data-card="ips_blocked">0</span><span class="stat-l">IPs blocked now</span></div>
    <div class="glass stat"><span class="stat-n" data-card="otp_sent">0</span><span class="stat-l">OTPs sent</span></div>
    <div class="glass stat"><span class="stat-n" data-card="otp_failed">0</span><span class="stat-l">OTPs failed</span></div>
    <div class="glass stat"><span class="stat-n" data-card="alerts_sent">0</span><span class="stat-l">Alert emails sent</span></div>
  </section>

  <section class="glass wide-card">
    <h3>Failed log-ins per hour (last 24 hours)</h3>
    <div class="chart-box"><canvas id="failChart" height="140" aria-label="Bar chart of failed log-ins per hour"></canvas></div>
  </section>

  <div class="two-col">
    <section class="glass wide-card">
      <h3>Top 5 IPs by failures (24 h)</h3>
      <table class="tbl"><thead><tr><th>IP address</th><th>Failures</th><th>Blocked now</th></tr></thead><tbody id="topIps"></tbody></table>
    </section>
    <section class="glass wide-card">
      <h3>Flags from the monitoring script</h3>
      <table class="tbl"><thead><tr><th>Pattern</th><th>Target</th><th>Date</th><th>Details</th></tr></thead><tbody id="flags"></tbody></table>
    </section>
  </div>

  <section class="glass wide-card">
    <h3>Latest 50 events</h3>
    <form class="filters" id="filters" autocomplete="off">
      <div class="field"><label for="f_from">From</label><input type="date" id="f_from" name="from" value="<?= h($filters['from']) ?>"></div>
      <div class="field"><label for="f_to">To</label><input type="date" id="f_to" name="to" value="<?= h($filters['to']) ?>"></div>
      <div class="field"><label for="f_type">Event type</label>
        <select id="f_type" name="type"><option value="">All events</option>
          <?php foreach (EVENT_TYPES as $t): ?><option value="<?= h($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>><?= h($t) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="f_user">Username</label><input type="text" id="f_user" name="user" maxlength="100" value="<?= h($filters['user']) ?>"></div>
      <div class="field"><label for="f_ip">IP address</label><input type="text" id="f_ip" name="ip" maxlength="45" value="<?= h($filters['ip']) ?>"></div>
      <div class="field filter-actions"><button type="submit" class="btn primary">Apply filters</button></div>
    </form>
    <div class="tbl-wrap">
      <table class="tbl"><thead><tr><th>Time</th><th>Event</th><th>Username typed</th><th>User ID</th><th>IP</th><th>Browser</th><th>Details</th></tr></thead>
        <tbody id="events"></tbody></table>
    </div>
  </section>
</div>
<?php page_end(array_merge(is_file(__DIR__ . '/js/chart.min.js') ? ['chart.min'] : [], ['admin'])); ?>
