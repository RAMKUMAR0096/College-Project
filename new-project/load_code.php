<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user']['id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

$userId = intval($_SESSION['user']['id']);

include('dbConnect.php');

try {
    // Fetch the latest saved code for this user
    $stmt = $pdo->prepare("SELECT html, css, js FROM user_codes WHERE user_id = ? ORDER BY saved_at DESC LIMIT 1");
    $stmt->execute([$userId]);
    $code = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($code) {
        echo json_encode(['success' => true, 'code' => $code]);
    } else {
        echo json_encode(['success' => true, 'code' => ['html' => '', 'css' => '', 'js' => '']]);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
