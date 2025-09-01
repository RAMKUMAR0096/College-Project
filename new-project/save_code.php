<!-- thiss file for save the code -->
<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user']['id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

$userId = intval($_SESSION['user']['id']);

// Read and decode JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate input
if (
    !is_array($input) ||
    !isset($input['html']) ||
    !isset($input['css']) ||
    !isset($input['js'])
) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$html = $input['html'];
$css = $input['css'];
$js = $input['js'];

// Include DB connection file (make sure $pdo is created there)
include('dbConnect.php');

try {
    // Check if user already has saved code — update instead of insert (optional)
    $stmtCheck = $pdo->prepare("SELECT id FROM user_codes WHERE user_id = ?");
    $stmtCheck->execute([$userId]);
    $existing = $stmtCheck->fetchColumn();

    if ($existing) {
        // Update existing record
        $stmt = $pdo->prepare("UPDATE user_codes SET html = ?, css = ?, js = ?, saved_at = NOW() WHERE user_id = ?");
        $stmt->execute([$html, $css, $js, $userId]);
    } else {
        // Insert new record
        $stmt = $pdo->prepare("INSERT INTO user_codes (user_id, html, css, js, saved_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$userId, $html, $css, $js]);
    }

    echo json_encode(['success' => true, 'message' => 'Code saved successfully']);
} catch (PDOException $e) {
    // For debugging, you might want to log $e->getMessage() somewhere safe instead of echoing it
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
