<?php
session_start();
header('Content-Type: application/json');
include_once __DIR__ . '/../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$user_id = intval($_POST['user_id'] ?? 0);
if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'Missing user id']);
    exit;
}

if (!$conn) {
    echo json_encode(['success' => false, 'error' => 'DB unavailable']);
    exit;
}

// Ensure employees table exists
if (function_exists('ensure_employees_table')) ensure_employees_table($conn);

$r = @mysqli_query($conn, "SELECT active FROM employees WHERE user_id = " . $user_id . " LIMIT 1");
if ($r && $row = mysqli_fetch_assoc($r)) {
    $current = (int)($row['active'] ?? 0);
    $new = $current ? 0 : 1;
    $upd = mysqli_prepare($conn, 'UPDATE employees SET active = ? WHERE user_id = ?');
    if ($upd) {
        mysqli_stmt_bind_param($upd, 'ii', $new, $user_id);
        if (mysqli_stmt_execute($upd)) {
            echo json_encode(['success' => true, 'active' => $new]);
            exit;
        }
    }
    echo json_encode(['success' => false, 'error' => 'Failed to update']);
    exit;
} else {
    // If no employee row exists, create one (inactive by default false -> toggle to true)
    $new = 1;
    $ins = mysqli_prepare($conn, 'INSERT INTO employees (user_id, active) VALUES (?, ?)');
    if ($ins) {
        mysqli_stmt_bind_param($ins, 'ii', $user_id, $new);
        if (mysqli_stmt_execute($ins)) {
            echo json_encode(['success' => true, 'active' => $new]);
            exit;
        }
    }
    echo json_encode(['success' => false, 'error' => 'Failed to create employee row']);
    exit;
}

?>
