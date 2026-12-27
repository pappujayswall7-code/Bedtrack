<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/mail.php';

$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/') : '';
$appRoot = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
$baseUrl = ($docRoot !== '' && strpos($appRoot, $docRoot) === 0)
    ? substr($appRoot, strlen($docRoot))
    : '';
define('BASE_URL', $baseUrl);
define('DEFAULT_HOSPITAL_COVER', $baseUrl . '/assets/images/hospital-placeholder.svg');

function esc($s) {
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}

function asset_url($path) {
    $fullPath = dirname(__DIR__) . $path;
    $version = is_file($fullPath) ? filemtime($fullPath) : 1;
    return BASE_URL . $path . '?v=' . $version;
}

function redirect($path) {
    header('Location: ' . BASE_URL . $path);
    exit;
}

function is_ajax() {
    return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || isset($_POST['ajax']) || isset($_GET['ajax']);
}

function json_response($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data);
    exit;
}

function flash($key, $message = null) {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    if (!empty($_SESSION['flash'][$key])) {
        $val = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $val;
    }
    return null;
}

function validate_phone($phone) {
    $phone = trim((string)$phone);
    if ($phone === '') return true;
    $digits = preg_replace('/[^0-9]/', '', $phone);
    return strlen($digits) === 10 && preg_match('/^[0-9+\-\s]{10,15}$/', $phone) === 1;
}

function validate_blood_group($blood) {
    $blood = trim((string)$blood);
    if ($blood === '') return true;
    $valid = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    return in_array(strtoupper($blood), $valid, true);
}

function validate_future_or_today_date($dateStr) {
    $d = trim((string)$dateStr);
    if ($d === '') return false;
    $time = strtotime($d);
    return $time !== false && $time >= strtotime(date('Y-m-d'));
}

function validate_file_upload($fileArray, array $allowedExts, $maxBytes = 5242880, array $allowedMimes = []) {
    if (empty($fileArray) || !isset($fileArray['error'])) {
        return 'No file uploaded.';
    }
    if ($fileArray['error'] === UPLOAD_ERR_NO_FILE) {
        return 'File is required.';
    }
    if ($fileArray['error'] !== UPLOAD_ERR_OK) {
        return 'File upload failed with error code ' . (int)$fileArray['error'] . '.';
    }
    if ($fileArray['size'] > $maxBytes) {
        $maxMb = round($maxBytes / (1024 * 1024), 1);
        return "File size exceeds the max limit of {$maxMb}MB.";
    }

    $ext = strtolower(pathinfo($fileArray['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return 'Invalid file extension. Allowed extensions: ' . implode(', ', $allowedExts);
    }

    if (!empty($allowedMimes) && function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $fileArray['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowedMimes, true)) {
            return 'Invalid file type (' . esc($mime) . ').';
        }
    }

    return null;
}

function random_filename($prefix, $originalName) {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    return $prefix . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
}

function validate_category_name($name) {
    if ($name === '') {
        return 'Category name is required.';
    }
    if (!preg_match('/^[a-zA-Z\s\-]+$/', $name)) {
        return 'Category name must contain only letters and spaces (no numbers).';
    }
    if (strlen($name) < 2 || strlen($name) > 60) {
        return 'Category name must be between 2 and 60 characters.';
    }
    return null;
}

function validate_email_address($email) {
    $email = trim((string)$email);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }

    $domain = strtolower(substr(strrchr($email, '@'), 1));
    $blocked = [
        'example.com', 'example.org', 'example.net',
        'test.com', 'localhost', 'mailinator.com',
        'tempmail.com', 'yopmail.com', 'guerrillamail.com',
        '10minutemail.com', 'trashmail.com',
    ];
    if (in_array($domain, $blocked, true) || preg_match('/\.(test|example|invalid|localhost|local)$/', $domain)) {
        return 'Please use a real email domain.';
    }

    if (function_exists('checkdnsrr') && !checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A')) {
        return 'Email domain does not appear to be valid.';
    }

    return null;
}

function notify_super_admins($subject, $body) {
    global $pdo;
    $stmt = $pdo->query("SELECT email FROM users WHERE role = 'super'");
    foreach ($stmt->fetchAll() as $row) {
        send_email($row['email'], $subject, $body);
    }
}

function notify_hospital_admins($hospitalId, $subject, $body) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT email FROM users WHERE role = 'hospital' AND hospital_id = ?");
    $stmt->execute([(int)$hospitalId]);
    foreach ($stmt->fetchAll() as $row) {
        send_email($row['email'], $subject, $body);
    }
}

function notify_hospital_status($hospitalId, $status) {
    $hospital = hospital_by_id((int)$hospitalId);
    if (!$hospital) return;

    if ($status === 'approved') {
        $subject = 'Hospital Approved - BedTrack';
        $body = "Hello,\n\nYour hospital '{$hospital['name']}' has been approved on BedTrack.\n"
              . "You can now log in to your Hospital Admin portal and manage your beds and bookings.\n\n"
              . "Thank you,\nBedTrack";
    } else {
        $subject = 'Hospital Registration Rejected - BedTrack';
        $body = "Hello,\n\nYour hospital registration for '{$hospital['name']}' was not approved.\n"
              . "Please contact the platform administrator if you have questions.\n\n"
              . "Thank you,\nBedTrack";
    }

    notify_hospital_admins($hospitalId, $subject, $body);
}

