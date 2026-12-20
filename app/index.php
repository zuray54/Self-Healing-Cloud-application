<?php
declare(strict_types=1);
session_start();

$crashFile = '/tmp/self-healing-cloud-crash.flag';
$isFailed = file_exists($crashFile);
$crashPasswordConfigured = getenv('CRASH_PASSWORD') !== false && getenv('CRASH_PASSWORD') !== '';
$csrfToken = $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Self-Healing Cloud | Control Panel</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="shell">
    <header class="topbar">
      <div class="brand">
        <div class="brand-mark">SH</div>
        <div>
          <p class="eyebrow">CLOUD RELIABILITY DEMO</p>
          <h1>Self-Healing Cloud</h1>
        </div>
      </div>
      <span class="top-tag">DETECT · HEAL · EXPLAIN</span>
    </header>

    <section class="hero">
      <div>
        <p class="eyebrow">APPLICATION OVERVIEW</p>
        <h2>Application health at a glance</h2>
        <p class="muted">A controlled failure demo for Kubernetes self-healing and incident explanation.</p>
      </div>
      <div class="status-card <?= $isFailed ? 'status-failed' : 'status-healthy' ?>">
        <span class="status-dot"></span>
        <div>
          <span class="status-label">CURRENT STATUS</span>
          <strong><?= $isFailed ? 'Failure simulated' : 'Healthy' ?></strong>
        </div>
      </div>
    </section>

    <section class="metrics">
      <article class="metric-card">
        <span class="metric-icon">01</span>
        <p class="metric-label">Application</p>
        <strong>PHP Web App</strong>
        <small>Docker container</small>
      </article>
      <article class="metric-card">
        <span class="metric-icon">02</span>
        <p class="metric-label">Orchestration</p>
        <strong>K3s / Kubernetes</strong>
        <small>Self-healing runtime</small>
      </article>
      <article class="metric-card">
        <span class="metric-icon">03</span>
        <p class="metric-label">Health endpoint</p>
        <strong>/health.php</strong>
        <small>Used by liveness probe</small>
      </article>
    </section>

    <section class="content-grid">
      <article class="panel">
        <div class="panel-heading">
          <div>
            <p class="eyebrow">CONTROLLED TEST</p>
            <h3>Crash simulation</h3>
          </div>
          <span class="pill <?= $isFailed ? 'pill-danger' : 'pill-ok' ?>">
            <?= $isFailed ? 'FAILURE ACTIVE' : 'READY' ?>
          </span>
        </div>
        <p class="panel-copy">
          Pressing this button creates a failure marker inside this container.
          Kubernetes' liveness probe will receive HTTP 500 from the health endpoint
          and restart the affected container after the configured probe threshold.
        </p>

        <?php if (!$crashPasswordConfigured): ?>
          <div class="notice notice-warning">
            Set the <code>CRASH_PASSWORD</code> environment variable before enabling the demo button.
          </div>
        <?php else: ?>
          <form action="crash.php" method="post" class="crash-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <label for="crash_password">Demo password</label>
            <input id="crash_password" name="crash_password" type="password"
                   autocomplete="current-password" placeholder="Enter demo password" required>
            <button class="button button-danger" type="submit"
                    onclick="return confirm('Trigger a controlled failure on the pod receiving this request?')">
              <span aria-hidden="true"></span> Crash Me
            </button>
          </form>
        <?php endif; ?>

        <div class="notice <?= $isFailed ? 'notice-danger' : 'notice-success' ?>">
          <strong><?= $isFailed ? 'Failure marker is active.' : 'Application is responding normally.' ?></strong>
          <span><?= $isFailed ? 'The liveness endpoint should now fail until Kubernetes restarts this container.' : 'The application is ready for the controlled demo.' ?></span>
        </div>
      </article>

      <aside class="panel panel-dark">
        <p class="eyebrow">AUTOMATED RECOVERY FLOW</p>
        <h3>What happens next?</h3>
        <ol class="flow-list">
          <li><span>1</span><div><strong>Detect</strong><small>Prometheus observes pod restart metrics.</small></div></li>
          <li><span>2</span><div><strong>Heal</strong><small>Kubernetes restarts the unhealthy container.</small></div></li>
          <li><span>3</span><div><strong>Explain</strong><small>Python analyses sanitised logs using an AI API.</small></div></li>
          <li><span>4</span><div><strong>Notify</strong><small>Telegram sends the explanation to the demo phone.</small></div></li>
        </ol>
      </aside>
    </section>

    <footer>
      <span>Self-Healing Cloud · Academic demonstration</span>
      <a href="health.php" target="_blank" rel="noopener">Open health endpoint ↗</a>
    </footer>
  </main>
</body>
</html>
