<?php
define('PG', true);
require __DIR__ . '/php/bootstrap.php';

$a = require_login();
if ($a['role'] === 'admin') { redirect('admin'); }
$uid = $a['id'];

if (is_post()) {
    csrf_require();
    $msg = trim((string)($_POST['message_text'] ?? ''));
    $file = $_FILES['screenshot'] ?? null;
    $err = image_upload_error($file);
    if ($err === null && (mb_strlen($msg) < 10 || mb_strlen($msg) > 5000)) {
        $err = 'Copy the message text from your screenshot (10 to 5,000 characters). Reading text from images is not available on this server.';
    }
    if ($err !== null) {
        flash_set('error', $err);
    } else {
        $r = analyze_text($msg);
        $sid = save_scan($uid, 'image', clean_filename((string)$file['name']), $r);
        log_event('SCAN_IMAGE', null, $uid, 'result=' . $r['result'] . ' score=' . $r['score']);
        flash_set('scan', (string)$sid);
    }
    redirect('image_scanner');
}

$error  = flash_get('error');
$sid    = (int)(flash_get('scan') ?? 0);
$last   = $sid ? scan_owned($uid, $sid) : null;
$recent = scan_recent($uid, 'image', 5);

$verdict = [
    'safe'   => ['ok', 'check', 'No scam signs found'],
    'review' => ['warn', 'alert', 'Be careful with this message'],
    'threat' => ['bad', 'alert', 'This message looks like a scam'],
];

page_start(['title' => 'Image Scanner', 'nav' => 'user', 'active' => 'image_scanner', 'protected' => true, 'main' => 'scroll']);
shell_head('image', 'Image Scanner', 'Image Scanner', 'Upload a screenshot of an SMS or message to check for scam indicators.');
?>
<div class="scan-grid">
  <section class="glass wide-card">
    <h3><?= icon('image') ?>Scan a Message Screenshot</h3>
    <p class="muted small">Upload a screenshot of a text message, email, or chat that seems suspicious.</p>

    <?php if ($error): ?><div class="alert bad" role="alert"><?= h($error) ?></div><?php endif; ?>

    <form method="post" action="<?= h(url('image_scanner')) ?>" enctype="multipart/form-data" id="imgForm" novalidate>
      <?= csrf_field() ?>
      <label class="dropzone" id="dropZone" for="screenshot">
        <span class="up-ico"><?= icon('upload') ?></span>
        <strong>Drag &amp; drop your screenshot here</strong>
        <span class="muted">or click below to browse files from your device</span>
        <span class="btn ghost">Choose Image</span>
        <span class="help-text">Maximum file size: 10 MB · PNG, JPG, JPEG, WEBP</span>
        <input class="visually-hidden" type="file" id="screenshot" name="screenshot" accept="image/png,image/jpeg,image/webp">
      </label>
      <p class="file-name" id="fileName" aria-live="polite"></p>

      <div class="field">
        <label for="message_text">Message text from the screenshot <span class="req" title="required">*</span></label>
        <textarea id="message_text" name="message_text" maxlength="5000" placeholder="Copy the text of the message here (at least 10 characters)…"></textarea>
        <p class="help-text help-left">Reading text from images is not available on this server, so copy the message text here to get a result.</p>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn primary" id="scanBtn" disabled>Scan Screenshot</button>
        <button type="button" class="btn ghost" id="resetBtn">Reset</button>
      </div>
    </form>

    <?php if ($last): ?>
      <?php [$tone, $ic, $title] = $verdict[$last['result']]; $reasons = array_filter(explode(' | ', (string)$last['reasons'])); ?>
      <div class="detail-card glass wide-card">
        <div class="result-row">
          <div class="result-visual"><?= icon($ic) ?></div>
          <div class="result-body">
            <span class="score <?= h($tone) ?>"><?= (int)$last['score'] ?><small>RISK</small></span>
            <p class="result-title"><?= h($title) ?></p>
            <dl class="kv">
              <dt>File</dt><dd><?= h($last['target']) ?></dd>
              <dt>Scanned At</dt><dd><?= h(fmt_ts($last['created_at'])) ?></dd>
            </dl>
            <ul class="reasons"><?php foreach ($reasons as $rs): ?><li><?= h($rs) ?></li><?php endforeach; ?></ul>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </section>

  <aside class="glass wide-card">
    <h3><?= icon('bulb') ?>What to Look For</h3>
    <ul class="checklist">
      <li>Messages asking for your OTP, password, or banking details.</li>
      <li>Urgent claims about prizes, deliveries, account suspension, or refunds.</li>
      <li>Unknown senders and links that do not match the official company domain.</li>
      <li>Spelling mistakes, unusual requests, or pressure to act immediately.</li>
    </ul>
    <div class="glass privacy-card wide-card privacy-wrap">
      <h3><?= icon('lock') ?>Privacy Reminder</h3>
      <p>Before uploading, consider hiding personal details such as phone numbers, account numbers, addresses, and verification codes. Never share an OTP.</p>
    </div>
  </aside>
</div>

<section class="glass wide-card">
  <div class="card-title-row"><h3><?= icon('history') ?>Recent Image Scans</h3><a class="link-more" href="<?= h(url('scan_history')) ?>?type=image">View All →</a></div>
  <div class="table-scroll">
    <table class="data-table">
      <thead><tr><th>File Name</th><th>Date &amp; Time</th><th>Result</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td class="wrap"><?= h($r['target']) ?></td>
            <td><?= h(fmt_ts($r['created_at'])) ?></td>
            <td><?= h(scan_label('image', $r['result'])) ?></td>
            <td><?= scan_pill($r['result']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td class="empty-row" colspan="4">No image scans in this session yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php page_end(['image-scanner']); ?>
