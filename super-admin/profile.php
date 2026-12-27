<?php
require_once __DIR__ . '/../config/functions.php';
require_role('super');

$currentUser = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    $oldEmail = $currentUser['email'];
    $emailChanged = strcasecmp($newEmail, $oldEmail) !== 0;

    if ($name === '') {
        $errors[] = 'Name cannot be empty.';
    }

    if ($emailChanged) {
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
        $targetEmail = $emailChanged ? $newEmail : $oldEmail;
        if ($newPass !== '') {
            $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ? WHERE id = ?")
                ->execute([$name, $targetEmail, password_hash($newPass, PASSWORD_DEFAULT), $currentUser['id']]);
            send_email(
                $targetEmail,
                'Password Changed - BedTrack',
                "Hello {$name},\n\nYour BedTrack super admin password was updated.\n\nBedTrack"
            );
        } else {
            $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?")
                ->execute([$name, $targetEmail, $currentUser['id']]);
        }

        if ($emailChanged) {
            send_email(
                $oldEmail,
                'Email Address Changed - BedTrack',
                "Hello {$name},\n\nYour BedTrack super admin email was changed from {$oldEmail} to {$newEmail}.\n\nBedTrack"
            );
            send_email(
                $newEmail,
                'Email Address Updated - BedTrack',
                "Hello {$name},\n\nYour BedTrack super admin email has been updated to {$newEmail}.\n\nBedTrack"
            );
        }

        flash('success', 'Account updated.');
        redirect('/super-admin/profile.php');
    }

    $currentUser['name'] = $name;
    $currentUser['email'] = $newEmail !== '' ? $newEmail : $oldEmail;
}

$active = 'profile';
$role = 'super';
$pageTitle = 'Account';
include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <div class="main">
    <h1>Account Settings</h1>
    <p class="lede">Update your super admin name, email, or password.</p>

    <?php if (!empty($errors)): ?>
      <div class="field error" style="margin-bottom: 14px;">
        <?php foreach ($errors as $error): ?>
          <?php echo esc($error); ?><br>
        <?php endforeach; ?>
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
          <input type="email" name="email" required value="<?php echo esc($currentUser['email']); ?>">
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