function ensure_pending_email_column() {
    global $pdo;
    static $checked = false;
    if ($checked) return;
    $checked = true;

    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'pending_email'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE users ADD COLUMN pending_email VARCHAR(150) DEFAULT NULL AFTER email");
    }
}

function email_in_use($email, $excludeUserId = 0) {
    global $pdo;
    ensure_pending_email_column();
    $stmt = $pdo->prepare("SELECT id FROM users WHERE (email = ? OR pending_email = ?) AND id != ? LIMIT 1");
    $stmt->execute([$email, $email, (int)$excludeUserId]);
    return (bool)$stmt->fetch();
}

function handle_email_change_action($userId, $action) {
    global $pdo;
    ensure_pending_email_column();

    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.pending_email, h.name AS hospital_name
        FROM users u
        LEFT JOIN hospitals h ON h.id = u.hospital_id
        WHERE u.id = ? AND u.role = 'hospital' AND u.pending_email IS NOT NULL
    ");
    $stmt->execute([(int)$userId]);
    $req = $stmt->fetch();
    if (!$req) {
        return ['type' => 'error', 'message' => 'Email change request not found.'];
    }

    if ($action === 'approve_email') {
        if (email_in_use($req['pending_email'], $req['id'])) {
            $pdo->prepare("UPDATE users SET pending_email = NULL WHERE id = ?")->execute([$req['id']]);
            return ['type' => 'error', 'message' => 'Requested email is already in use by another account.'];
        }

        $pdo->prepare("UPDATE users SET email = ?, pending_email = NULL WHERE id = ?")
            ->execute([$req['pending_email'], $req['id']]);

        $hospLabel = $req['hospital_name'] ?: 'your hospital';
        send_email(
            $req['email'],
            'Hospital Email Changed - BedTrack',
            "Hello {$req['name']},\n\nYour email change request for {$hospLabel} has been approved by the super admin.\n"
            . "Your login email is now: {$req['pending_email']}\n\nBedTrack"
        );
        send_email(
            $req['pending_email'],
            'Hospital Email Confirmed - BedTrack',
            "Hello {$req['name']},\n\nYour email change for {$hospLabel} has been approved.\n"
            . "You can now log in to BedTrack using {$req['pending_email']}.\n\nBedTrack"
        );

        return ['type' => 'success', 'message' => "Approved email change to {$req['pending_email']}."];
    }

    if ($action === 'reject_email') {
        $rejectedEmail = $req['pending_email'];
        $pdo->prepare("UPDATE users SET pending_email = NULL WHERE id = ?")->execute([$req['id']]);

        send_email(
            $req['email'],
            'Hospital Email Change Rejected - BedTrack',
            "Hello {$req['name']},\n\nYour request to change your BedTrack email to {$rejectedEmail} was rejected by the super admin.\n\nBedTrack"
        );

        return ['type' => 'success', 'message' => 'Email change request rejected.'];
    }

    return ['type' => 'error', 'message' => 'Invalid action.'];
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function current_role() {
    return $_SESSION['role'] ?? null;
}

function current_user() {
    global $pdo;
    if (!is_logged_in()) return null;
    static $cached = null;
    if ($cached !== null) return $cached;

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cached = $stmt->fetch();
    return $cached;
}

function require_login() {
    if (!is_logged_in()) {
        redirect('/auth/login.php');
    }
}

function require_role($role) {
    require_login();
    if (current_role() !== $role) {
        redirect('/index.php');
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf() {
    $sent = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        if (is_ajax()) {
            json_response(['success' => false, 'message' => 'Session expired. Please refresh the page.'], 419);
        }
        flash('error', 'Session expired. Please refresh the page and try again.');
        $back = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/');
        header('Location: ' . $back);
        exit;
    }
}

function badge($status) {
    $map = [
        'pending' => 'badge-pending',
        'accepted' => 'badge-accepted',
        'approved' => 'badge-approved',
        'available' => 'badge-available',
        'rejected' => 'badge-rejected',
        'occupied' => 'badge-occupied',
        'discharged' => 'badge-discharged',
    ];
    $cls = $map[$status] ?? 'badge-pending';
    return '<span class="badge ' . $cls . '">' . esc(ucfirst($status)) . '</span>';
}

function status_pill($status) {
    $map = [
        'pending' => 'status-pill-pending',
        'accepted' => 'status-pill-accepted',
        'discharged' => 'status-pill-discharged',
        'rejected' => 'status-pill-rejected',
    ];
    $cls = $map[$status] ?? 'status-pill-pending';
    return '<span class="status-pill ' . $cls . '">' . esc(ucfirst($status)) . '</span>';
}

function hospital_by_id($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM hospitals WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function category_by_id($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM bed_categories WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function categories_of_hospital($hospitalId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM bed_categories WHERE hospital_id = ? ORDER BY id");
    $stmt->execute([$hospitalId]);
    return $stmt->fetchAll();
}

function available_count($categoryId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM beds WHERE category_id = ? AND status = 'available'");
    $stmt->execute([$categoryId]);
    return (int)$stmt->fetchColumn();
}

function occupied_count($categoryId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM beds WHERE category_id = ? AND status = 'occupied'");
    $stmt->execute([$categoryId]);
    return (int)$stmt->fetchColumn();
}

function total_beds_of_hospital($hospitalId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM beds WHERE hospital_id = ?");
    $stmt->execute([$hospitalId]);
    return (int)$stmt->fetchColumn();
}

function available_beds_of_hospital($hospitalId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM beds WHERE hospital_id = ? AND status = 'available'");
    $stmt->execute([$hospitalId]);
    return (int)$stmt->fetchColumn();
}

function hospital_cover_photo($hospitalId, $filename = null) {
    if ($filename === null) {
        global $pdo;
        $stmt = $pdo->prepare("SELECT cover_photo FROM hospitals WHERE id = ?");
        $stmt->execute([$hospitalId]);
        $filename = $stmt->fetchColumn();
    }

    if (!empty($filename)) {
        return BASE_URL . '/assets/images/hospital_photos/' . (int)$hospitalId . '/' . rawurlencode($filename);
    }

    return null;
}

function delete_hospital($hospitalId) {
    global $pdo;
    $hospitalId = (int)$hospitalId;

    $stmt = $pdo->prepare("SELECT * FROM hospitals WHERE id = ?");
    $stmt->execute([$hospitalId]);
    $h = $stmt->fetch();
    if (!$h) return false;

    $photoDir = __DIR__ . '/../assets/images/hospital_photos/' . $hospitalId;
    if (is_dir($photoDir)) {
        $files = glob($photoDir . '/*');
        if (is_array($files)) {
            foreach ($files as $file) {
                if (is_file($file)) @unlink($file);
            }
        }
        @rmdir($photoDir);
    }

    if (!empty($h['license_file'])) {
        $licensePath = __DIR__ . '/../assets/images/uploads/license_docs/' . $h['license_file'];
        if (is_file($licensePath)) @unlink($licensePath);
    }

    $pdo->prepare("UPDATE users SET hospital_id = NULL WHERE hospital_id = ?")->execute([$hospitalId]);
    $pdo->prepare("DELETE FROM hospitals WHERE id = ?")->execute([$hospitalId]);

    return true;
}

function delete_booking($bookingId, $hospitalId = null) {
    global $pdo;
    $bookingId = (int)$bookingId;

    if ($hospitalId !== null) {
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND hospital_id = ?");
        $stmt->execute([$bookingId, (int)$hospitalId]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmt->execute([$bookingId]);
    }
    $b = $stmt->fetch();
    if (!$b) return false;

    // Free up an occupied bed in the same category when removing an active admission
    if ($b['status'] === 'accepted') {
        $stmtBed = $pdo->prepare("SELECT id FROM beds WHERE category_id = ? AND hospital_id = ? AND status = 'occupied' LIMIT 1");
        $stmtBed->execute([$b['category_id'], $b['hospital_id']]);
        $bed = $stmtBed->fetch();
        if ($bed) {
            $pdo->prepare("UPDATE beds SET status = 'available' WHERE id = ?")->execute([$bed['id']]);
        }
    }

    $pdo->prepare("DELETE FROM bookings WHERE id = ?")->execute([$bookingId]);
    return true;
}

function delete_bed_category($categoryId, $hospitalId) {
    global $pdo;
    $categoryId = (int)$categoryId;
    $hospitalId = (int)$hospitalId;

    $cat = category_by_id($categoryId);
    if (!$cat || (int)$cat['hospital_id'] !== $hospitalId) {
        return ['success' => false, 'message' => 'Bed category not found.'];
    }

    $occ = occupied_count($categoryId);
    if ($occ > 0) {
        return [
            'success' => false,
            'message' => "Cannot remove category '" . $cat['name'] . "' because " . $occ . " bed(s) are currently occupied. Please discharge or reassign patients first."
        ];
    }

    try {
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM bookings WHERE category_id = ? AND hospital_id = ?")->execute([$categoryId, $hospitalId]);
        $pdo->prepare("DELETE FROM beds WHERE category_id = ? AND hospital_id = ?")->execute([$categoryId, $hospitalId]);
        $pdo->prepare("DELETE FROM bed_categories WHERE id = ? AND hospital_id = ?")->execute([$categoryId, $hospitalId]);
        $pdo->commit();

        return ['success' => true, 'message' => "Category '" . $cat['name'] . "' and its beds have been removed."];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Failed to delete category: ' . $e->getMessage()];
    }
}
