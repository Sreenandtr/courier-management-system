<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include_once __DIR__ . '/../db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    echo json_encode(['success'=>false,'error'=>'Not authorized']);
    exit;
}
$tracking = trim($_POST['tracking_id'] ?? '');
$status = trim($_POST['status'] ?? '');
if ($tracking === '' || $status === '') {
    echo json_encode(['success'=>false,'error'=>'Invalid input']);
    exit;
}
if (!$conn) {
    echo json_encode(['success'=>false,'error'=>'Database unavailable']);
    exit;
}
$stmt = mysqli_prepare($conn, 'UPDATE parcels SET status = ? WHERE tracking_id = ?');
if (!$stmt) { echo json_encode(['success'=>false,'error'=>mysqli_error($conn)]); exit; }
mysqli_stmt_bind_param($stmt, 'ss', $status, $tracking);
if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['success'=>false,'error'=>mysqli_error($conn)]);
}
mysqli_stmt_close($stmt);
?>