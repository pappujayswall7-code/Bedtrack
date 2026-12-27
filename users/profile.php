<?php
require_once __DIR__ . '/../config/functions.php';
require_role('user');
$u = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $blood = trim($_POST['blood_group'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $emergency = trim($_POST['emergency'] ?? '');
    $newPass = $_POST['new_password'] ?? '';
    $oldEmail = $u['email'];
    $emailChanged = strcasecmp($newEmail, $oldEmail) !== 0;

    if ($name === '') $errors[] = 'Name cannot be empty.';
    if ($emailChanged) {
        $emailError = validate_email_address($newEmail);
        if ($emailError !== null) {
            $errors[] = $emailError;
        } elseif (email_in_use($newEmail, $u['id'])) {
            $errors[] = 'An account with that email already exists.';
        }
    }
    if ($phone !== '' && !validate_phone($phone)) {
        $errors[] = 'Please enter a valid 10-digit primary phone number.';
    }
    if ($emergency !== '' && !validate_phone($emergency)) {
        $errors[] = 'Please enter a valid 10-digit emergency contact number.';
    }
    if ($phone !== '' && $emergency !== '' && $phone === $emergency) {
        $errors[] = 'Emergency contact number must be different from your primary phone number.';
    }
    if ($blood !== '' && !validate_blood_group($blood)) {
        $errors[] = 'Invalid blood group selected.';
    }

    if (empty($errors)) {
        $targetEmail = $emailChanged ? $newEmail : $oldEmail;
        if ($newPass !== '') {
            if (strlen($newPass) < 6) {
                $errors[] = 'New password must be at least 6 characters.';
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, blood_group=?, address=?, emergency_contact=?, password=? WHERE id=?");
                $stmt->execute([$name, $targetEmail, $phone, $blood, $address, $emergency, password_hash($newPass, PASSWORD_DEFAULT), $u['id']]);
                send_email(
                    $targetEmail,
                    'Password Changed - BedTrack',
                    "Hello {$name},\n\nYour BedTrack account password was just updated. If you did not make this change, please contact support immediately.\n\nBedTrack"
                );
            }
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, blood_group=?, address=?, emergency_contact=? WHERE id=?");
            $stmt->execute([$name, $targetEmail, $phone, $blood, $address, $emergency, $u['id']]);
        }
        if (empty($errors)) {
            if ($emailChanged) {
                send_email(
                    $oldEmail,
                    'Email Address Changed - BedTrack',
                    "Hello {$name},\n\nYour BedTrack account email was changed from {$oldEmail} to {$newEmail}.\n\nBedTrack"
                );
                send_email(
                    $newEmail,
                    'Email Address Updated - BedTrack',
                    "Hello {$name},\n\nYour BedTrack account email has been updated to {$newEmail}.\n\nBedTrack"
                );
            }
            flash('success', 'Profile updated.');
            redirect('/users/profile.php');
        }
    }

    $u['name'] = $name;
    $u['email'] = $newEmail !== '' ? $newEmail : $oldEmail;
    $u['phone'] = $phone;
    $u['blood_group'] = $blood;
    $u['address'] = $address;
    $u['emergency_contact'] = $emergency;
}

$active = 'profile';
$pageTitle = 'Profile';
include __DIR__ . '/../includes/patient-head.php';
include __DIR__ . '/../includes/patient-nav.php';
include __DIR__ . '/../includes/patient-main-open.php';
?>
    <div class="page-head">
      <h1 class="page-title">Profile</h1>
      <p class="page-sub">Keep your contact details up to date.</p>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-error alert-narrow">
        <p>Please correct the following:</p>
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?php echo esc($e); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="panel panel-narrow">
      <div class="panel-head">
        <h2>Personal &amp; Contact Details</h2>
      </div>

      <form method="post" class="panel-body form-stack">
        <?php echo csrf_field(); ?>

        <div>
          <label class="form-label">Full Name</label>
          <input type="text" name="name" value="<?php echo esc($u['name']); ?>" required class="form-control">
        </div>

        <div>
          <label class="form-label">Email Address</label>
          <input type="email" name="email" value="<?php echo esc($u['email']); ?>" required class="form-control">
        </div>

        <div class="form-grid-2">
          <div>
            <label class="form-label">Phone Number (10 digits)</label>
            <input type="text" name="phone" value="<?php echo esc($u['phone'] ?? ''); ?>" maxlength="10" pattern="[0-9]{10}" placeholder="98XXXXXXXX" class="form-control">
          </div>
          <div>
            <label class="form-label">Blood Group</label>
            <input type="text" name="blood_group" value="<?php echo esc($u['blood_group'] ?? ''); ?>" placeholder="e.g. O+, A+, B-" class="form-control">
          </div>
        </div>

        <div>
          <label class="form-label">Address</label>
          <input type="text" name="address" value="<?php echo esc($u['address'] ?? ''); ?>" placeholder="Street, City, Ward No." class="form-control">
        </div>

        <div>
          <label class="form-label">Emergency Contact (10 digits)</label>
          <input type="text" name="emergency" value="<?php echo esc($u['emergency_contact'] ?? ''); ?>" maxlength="10" pattern="[0-9]{10}" placeholder="98XXXXXXXX" class="form-control">
        </div>

        <div class="form-section">
          <h3>Change Password (Optional)</h3>
          <p class="form-help" style="margin-bottom: 10px;">Leave blank to keep your current password.</p>
          <div class="password-field-wrapper">
            <input type="password" name="new_password" placeholder="New password (min. 6 characters)" class="form-control">
          </div>
        </div>

        <div>
          <button type="submit" class="btn btn-primary btn-lg">Save changes</button>
        </div>
      </form>
    </div>
<?php include __DIR__ . '/../includes/patient-foot.php'; ?>
