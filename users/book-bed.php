<?php
require_once __DIR__ . '/../config/functions.php';
require_role('user');
$u = current_user();

$hospitalId = (int)($_GET['hospital_id'] ?? $_POST['hospital_id'] ?? 0);
$categoryId = (int)($_GET['category_id'] ?? $_POST['category_id'] ?? 0);
$bookingFor = 'self';
$patientName = $u['name'];
$contact = $u['phone'] ?? '';
$date = '';

$hospitals = $pdo->query("SELECT * FROM hospitals WHERE status = 'approved' ORDER BY name")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $hospitalId = (int)($_POST['hospital_id'] ?? 0);
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $bookingFor = ($_POST['booking_for'] ?? '') === 'other' ? 'other' : 'self';
    $patientName = trim($_POST['patient_name'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $date = trim($_POST['booking_date'] ?? '');

    $h = hospital_by_id($hospitalId);
    $c = category_by_id($categoryId);

    if (!$h || $h['status'] !== 'approved' || !$c || (int)$c['hospital_id'] !== $hospitalId) {
        $errors[] = 'Please choose a valid hospital and bed category.';
    }
    if ($patientName === '' || $contact === '' || $date === '') {
        $errors[] = 'Please fill in the patient name, contact number, and date.';
    } else {
        if (!validate_phone($contact)) {
            $errors[] = 'Please enter a valid 10-digit contact phone number.';
        }
        if (!validate_future_or_today_date($date)) {
            $errors[] = 'Booking date cannot be in the past. Please select today or a future date.';
        }
    }
    // Re-check live availability right before inserting the booking
    if (empty($errors) && available_count($categoryId) === 0) {
        $errors[] = 'No beds are currently available in that category. Please choose another category or hospital.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
          INSERT INTO bookings (user_id, hospital_id, category_id, patient_name, booking_for, contact, booking_date, status, created_at)
          VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$u['id'], $hospitalId, $categoryId, $patientName, $bookingFor, $contact, $date]);

        send_email(
            $u['email'],
            'Booking Request Submitted - BedTrack',
            "Hello {$u['name']},\n\nYour bed booking request has been submitted:\n"
            . "Hospital: {$h['name']}\nCategory: {$c['name']}\nPatient: {$patientName}\nDate: {$date}\n\n"
            . "You will receive an email once the hospital reviews your request.\n\nThank you,\nBedTrack"
        );
        notify_hospital_admins(
            $hospitalId,
            'New Bed Booking Request - BedTrack',
            "Hello,\n\nA new bed booking request has been submitted for {$h['name']}:\n"
            . "Patient: {$patientName} (" . ($bookingFor === 'other' ? 'by attendant' : 'self') . ")\n"
            . "Category: {$c['name']}\nContact: {$contact}\nDate Needed: {$date}\n\n"
            . "Please review this request in your Bookings panel.\n\nBedTrack"
        );

        flash('success', 'Booking request submitted. The hospital will review it shortly.');
        redirect('/users/my-bookings.php');
    }
}

$categories = $hospitalId ? categories_of_hospital($hospitalId) : [];

$active = 'hospitals';
$pageTitle = 'Book a bed';
include __DIR__ . '/../includes/patient-head.php';
include __DIR__ . '/../includes/patient-nav.php';
include __DIR__ . '/../includes/patient-main-open.php';
?>
    <div class="page-head">
      <a href="<?php echo BASE_URL; ?>/users/hospitals.php" class="back-link">&larr; Back to hospitals</a>
      <h1 class="page-title">Book a bed</h1>
      <p class="page-sub">Submit a booking request for the hospital to review.</p>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-error alert-narrow">
        <p>Please fix the following issues:</p>
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?php echo esc($e); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="panel panel-narrow">
      <div class="panel-head">
        <h2>Booking Details</h2>
      </div>

      <form method="post" id="bookingForm" class="panel-body form-stack">
        <?php echo csrf_field(); ?>

        <div>
          <label class="form-label" for="hospitalSelect">Select Hospital</label>
          <select name="hospital_id" id="hospitalSelect" required class="form-control"
                  onchange="window.location.href='<?php echo BASE_URL; ?>/users/book-bed.php?hospital_id='+encodeURIComponent(this.value)">
            <option value="">Choose a hospital</option>
            <?php foreach ($hospitals as $h): ?>
              <option value="<?php echo $h['id']; ?>" <?php echo $hospitalId == $h['id'] ? 'selected' : ''; ?>>
                <?php echo esc($h['name']); ?> — <?php echo esc($h['city']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if ($hospitalId): ?>
        <div>
          <label class="form-label" for="categorySelect">Bed Category</label>
          <select name="category_id" id="categorySelect" required class="form-control">
            <option value="">Select a bed category</option>
            <?php foreach ($categories as $c):
              $avail = available_count($c['id']);
            ?>
              <option value="<?php echo $c['id']; ?>" data-avail="<?php echo $avail; ?>" <?php echo $categoryId == $c['id'] ? 'selected' : ''; ?> <?php echo $avail === 0 ? 'disabled' : ''; ?>>
                <?php echo esc($c['name']); ?> (<?php echo $avail; ?> available)
              </option>
            <?php endforeach; ?>
          </select>
          <p id="categoryAvailHint" class="form-hint"></p>
        </div>

        <div>
          <span class="form-label">Booking For</span>
          <div class="radio-row">
            <label class="radio-option">
              <input type="radio" name="booking_for" value="self" <?php echo $bookingFor === 'self' ? 'checked' : ''; ?>>
              <span>Myself</span>
            </label>
            <label class="radio-option">
              <input type="radio" name="booking_for" value="other" <?php echo $bookingFor === 'other' ? 'checked' : ''; ?>>
              <span>Someone else (attendant)</span>
            </label>
          </div>
        </div>

        <div>
          <label class="form-label" for="patientNameInput">Patient Name</label>
          <input type="text" name="patient_name" id="patientNameInput" data-self-name="<?php echo esc($u['name']); ?>"
                 value="<?php echo esc($patientName); ?>" <?php echo $bookingFor === 'self' ? 'readonly' : ''; ?> required class="form-control">
        </div>

        <div class="form-grid-2">
          <div>
            <label class="form-label">Contact Number (10 digits)</label>
            <input type="text" name="contact" value="<?php echo esc($contact); ?>" maxlength="10" pattern="[0-9]{10}" required placeholder="98XXXXXXXX" class="form-control">
          </div>
          <div>
            <label class="form-label">Date Needed</label>
            <input type="date" name="booking_date" value="<?php echo esc($date); ?>" min="<?php echo date('Y-m-d'); ?>" required class="form-control">
          </div>
        </div>

        <div>
          <button type="submit" class="btn btn-primary btn-lg">Submit booking request</button>
        </div>
        <?php else: ?>
          <div class="alert-info">Please select a hospital above to view available bed categories.</div>
        <?php endif; ?>
      </form>
    </div>

    <script src="<?php echo asset_url('/assets/js/booking.js'); ?>"></script>
<?php include __DIR__ . '/../includes/patient-foot.php'; ?>
