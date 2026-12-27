<?php
require_once __DIR__ . '/../config/functions.php';
require_role('user');
$u = current_user();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
$stmt->execute([$u['id']]);
$totalBookings = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'pending'");
$stmt->execute([$u['id']]);
$pendingBookings = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'accepted'");
$stmt->execute([$u['id']]);
$activeBookings = (int)$stmt->fetchColumn();

$approvedHospitals = (int)$pdo->query("SELECT COUNT(*) FROM hospitals WHERE status = 'approved'")->fetchColumn();

$stmt = $pdo->prepare("
  SELECT b.*, h.name AS hospital_name, c.name AS category_name
  FROM bookings b
  JOIN hospitals h ON h.id = b.hospital_id
  JOIN bed_categories c ON c.id = b.category_id
  WHERE b.user_id = ?
  ORDER BY b.id DESC LIMIT 5
");
$stmt->execute([$u['id']]);
$recent = $stmt->fetchAll();

$firstName = explode(' ', $u['name'])[0];
$active = 'dashboard';
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/patient-head.php';
include __DIR__ . '/../includes/patient-nav.php';
include __DIR__ . '/../includes/patient-main-open.php';
?>
    <div class="page-head">
      <h1 class="page-title">Welcome back, <?php echo esc($firstName); ?></h1>
      <p class="page-sub">Overview of your bed bookings.</p>
    </div>

    <div class="stat-grid">
      <div class="stat-card">
        <p class="stat-label">Total Bookings</p>
        <p class="stat-num"><?php echo $totalBookings; ?></p>
      </div>
      <div class="stat-card">
        <p class="stat-label">Pending</p>
        <p class="stat-num accent"><?php echo $pendingBookings; ?></p>
      </div>
      <div class="stat-card">
        <p class="stat-label">Active / Accepted</p>
        <p class="stat-num"><?php echo $activeBookings; ?></p>
      </div>
      <div class="stat-card">
        <p class="stat-label">Approved Hospitals</p>
        <p class="stat-num"><?php echo $approvedHospitals; ?></p>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <h2>Recent bookings</h2>
        <a href="<?php echo BASE_URL; ?>/users/my-bookings.php" class="text-link">View all &rarr;</a>
      </div>
      <?php if (empty($recent)): ?>
        <div class="empty-box-inner">
          <h4>No bookings yet</h4>
          <p>Browse hospitals and book a bed when you need one.</p>
          <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/users/hospitals.php">Browse hospitals</a>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="booking-table">
            <thead>
              <tr>
                <th>Patient</th>
                <th>Hospital</th>
                <th>Category</th>
                <th>Date</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recent as $b): ?>
              <tr>
                <td>
                  <?php echo esc($b['patient_name']); ?>
                  <?php if ($b['booking_for'] === 'other'): ?>
                    <span class="cell-note">(by attendant)</span>
                  <?php endif; ?>
                </td>
                <td class="cell-soft"><?php echo esc($b['hospital_name']); ?></td>
                <td class="cell-soft"><?php echo esc($b['category_name']); ?></td>
                <td class="cell-soft"><?php echo esc($b['booking_date']); ?></td>
                <td><?php echo status_pill($b['status']); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="action-row">
      <a class="btn btn-primary btn-lg" href="<?php echo BASE_URL; ?>/users/hospitals.php">Book a bed</a>
    </div>
<?php include __DIR__ . '/../includes/patient-foot.php'; ?>
