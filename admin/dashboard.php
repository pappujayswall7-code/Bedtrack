<?php
require_once __DIR__ . '/../config/functions.php';
require_role('hospital');

$currentUser = current_user();
$hospitalId = (int)$currentUser['hospital_id'];
$hospital = hospital_by_id($hospitalId);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_cover'])) {
    verify_csrf();

    $uploadErr = validate_file_upload(
        $_FILES['cover_photo'] ?? [],
        ['jpg', 'jpeg', 'png', 'webp'],
        5242880,
        ['image/jpeg', 'image/png', 'image/webp']
    );

    if ($uploadErr !== null) {
        flash('error', 'Cover photo error: ' . $uploadErr);
    } else {
        $uploadDir = __DIR__ . '/../assets/images/hospital_photos/' . $hospitalId;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $newFileName = random_filename('cover', $_FILES['cover_photo']['name']);
        $targetPath = $uploadDir . '/' . $newFileName;

        if (move_uploaded_file($_FILES['cover_photo']['tmp_name'], $targetPath)) {
            $oldPhoto = $hospital['cover_photo'] ?? '';
            if ($oldPhoto !== '' && is_file($uploadDir . '/' . $oldPhoto)) {
                @unlink($uploadDir . '/' . $oldPhoto);
            }
            $pdo->prepare("UPDATE hospitals SET cover_photo = ? WHERE id = ?")->execute([$newFileName, $hospitalId]);
            flash('success', 'Hospital cover photo updated.');
        } else {
            flash('error', 'Could not save the cover photo. Please try again.');
        }
    }

    redirect('/admin/dashboard.php');
}

$totalBeds = total_beds_of_hospital($hospitalId);
$availableBeds = available_beds_of_hospital($hospitalId);
$occupiedBeds = $totalBeds - $availableBeds;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE hospital_id = ? AND status = 'pending'");
$stmt->execute([$hospitalId]);
$pendingCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT b.*, c.name AS category_name
    FROM bookings b
    JOIN bed_categories c ON c.id = b.category_id
    WHERE b.hospital_id = ?
    ORDER BY b.id DESC
    LIMIT 6
");
$stmt->execute([$hospitalId]);
$recentBookings = $stmt->fetchAll();

$coverPhotoUrl = hospital_cover_photo($hospitalId, $hospital['cover_photo'] ?? '') ?: DEFAULT_HOSPITAL_COVER;

$active = 'dashboard';
$role = 'hospital';
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <div class="main">
    <h1><?php echo esc($hospital['name']); ?></h1>
    <p class="lede">Manage your hospital beds and booking requests.</p>

    <div class="card">
      <h3>Hospital cover photo</h3>
      <img class="hospital-detail-cover" src="<?php echo esc($coverPhotoUrl); ?>" alt="<?php echo esc($hospital['name']); ?> cover photo" style="margin-bottom: 16px;">

      <form method="post" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="upload_cover" value="1">

        <div class="field">
          <label>Choose a cover photo</label>
          <input type="file" name="cover_photo" accept=".jpg,.jpeg,.png,.webp" required>
          <small>JPG, PNG, or WEBP (max 5MB).</small>
        </div>

        <button type="submit" class="btn btn-primary">Upload cover photo</button>
      </form>
    </div>

    <div class="stat-grid">
      <div class="stat-card">
        <div class="label">Total beds</div>
        <div class="num"><?php echo $totalBeds; ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Available</div>
        <div class="num" style="color: var(--teal);"><?php echo $availableBeds; ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Occupied</div>
        <div class="num" style="color: var(--rust);"><?php echo $occupiedBeds; ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Pending requests</div>
        <div class="num" style="color: var(--amber);"><?php echo $pendingCount; ?></div>
      </div>
    </div>

    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
        <h3 style="margin: 0;">Recent bookings</h3>
        <a class="btn btn-sm" href="<?php echo BASE_URL; ?>/admin/bookings.php">Manage bookings &rarr;</a>
      </div>

      <?php if (empty($recentBookings)): ?>
        <div class="empty">
          <h4>No bookings yet</h4>
        </div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Patient</th>
              <th>Category</th>
              <th>Date</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentBookings as $b): ?>
              <tr>
                <td><?php echo esc($b['patient_name']); ?></td>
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
