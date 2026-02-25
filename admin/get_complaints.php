<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include_once __DIR__ . '/../db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!$conn) {
    echo json_encode(['success' => false, 'error' => 'DB unavailable']);
    exit;
}

$res = @mysqli_query($conn, "SELECT id, user_id, name, email, subject, message, status, created_at FROM complaints ORDER BY created_at DESC LIMIT 1000");
$out = ['success' => false, 'items' => []];
if ($res) {
    $rows = [];
    while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
    mysqli_free_result($res);
    $out['success'] = true;
    $out['items'] = $rows;
}

echo json_encode($out);
