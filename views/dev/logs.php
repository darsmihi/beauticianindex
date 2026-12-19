<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow, noarchive">
  <title>Private Diagnostics</title>
  <style>
    :root { color-scheme: light only; }
    * { box-sizing: border-box; }
    body {
      margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
      background: #f8fafc; color: #1e293b; font-size: 14px; line-height: 1.5;
    }
    .wrap { max-width: 1280px; margin: 0 auto; padding: 20px 16px 48px; }
    .topbar {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
      gap: 12px; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #e2e8f0;
    }
    .title { font-size: 1.15rem; font-weight: 700; color: #0f172a; margin: 0; }
    .meta { font-size: .8rem; color: #64748b; }
    .badge {
      display: inline-block; padding: 2px 8px; border-radius: 999px;
      font-size: .72rem; font-weight: 600; letter-spacing: .02em;
    }
    .badge-ok { background: #dcfce7; color: #166534; }
    .badge-warn { background: #fef3c7; color: #92400e; }
    .badge-err { background: #fee2e2; color: #991b1b; }
    .badge-crit { background: #991b1b; color: #fff; }
    .badge-info { background: #e0f2fe; color: #075985; }
    .badge-muted { background: #f1f5f9; color: #475569; }
    .card {
      background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
      box-shadow: 0 1px 4px rgba(15, 23, 42, .04);
    }
    .login-box { max-width: 380px; margin: 14vh auto 0; padding: 28px 24px; }
    input[type="text"], input[type="password"], select {
      padding: 8px 11px; border: 1px solid #cbd5e1; border-radius: 8px;
      font-size: 14px; background: #fff; color: #0f172a;
    }
    input:focus, select:focus { outline: 2px solid #9d174d33; border-color: #9d174d; }
    .btn {
      display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px;
      border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #1e293b;
      font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none;
    }
    .btn:hover { background: #f1f5f9; }
    .btn-primary { background: #9d174d; color: #fff; border-color: #9d174d; }
    .btn-primary:hover { background: #831843; }
    .btn-danger { color: #991b1b; border-color: #fecaca; background: #fef2f2; }
    .btn-danger:hover { background: #fee2e2; }
    .tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .tab {
      padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 600;
      text-decoration: none; color: #475569; background: #fff; border: 1px solid #e2e8f0;
    }
    .tab.active { background: #9d174d; color: #fff; border-color: #9d174d; }
    .filters {
      display: flex; flex-wrap: wrap; gap: 8px; align-items: center;
      padding: 12px 14px; margin-bottom: 14px;
    }
    .notice {
      padding: 10px 14px; border-radius: 8px; margin-bottom: 14px;
      background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-weight: 500;
    }
    .errbox {
      padding: 10px 12px; border-radius: 8px; margin-bottom: 12px;
      background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 13px;
    }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { padding: 9px 10px; border-bottom: 1px solid #f1f5f9; text-align: left; vertical-align: top; }
    th { background: #f8fafc; color: #475569; font-weight: 600; white-space: nowrap; }
    tr:hover td { background: #fafafa; }
    code, pre { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; }
    details pre {
      margin: 6px 0 0; padding: 10px; background: #f8fafc; border: 1px solid #e2e8f0;
      border-radius: 6px; overflow-x: auto; max-width: 680px; white-space: pre-wrap; word-break: break-word;
    }
    .empty { padding: 40px 20px; text-align: center; color: #64748b; }
  </style>
</head>
<body>
<?php if (($authMode ?? '') === 'login'): ?>
  <div class="card login-box">
    <h1 class="title" style="margin-bottom:6px">Restricted Access</h1>
    <p class="meta" style="margin:0 0 18px">Enter your private developer key to continue.</p>
    <?php if (!empty($loginError)): ?>
      <div class="errbox"><?= h($loginError) ?></div>
    <?php endif; ?>
    <form method="POST" action="<?= h($viewerBaseUrl) ?>">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="login">
      <div style="margin-bottom:14px">
        <input type="password" name="dev_key" placeholder="Developer key" required autofocus style="width:100%">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Unlock</button>
    </form>
  </div>
<?php else: ?>
  <div class="wrap">
    <div class="topbar">
      <div>
        <h1 class="title">Beautician Index — Private Developer Logs</h1>
        <div class="meta">
          Storage: <code><?= h($logDir) ?></code>
          <?php if ($isOutsideRoot): ?>
            <span class="badge badge-ok">Outside Webroot</span>
          <?php else: ?>
            <span class="badge badge-warn">Protected Local Storage</span>
          <?php endif; ?>
          · Retention: <?= (int)$retentionDays ?> days
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="POST" action="<?= h($viewerBaseUrl) ?>">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="download">
          <input type="hidden" name="stream" value="<?= h($stream) ?>">
          <input type="hidden" name="date" value="<?= h($date) ?>">
          <button type="submit" class="btn">Download .jsonl</button>
        </form>
        <form method="POST" action="<?= h($viewerBaseUrl) ?>" onsubmit="return confirm('Delete log files older than 30 days?');">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="prune">
          <input type="hidden" name="days" value="30">
          <input type="hidden" name="stream" value="<?= h($stream) ?>">
          <input type="hidden" name="date" value="<?= h($date) ?>">
          <button type="submit" class="btn btn-danger">Prune &gt;30d</button>
        </form>
        <form method="POST" action="<?= h($viewerBaseUrl) ?>">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="logout">
          <button type="submit" class="btn">Lock &amp; Exit</button>
        </form>
      </div>
    </div>

    <?php if (!empty($notice)): ?>
      <div class="notice"><?= h($notice) ?></div>
    <?php endif; ?>

    <div class="tabs">
      <?php foreach (Logger::STREAMS as $s): ?>
        <a class="tab <?= $stream === $s ? 'active' : '' ?>"
           href="<?= h($viewerBaseUrl . '&stream=' . urlencode($s)) ?>">
          <?= h(ucfirst($s)) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <form method="GET" action="<?= h(APP_URL . 'index.php') ?>" class="card filters">
      <input type="hidden" name="page" value="<?= h(trim((string)(getenv('BI_DEV_LOG_SLUG') ?: 'dev_logs'))) ?>">
      <input type="hidden" name="stream" value="<?= h($stream) ?>">
      <select name="date" aria-label="Log date">
        <?php if (empty($dates)): ?>
          <option value="<?= h($date) ?>"><?= h($date) ?> (no entries)</option>
        <?php else: ?>
          <?php foreach ($dates as $d): ?>
            <option value="<?= h($d) ?>" <?= $date === $d ? 'selected' : '' ?>><?= h($d) ?></option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
      <select name="level" aria-label="Severity">
        <option value="">All Levels</option>
        <?php foreach (['CRITICAL', 'ERROR', 'WARNING', 'INFO'] as $lv): ?>
          <option value="<?= h($lv) ?>" <?= $level === $lv ? 'selected' : '' ?>><?= h($lv) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="q" value="<?= h($search) ?>" placeholder="Search REQ-ID, email, order ID, IP, text..." style="flex:1;min-width:220px">
      <button type="submit" class="btn btn-primary">Filter</button>
      <?php if ($search !== '' || $level !== ''): ?>
        <a class="btn" href="<?= h($viewerBaseUrl . '&stream=' . urlencode($stream) . '&date=' . urlencode($date)) ?>">Reset</a>
      <?php endif; ?>
    </form>

    <div class="card table-wrap">
      <?php if (empty($entries)): ?>
        <div class="empty">No log entries found for <strong><?= h($stream) ?></strong> on <strong><?= h($date) ?></strong>.</div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Time</th>
              <th>Level</th>
              <th>Req ID</th>
              <th>Message &amp; Context</th>
              <th>IP / User</th>
              <th>Route</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($entries as $e):
              $lv = strtoupper((string)($e['level'] ?? 'INFO'));
              $lvClass = match ($lv) {
                  'CRITICAL' => 'badge-crit',
                  'ERROR'    => 'badge-err',
                  'WARNING'  => 'badge-warn',
                  default    => 'badge-info',
              };
              $tsShort = substr((string)($e['ts'] ?? ''), 11, 8);
              $rid = (string)($e['req_id'] ?? '');
            ?>
            <tr>
              <td style="white-space:nowrap"><code><?= h($tsShort ?: (string)($e['ts'] ?? '')) ?></code></td>
              <td><span class="badge <?= $lvClass ?>"><?= h($lv) ?></span></td>
              <td style="white-space:nowrap">
                <?php if ($rid !== ''): ?>
                  <a href="<?= h($viewerBaseUrl . '&stream=' . urlencode($stream) . '&q=' . urlencode($rid)) ?>"
                     style="text-decoration:none;color:#9d174d"><code><?= h($rid) ?></code></a>
                <?php endif; ?>
              </td>
              <td>
                <div style="font-weight:500"><?= h((string)($e['msg'] ?? '')) ?></div>
                <?php if (!empty($e['ctx'])): ?>
                  <details>
                    <summary class="meta" style="cursor:pointer">View context</summary>
                    <pre><?= h(json_encode($e['ctx'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
                  </details>
                <?php endif; ?>
              </td>
              <td style="white-space:nowrap">
                <div><code><?= h((string)($e['ip'] ?? '')) ?></code></div>
                <?php if (!empty($e['uid'])): ?>
                  <div class="meta">uid <?= (int)$e['uid'] ?> (<?= h((string)($e['role'] ?? '')) ?>)</div>
                <?php endif; ?>
              </td>
              <td style="max-width:220px;word-break:break-all">
                <span class="badge badge-muted"><?= h((string)($e['method'] ?? '')) ?></span>
                <code><?= h((string)($e['uri'] ?? '')) ?></code>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
    <p class="meta" style="margin-top:10px">Showing <?= count($entries) ?> entry(ies) (max 300 per view). Passwords, secrets, tokens, and signatures are automatically redacted before writing.</p>
  </div>
<?php endif; ?>
</body>
</html>
