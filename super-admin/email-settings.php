<?php
require_once __DIR__ . '/../config/functions.php';
require_role('super');

$currentUser = current_user();
$settings = get_mail_settings();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_settings') {
        $host = trim($_POST['host'] ?? 'smtp.gmail.com');
        $port = (int)($_POST['port'] ?? 587);
        $user = trim($_POST['user'] ?? '');
        $pass = (string)($_POST['pass'] ?? '');
        $fromName = trim($_POST['from_name'] ?? 'BedTrack');

        if ($host === '') {
            $errors[] = 'SMTP host is required.';
        }
        if ($port < 1 || $port > 65535) {
            $errors[] = 'Please enter a valid SMTP port (e.g. 587 or 465).';
        }
        if ($user !== '') {
            $emailErr = validate_email_address($user);
            if ($emailErr !== null) {
                $errors[] = $emailErr;
            }
        }

        if (empty($errors)) {
            $newSettings = [
                'host' => $host,
                'port' => $port,
                'user' => $user,
                'pass' => $pass !== '' ? $pass : $settings['pass'],
                'from_name' => $fromName !== '' ? $fromName : 'BedTrack',
            ];

            if (save_mail_settings($newSettings)) {
                flash('success', 'Email settings saved.');
                redirect('/super-admin/email-settings.php');
            } else {
                $errors[] = 'Could not save settings to config/mail_settings.json.';
            }
        }
    } elseif ($action === 'test_email') {
        $testTo = trim($_POST['test_to'] ?? '');
        $emailErr = validate_email_address($testTo);
        if ($emailErr !== null) {
            flash('error', $emailErr);
        } else {
            $errMsg = '';
            $sent = send_email(
                $testTo,
                'BedTrack Test Email',
                "Hello,\n\nThis is a test email from BedTrack confirming your SMTP settings work.\n\nBedTrack",
                $errMsg
            );
            if ($sent) {
                flash('success', "Test email sent to {$testTo}.");
            } else {
                flash('error', 'Failed to send test email: ' . ($errMsg ?: 'Check logs/mail.log.'));
            }
        }
        redirect('/super-admin/email-settings.php');
    } elseif ($action === 'clear_log') {
        $logFile = __DIR__ . '/../logs/mail.log';
        if (is_file($logFile)) {
            @file_put_contents($logFile, '');
        }
        flash('success', 'Email log cleared.');
        redirect('/super-admin/email-settings.php');
    }
}

$logLines = [];
$logFile = __DIR__ . '/../logs/mail.log';
if (is_file($logFile)) {
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($lines)) {
        $logLines = array_slice(array_reverse($lines), 0, 25);
    }
}

$active = 'email-settings';
$role = 'super';
$pageTitle = 'Email Settings';
include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <div class="main">
    <h1>Email Settings</h1>
    <p class="lede">Configure Gmail SMTP so booking and approval notifications are delivered to real inboxes.</p>

    <?php if (!empty($errors)): ?>
      <div class="field error" style="margin-bottom: 14px;">
        <?php foreach ($errors as $error): ?>
          <?php echo esc($error); ?><br>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px; margin-bottom: 20px;">
      <div class="card" style="margin-bottom: 0;">
        <h3>Gmail / SMTP Configuration</h3>
        <form method="post">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="save_settings">

          <div class="field">
            <label>SMTP Host</label>
            <input type="text" name="host" required value="<?php echo esc($settings['host']); ?>">
          </div>

          <div class="field">
            <label>SMTP Port</label>
            <input type="number" name="port" required value="<?php echo (int)$settings['port']; ?>">
            <small>Use 587 (TLS) or 465 (SSL) for Gmail.</small>
          </div>

          <div class="field">
            <label>Sender Gmail / SMTP Username</label>
            <input type="email" name="user" placeholder="youraccount@gmail.com" value="<?php echo esc($settings['user']); ?>">
          </div>

          <div class="field">
            <label>Google App Password</label>
            <div class="password-field-wrapper">
              <input type="password" name="pass" placeholder="<?php echo $settings['pass'] !== '' ? 'Saved (leave blank to keep)' : '16-character App Password'; ?>">
            </div>
            <small>Create an App Password in Google Account &rarr; Security &rarr; 2-Step Verification.</small>
          </div>

          <div class="field">
            <label>Sender Name</label>
            <input type="text" name="from_name" value="<?php echo esc($settings['from_name']); ?>">
          </div>

          <button class="btn btn-primary" type="submit">Save settings</button>
        </form>
      </div>

      <div class="card" style="margin-bottom: 0;">
        <h3>Send Test Email</h3>
        <p style="font-size: 13px; color: var(--ink-soft); margin-bottom: 14px;">
          Save your SMTP settings first, then send a test message to verify delivery.
        </p>
        <form method="post">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="test_email">

          <div class="field">
            <label>Recipient Email</label>
            <input type="email" name="test_to" required placeholder="recipient@gmail.com" value="<?php echo esc($settings['user'] ?: $currentUser['email']); ?>">
          </div>

          <button class="btn btn-primary" type="submit">Send test email</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
        <h3 style="margin: 0;">Recent Email Log</h3>
        <?php if (!empty($logLines)): ?>
          <form method="post" style="margin: 0;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="clear_log">
            <button class="btn btn-sm btn-outline" type="submit">Clear log</button>
          </form>
        <?php endif; ?>
      </div>

      <?php if (empty($logLines)): ?>
        <p style="color: var(--ink-soft); font-size: 13px; margin: 0;">No email logs yet.</p>
      <?php else: ?>
        <pre style="background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 12px; font-size: 12px; overflow-x: auto; margin: 0; line-height: 1.5;"><?php echo esc(implode("\n", $logLines)); ?></pre>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
