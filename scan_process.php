<?php
/**
 * QR Scan API - validate token and perform check-in / checkout
 * All logic server-side. Requires login (session).
 */
require_once __DIR__ . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';
require_once INCLUDES_PATH . '/LogService.php';

header('Content-Type: application/json; charset=utf-8');

// Security: only logged-in users (staff/security/admin) can use scan
Auth::requireLogin();

$pdo = Database::getInstance();
$log = new LogService($pdo);

// Accept only POST to prevent casual URL manipulation
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$token = trim((string) ($input['token'] ?? $_POST['token'] ?? ''));

if ($token === '') {
    echo json_encode(['success' => false, 'message' => 'Missing token.']);
    exit;
}

// Support legacy QR content: "V-123" (visitor id) if token not found
$byId = null;
if (preg_match('/^V-(\d+)$/i', $token, $m)) {
    $byId = (int) $m[1];
}

// Find visitor by qr_token (prepared statement)
$visitor = null;
$stmt = $pdo->prepare('SELECT id, full_name, email, company, visit_date, status, check_in, check_out FROM visitors WHERE qr_token = ? LIMIT 1');
$stmt->execute([$token]);
$visitor = $stmt->fetch();

if (!$visitor && $byId !== null) {
    $stmt = $pdo->prepare('SELECT id, full_name, email, company, visit_date, status, check_in, check_out FROM visitors WHERE id = ? LIMIT 1');
    $stmt->execute([$byId]);
    $visitor = $stmt->fetch();
}

if (!$visitor) {
    echo json_encode(['success' => false, 'message' => 'Visitor not found or invalid QR.']);
    exit;
}

$vid = (int) $visitor['id'];
$status = $visitor['status'];

// Auto check-in / checkout logic (server-side only)
if ($status === 'approved' || $status === 'pending') {
    // Check-in
    $upd = $pdo->prepare('UPDATE visitors SET status = ?, check_in = NOW() WHERE id = ? AND status IN (?, ?)');
    $upd->execute(['checked_in', $vid, 'approved', 'pending']);
    if ($upd->rowCount() > 0) {
        $log->log(Auth::id(), 'scan_checkin', 'Check-in via QR: ' . $visitor['full_name'] . ' (ID ' . $vid . ')');
        echo json_encode([
            'success' => true,
            'action'   => 'checked_in',
            'message' => 'Check-in successful.',
            'visitor' => [
                'id'         => $vid,
                'full_name'  => $visitor['full_name'],
                'company'    => $visitor['company'],
                'visit_date' => $visitor['visit_date'],
            ],
        ]);
        exit;
    }
}

if ($status === 'checked_in') {
    // Checkout
    $upd = $pdo->prepare('UPDATE visitors SET status = ?, check_out = NOW() WHERE id = ? AND status = ?');
    $upd->execute(['checked_out', $vid, 'checked_in']);
    if ($upd->rowCount() > 0) {
        $log->log(Auth::id(), 'scan_checkout', 'Check-out via QR: ' . $visitor['full_name'] . ' (ID ' . $vid . ')');
        echo json_encode([
            'success' => true,
            'action'   => 'checked_out',
            'message' => 'Check-out successful.',
            'visitor' => [
                'id'         => $vid,
                'full_name'  => $visitor['full_name'],
                'company'    => $visitor['company'],
                'visit_date' => $visitor['visit_date'],
            ],
        ]);
        exit;
    }
    // Already processed by another request
    echo json_encode([
        'success' => true,
        'action'   => 'already_checked_in',
        'message' => 'Visitor is already checked in.',
        'visitor' => [
            'id'         => $vid,
            'full_name'  => $visitor['full_name'],
            'company'    => $visitor['company'],
        ],
    ]);
    exit;
}

if ($status === 'checked_out') {
    echo json_encode([
        'success' => false,
        'action'   => 'already_checked_out',
        'message' => 'Visitor has already checked out.',
        'visitor' => [
            'id'        => $vid,
            'full_name' => $visitor['full_name'],
        ],
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid status for this action.']);
