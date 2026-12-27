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
        $stmt = $pdo->prepare("SELECT name FROM hospitals WHERE id = ?");
        $stmt->execute([$hospitalId]);
        $hospital = $stmt->fetch();

        if ($hospital) {
            if ($action === 'approve') {
                $pdo->prepare("UPDATE hospitals SET status = 'approved' WHERE id = ?")->execute([$hospitalId]);
                notify_hospital_status($hospitalId, 'approved');
                flash('success', "Hospital '{$hospital['name']}' approved.");
            } elseif ($action === 'reject') {
                $pdo->prepare("UPDATE hospitals SET status = 'rejected' WHERE id = ?")->execute([$hospitalId]);
                notify_hospital_status($hospitalId, 'rejected');
                flash('success', "Hospital '{$hospital['name']}' rejected.");
            }
        }
    }
    redirect('/super-admin/pending-hospitals.php');
}

$pendingHospitals = $pdo->query("SELECT * FROM hospitals WHERE status = 'pending' ORDER BY id DESC")->fetchAll();
$pendingEmailChanges = $pdo->query("
    SELECT u.id, u.name, u.email, u.pending_email, h.name AS hospital_name
    FROM users u
    LEFT JOIN hospitals h ON h.id = u.hospital_id
    WHERE u.role = 'hospital' AND u.pending_email IS NOT NULL
    ORDER BY u.id DESC
")->fetchAll();

$active = 'approvals';
$role = 'super';
$pageTitle = 'Hospital Approvals';
include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <div class="main">
    <h1>Hospital Approvals</h1>
    <p class="lede">Review uploaded licenses before approving hospital accounts.</p>

    <?php if (empty($pendingHospitals)): ?>
      <div class="empty">
        <h4>No pending applications</h4>
        <p>All hospital registrations have been reviewed.</p>
      </div>
    <?php else: ?>
      <div class="card">
        <table>
          <thead>
            <tr>
              <th>Hospital Name</th>
              <th>City</th>
              <th>Type</th>
              <th>Specializations</th>
              <th>License</th>
              <th>Submitted</th>
              <th style="text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pendingHospitals as $h): ?>
              <tr>
                <td><strong><?php echo esc($h['name']); ?></strong></td>
                <td><?php echo esc($h['city']); ?></td>
                <td><?php echo esc($h['type']); ?></td>
                <td><?php echo esc($h['specializations'] ?: '—'); ?></td>
                <td>
                  <?php if (!empty($h['license_file'])): ?>
                    <a href="<?php echo BASE_URL; ?>/assets/images/uploads/license_docs/<?php echo rawurlencode($h['license_file']); ?>" target="_blank" style="color: var(--teal); font-weight: 500;">View License</a>
                  <?php else: ?>
                    <span style="color: var(--ink-soft);">None</span>
                  <?php endif; ?>
                </td>
                <td style="font-family: var(--font-mono); font-size: 12px; color: var(--ink-soft);">
                  <?php echo date('Y-m-d', strtotime($h['created_at'])); ?>
                </td>
                <td class="table-actions" style="justify-content: flex-end;">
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
      </div>
    <?php endif; ?>

    <h2 style="margin-top: 28px; margin-bottom: 10px;">Hospital Email Change Requests</h2>
    <?php if (empty($pendingEmailChanges)): ?>
      <div class="empty">
        <h4>No pending email changes</h4>
        <p>Hospital admins haven't requested any email changes.</p>
      </div>
    <?php else: ?>
      <div class="card">
        <table>
          <thead>
            <tr>
              <th>Hospital</th>
              <th>Admin</th>
              <th>Current Email</th>
              <th>Requested Email</th>
              <th style="text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pendingEmailChanges as $req): ?>
              <tr>
                <td><strong><?php echo esc($req['hospital_name'] ?: 'Hospital'); ?></strong></td>
                <td><?php echo esc($req['name']); ?></td>
                <td style="font-family: var(--font-mono); font-size: 12px;"><?php echo esc($req['email']); ?></td>
                <td style="font-family: var(--font-mono); font-size: 12px; color: var(--teal);"><?php echo esc($req['pending_email']); ?></td>
                <td class="table-actions" style="justify-content: flex-end;">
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
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
