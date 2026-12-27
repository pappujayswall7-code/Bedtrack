<?php
require_once __DIR__ . '/../config/functions.php';
require_role('user');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $stmt = $pdo->prepare("
            SELECT b.*, h.name AS hospital_name, c.name AS category_name
            FROM bookings b
            JOIN hospitals h ON h.id = b.hospital_id
            JOIN bed_categories c ON c.id = b.category_id
            WHERE b.id = ? AND b.user_id = ?
        ");
        $stmt->execute([$bookingId, $u['id']]);
        $booking = $stmt->fetch();
        if ($booking) {
            delete_booking($bookingId);
            notify_hospital_admins(
                (int)$booking['hospital_id'],
                'Booking Cancelled by Patient - BedTrack',
                "Hello,\n\nA patient has removed/cancelled their booking at {$booking['hospital_name']}:\n"
                . "Patient: {$booking['patient_name']}\nCategory: {$booking['category_name']}\nDate: {$booking['booking_date']}\nPrevious Status: {$booking['status']}\n\nBedTrack"
            );
            $msg = 'Booking removed from your history.';
            flash('success', $msg);
            if (is_ajax()) {
                json_response([
                    'success' => true,
                    'booking_id' => $bookingId,
                    'action' => 'delete',
                    'message' => $msg,
                ]);
            }
        } else {
            $msg = 'Booking not found.';
            flash('error', $msg);
            if (is_ajax()) {
                json_response(['success' => false, 'message' => $msg], 404);
            }
        }
    }
    redirect('/users/my-bookings.php');
}

$stmt = $pdo->prepare("
  SELECT b.*, h.name AS hospital_name, c.name AS category_name
  FROM bookings b
  JOIN hospitals h ON h.id = b.hospital_id
  JOIN bed_categories c ON c.id = b.category_id
  WHERE b.user_id = ?
  ORDER BY b.id DESC
");
$stmt->execute([$u['id']]);
$bookings = $stmt->fetchAll();

$active = 'bookings';
$pageTitle = 'My bookings';
include __DIR__ . '/../includes/patient-head.php';
include __DIR__ . '/../includes/patient-nav.php';
include __DIR__ . '/../includes/patient-main-open.php';
?>
    <div class="page-head">
      <h1 class="page-title">My bookings</h1>
      <p class="page-sub">All bed requests you've submitted.</p>
    </div>

    <?php if (empty($bookings)): ?>
      <div class="empty-box">
        <h4>No bookings yet</h4>
        <p>Browse hospitals and book a bed when you need one.</p>
        <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/users/hospitals.php">Browse hospitals</a>
      </div>
    <?php else: ?>
      <div class="panel">
        <div class="table-wrap">
          <table class="booking-table">
            <thead>
              <tr>
                <th>Patient</th>
                <th>Hospital</th>
                <th>Category</th>
                <th>Contact</th>
                <th>Date</th>
                <th>Status</th>
                <th class="text-right">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bookings as $b): ?>
              <tr data-booking-id="<?php echo $b['id']; ?>">
                <td class="cell-strong">
                  <?php echo esc($b['patient_name']); ?>
                  <?php if ($b['booking_for'] === 'other'): ?>
                    <span class="cell-note">(by attendant)</span>
                  <?php endif; ?>
                </td>
                <td><?php echo esc($b['hospital_name']); ?></td>
                <td><?php echo esc($b['category_name']); ?></td>
                <td class="cell-mono"><?php echo esc($b['contact']); ?></td>
                <td class="cell-soft"><?php echo esc($b['booking_date']); ?></td>
                <td><?php echo status_pill($b['status']); ?></td>
                <td class="text-right nowrap">
                  <form method="post" class="ajax-form" data-type="booking" style="display:inline;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" data-confirm="Remove this booking from your history?" class="btn-link-danger">Remove</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
<?php include __DIR__ . '/../includes/patient-foot.php'; ?>
