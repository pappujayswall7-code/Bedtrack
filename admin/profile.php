<?php
require_once __DIR__ . '/../config/functions.php';
require_role('hospital');
ensure_pending_email_column();

$currentUser = current_user();
$hospital = hospital_by_id((int)$currentUser['hospital_id']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'cancel_email') {
        $pdo->prepare("UPDATE users SET pending_email = NULL WHERE id = ?")->execute([$currentUser['id']]);
        flash('success', 'Pending email change request cancelled.');
        redirect('/admin/profile.php');
    }

    $name = trim($_POST['name'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    $oldEmail = $currentUser['email'];
    $emailRequested = strcasecmp($newEmail, $oldEmail) !== 0;

    if ($name === '') {
        $errors[] = 'Name cannot be empty.';
    }

    if ($emailRequested) {
        $emailError = validate_email_address($newEmail);
        if ($emailError !== null) {
            $errors[] = $emailError;
        } elseif (email_in_use($newEmail, $currentUser['id'])) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    if ($newPass !== '' && strlen($newPass) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    }

    if (empty($errors)) {
        if ($newPass !== '') {
            $pdo->prepare("UPDATE users SET name = ?, password = ? WHERE id = ?")
                ->execute([$name, password_hash($newPass, PASSWORD_DEFAULT), $currentUser['id']]);
            send_email(
                $oldEmail,
                'Password Changed - BedTrack',
                "Hello {$name},\n\nYour BedTrack hospital admin password was updated.\n\nBedTrack"
            );
        } else {
            $pdo->prepare("UPDATE users SET name = ? WHERE id = ?")->execute([$name, $currentUser['id']]);
        }

        if ($emailRequested) {
            $pdo->prepare("UPDATE users SET pending_email = ? WHERE id = ?")->execute([$newEmail, $currentUser['id']]);
            $hospName = $hospital['name'] ?? 'Hospital';
            notify_super_admins(
                'Hospital Email Change Request - BedTrack',
                "Hello,\n\n{$hospName} ({$name}) requested an email change:\n"
                . "Current Email: {$oldEmail}\nRequested Email: {$newEmail}\n\n"
                . "Please approve or reject this request in Hospital Approvals.\n\nBedTrack"
            );
            flash('success', 'Account updated. Your email change request has been sent to the super admin for approval.');
        } else {
            flash('success', 'Account updated.');
        }

        redirect('/admin/profile.php');
    }

    $currentUser['name'] = $name;
}

$active = 'profile';
$role = 'hospital';
$pageTitle = 'Account';
include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <div class="main">
    <h1>Account Settings</h1>
    <p class="lede">Update your hospital admin name, email, or password.</p>

    <?php if (!empty($errors)): ?>
      <div class="field error" style="margin-bottom: 14px;">
        <?php foreach ($errors as $error): ?>
          <?php echo esc($error); ?><br>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($currentUser['pending_email'])): ?>
      <div class="card" style="max-width: 480px; border-color: #f5d99b; background: #fdfbf7;">
        <p style="margin: 0 0 10px; font-size: 14px; color: #7a520a;">
          Pending email change to <strong><?php echo esc($currentUser['pending_email']); ?></strong> (waiting for super admin approval).
        </p>
        <form method="post" style="margin: 0;">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="cancel_email">
          <button type="submit" class="btn btn-sm btn-outline">Cancel request</button>
        </form>
      </div>
    <?php endif; ?>

    <div class="card" style="max-width: 480px;">
      <form method="post">
        <?php echo csrf_field(); ?>

        <div class="field">
          <label>Full name</label>
          <input type="text" name="name" required value="<?php echo esc($currentUser['name']); ?>">
        </div>

        <div class="field">
          <label>Email</label>
          <input type="email" name="email" required value="<?php echo esc($_POST['email'] ?? $currentUser['email']); ?>">
          <small>Changing your hospital email requires super admin approval before it takes effect.</small>
        </div>

        <div class="field">
          <label>New password (optional)</label>
          <div class="password-field-wrapper">
            <input type="password" name="new_password" placeholder="Leave blank to keep current password">
          </div>
        </div>

        <button class="btn btn-primary" type="submit">Save changes</button>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
