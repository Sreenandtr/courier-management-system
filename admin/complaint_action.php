<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include_once __DIR__ . '/../db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$action = $_POST['action'] ?? '';
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0 || !$action) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

if (!$conn) {
    echo json_encode(['success' => false, 'error' => 'DB unavailable']);
    exit;
}

if ($action === 'toggle') {
    $res = @mysqli_query($conn, "SELECT status FROM complaints WHERE id = " . $id . " LIMIT 1");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $new = ($row['status'] === 'open') ? 'closed' : 'open';
        $stmt = mysqli_prepare($conn, "UPDATE complaints SET status = ? WHERE id = ?");
        if ($stmt) { mysqli_stmt_bind_param($stmt, 'si', $new, $id); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); echo json_encode(['success' => true, 'status' => $new]); exit; }
    }
    echo json_encode(['success' => false, 'error' => 'Not found']);
    exit;
} elseif ($action === 'delete') {
    $stmt = mysqli_prepare($conn, "DELETE FROM complaints WHERE id = ?");
    if ($stmt) { mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); echo json_encode(['success' => true]); exit; }
    echo json_encode(['success' => false, 'error' => 'Delete failed']);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Unknown action']);
