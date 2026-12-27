<?php
require_once __DIR__ . '/../config/functions.php';
require_role('user');
$u = current_user();

$q = trim($_GET['q'] ?? '');
$city = trim($_GET['city'] ?? '');

$sql = "SELECT h.*,
               COUNT(b.id) AS total_beds,
               COALESCE(SUM(CASE WHEN b.status = 'available' THEN 1 ELSE 0 END), 0) AS available_beds,
               (SELECT COUNT(*) FROM bed_categories c WHERE c.hospital_id = h.id) AS category_count
        FROM hospitals h
        LEFT JOIN beds b ON b.hospital_id = h.id
        WHERE h.status = 'approved'";
$params = [];

if ($q !== '') {
    $sql .= " AND (h.name LIKE ? OR h.specializations LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($city !== '') {
    $sql .= " AND h.city = ?";
    $params[] = $city;
}
$sql .= " GROUP BY h.id ORDER BY h.name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$hospitals = $stmt->fetchAll();

$cities = $pdo->query("SELECT DISTINCT city FROM hospitals WHERE status = 'approved' ORDER BY city")->fetchAll(PDO::FETCH_COLUMN);

$active = 'hospitals';
$pageTitle = 'Browse hospitals';
include __DIR__ . '/../includes/patient-head.php';
include __DIR__ . '/../includes/patient-nav.php';
include __DIR__ . '/../includes/patient-main-open.php';
?>
    <div class="page-head">
      <h1 class="page-title">Browse hospitals</h1>
      <p class="page-sub">Search by name or specialty and filter by city.</p>
    </div>

    <form id="hospital-search-form" method="get" class="search-bar">
      <div class="search-input-wrap">
        <input id="hospital-search-query" class="form-control" placeholder="Search by hospital name or specialty" type="text" name="q" value="<?php echo esc($q); ?>" autocomplete="off">
      </div>
      <div class="search-city-wrap">
        <select id="hospital-search-city" name="city" class="form-control">
          <option value="">All cities</option>
          <?php foreach ($cities as $c): ?>
            <option value="<?php echo esc($c); ?>" <?php echo $city === $c ? 'selected' : ''; ?>><?php echo esc($c); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-dark" type="submit">Search</button>
    </form>

    <div id="hospitals-results-container">
    <?php if (empty($hospitals)): ?>
      <div class="empty-box">
        <h4>No hospitals match</h4>
        <p>Try a different search or clear the filters.</p>
      </div>
    <?php else: ?>
      <div class="hospital-grid">
        <?php foreach ($hospitals as $h):
          $totalAvail = (int)$h['available_beds'];
          $totalBedsH = (int)$h['total_beds'];
          $catCount = (int)$h['category_count'];
          $specs = array_filter(array_map('trim', explode(',', $h['specializations'])));
          $cover = hospital_cover_photo((int)$h['id'], $h['cover_photo'] ?? '') ?: DEFAULT_HOSPITAL_COVER;
        ?>
        <div class="hospital-card">
          <div class="hospital-thumb">
            <img src="<?php echo esc($cover); ?>" alt="<?php echo esc($h['name']); ?>">
            <span class="city-chip"><?php echo esc($h['city']); ?></span>
          </div>
          <div class="hospital-body">
            <h3>
              <a href="<?php echo BASE_URL; ?>/users/hospital-detail.php?id=<?php echo $h['id']; ?>">
                <?php echo esc($h['name']); ?>
              </a>
            </h3>
            <p class="hospital-type"><?php echo esc($h['type']); ?> Hospital</p>

            <div class="spec-list">
              <?php foreach ($specs as $s): ?>
                <span class="spec-tag"><?php echo esc($s); ?></span>
              <?php endforeach; ?>
            </div>

            <div class="hospital-foot">
              <div>
                <?php if ($totalAvail === 0): ?>
                  <div class="avail-text full">0 / <?php echo $totalBedsH; ?> beds</div>
                <?php else: ?>
                  <div class="avail-text"><?php echo $totalAvail; ?> / <?php echo $totalBedsH; ?> beds open</div>
                <?php endif; ?>
                <p class="cat-count"><?php echo $catCount; ?> categories</p>
              </div>

              <div class="card-actions">
                <a href="<?php echo BASE_URL; ?>/users/hospital-detail.php?id=<?php echo $h['id']; ?>" class="btn btn-outline">Details</a>
                <a href="<?php echo BASE_URL; ?>/users/book-bed.php?hospital_id=<?php echo $h['id']; ?>" class="btn btn-primary btn-sm">Book</a>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    </div>
<?php include __DIR__ . '/../includes/patient-foot.php'; ?>
