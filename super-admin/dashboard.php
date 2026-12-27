<?php
require_once __DIR__ . '/../config/functions.php';
require_role('super');
ensure_pending_email_column();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $hospitalId = (int)($_POST['hospital_id'] ?? 0);
    $userId = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($userId > 0 && in_array($action, ['approve_email', 'reject_email'], true)) {
        $result = handle_email_change_action($userId, $action);
        flash($result['type'], $result['message']);
    } elseif ($hospitalId > 0) {
        if ($action === 'approve') {
            $pdo->prepare("UPDATE hospitals SET status = 'approved' WHERE id = ?")->execute([$hospitalId]);
            notify_hospital_status($hospitalId, 'approved');
            flash('success', 'Hospital approved.');
        } elseif ($action === 'reject') {
            $pdo->prepare("UPDATE hospitals SET status = 'rejected' WHERE id = ?")->execute([$hospitalId]);
            notify_hospital_status($hospitalId, 'rejected');
            flash('success', 'Hospital rejected.');
        }
    }
    redirect('/super-admin/dashboard.php');
}

$totalHospitals = (int)$pdo->query("SELECT COUNT(*) FROM hospitals")->fetchColumn();
$pendingHospitals = (int)$pdo->query("SELECT COUNT(*) FROM hospitals WHERE status = 'pending'")->fetchColumn();
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalBeds = (int)$pdo->query("SELECT COUNT(*) FROM beds")->fetchColumn();
$availableBeds = (int)$pdo->query("SELECT COUNT(*) FROM beds WHERE status = 'available'")->fetchColumn();

$pendingList = $pdo->query("SELECT * FROM hospitals WHERE status = 'pending' ORDER BY id DESC LIMIT 5")->fetchAll();
$pendingEmailChanges = $pdo->query("
    SELECT u.id, u.name, u.email, u.pending_email, h.name AS hospital_name
    FROM users u
    LEFT JOIN hospitals h ON h.id = u.hospital_id
    WHERE u.role = 'hospital' AND u.pending_email IS NOT NULL
    ORDER BY u.id DESC LIMIT 5
")->fetchAll();

$recentBookings = $pdo->query("
    SELECT b.*, h.name AS hospital_name, c.name AS category_name
    FROM bookings b
    JOIN hospitals h ON h.id = b.hospital_id
    JOIN bed_categories c ON c.id = b.category_id
    ORDER BY b.id DESC LIMIT 6
")->fetchAll();

$active = 'dashboard';
$role = 'super';
$pageTitle = 'Super Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <div class="main">
    <h1>Platform Overview</h1>
    <p class="lede">Hospital approvals, bed counts, and recent bookings.</p>

    <div class="stat-grid">
      <div class="stat-card">
        <div class="label">Total Hospitals</div>
        <div class="num"><?php echo $totalHospitals; ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Pending Approvals</div>
        <div class="num" style="color: var(--amber);"><?php echo $pendingHospitals; ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Total Patients</div>
        <div class="num" style="color: var(--teal);"><?php echo $totalUsers; ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Available Beds</div>
        <div class="num" style="color: var(--teal);"><?php echo $availableBeds; ?> / <?php echo $totalBeds; ?></div>
      </div>
    </div>

    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
        <h3 style="margin: 0;">Pending Hospital Approvals</h3>
        <a class="btn btn-sm" href="<?php echo BASE_URL; ?>/super-admin/pending-hospitals.php">View all &rarr;</a>
      </div>

      <?php if (empty($pendingList)): ?>
        <div class="empty">
          <h4>No pending approvals</h4>
          <p>All hospital registrations have been reviewed.</p>
        </div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Hospital Name</th>
              <th>City</th>
              <th>Type</th>
              <th>License</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pendingList as $h): ?>
              <tr>
                <td><strong><?php echo esc($h['name']); ?></strong></td>
                <td><?php echo esc($h['city']); ?></td>
                <td><?php echo esc($h['type']); ?></td>
                <td>
                  <?php if (!empty($h['license_file'])): ?>
                    <a href="<?php echo BASE_URL; ?>/assets/images/uploads/license_docs/<?php echo rawurlencode($h['license_file']); ?>" target="_blank" style="color: var(--teal); font-weight: 500;">View License</a>
                  <?php else: ?>
                    <span style="color: var(--ink-soft);">None</span>
                  <?php endif; ?>
                </td>
                <td class="table-actions">
                  <form method="post" style="display: inline;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="hospital_id" value="<?php echo $h['id']; ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="btn btn-sm btn-primary" type="submit">Approve</button>
                  </form>
                  <form method="post" style="display: inline;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="hospital_id" value="<?php echo $h['id']; ?>">
                    <input type="hidden" name="action" value="reject">
                    <button class="btn btn-sm btn-outline" type="submit" data-confirm="Reject this hospital registration?">Reject</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <?php if (!empty($pendingEmailChanges)): ?>
      <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
          <h3 style="margin: 0;">Pending Email Change Requests</h3>
          <a class="btn btn-sm" href="<?php echo BASE_URL; ?>/super-admin/pending-hospitals.php">View all &rarr;</a>
        </div>
        <table>
          <thead>
            <tr>
              <th>Hospital</th>
              <th>Current Email</th>
              <th>Requested Email</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pendingEmailChanges as $req): ?>
              <tr>
                <td><strong><?php echo esc($req['hospital_name'] ?: $req['name']); ?></strong></td>
                <td style="font-family: var(--font-mono); font-size: 12px;"><?php echo esc($req['email']); ?></td>
                <td style="font-family: var(--font-mono); font-size: 12px; color: var(--teal);"><?php echo esc($req['pending_email']); ?></td>
                <td class="table-actions">
                  <form method="post" style="display: inline;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="user_id" value="<?php echo $req['id']; ?>">
                    <input type="hidden" name="action" value="approve_email">
                    <button class="btn btn-sm btn-primary" type="submit">Approve</button>
                  </form>
                  <form method="post" style="display: inline;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="user_id" value="<?php echo $req['id']; ?>">
                    <input type="hidden" name="action" value="reject_email">
                    <button class="btn btn-sm btn-outline" type="submit" data-confirm="Reject this email change request?">Reject</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
        <h3 style="margin: 0;">Recent Bookings</h3>
        <a class="btn btn-sm" href="<?php echo BASE_URL; ?>/super-admin/patient-history.php">View history &rarr;</a>
      </div>

      <?php if (empty($recentBookings)): ?>
        <div class="empty">
          <h4>No recent bookings</h4>
        </div>
      <?php else: ?>
        <table>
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
            <?php foreach ($recentBookings as $b): ?>
              <tr>
                <td><strong><?php echo esc($b['patient_name']); ?></strong></td>
                <td><?php echo esc($b['hospital_name']); ?></td>
                <td><?php echo esc($b['category_name']); ?></td>
                <td><?php echo esc($b['booking_date']); ?></td>
                <td><?php echo badge($b['status']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
