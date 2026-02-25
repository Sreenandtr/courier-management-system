<?php
// Simple API returning JSON lists for dashboard details
session_start();
include_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

$role = $_SESSION['role'] ?? '';
$user_id = (int)($_SESSION['user_id'] ?? 0);

$status = trim((string)($_GET['status'] ?? 'ALL'));
$limit = 200;

$out = ['success' => false, 'items' => []];

if (!$conn) { 
    $out['error'] = 'No database connection';
    echo json_encode($out); 
    exit; 
}

try {
    // Special lists
    if ($status === 'EMPLOYEES') {
        $res = @mysqli_query($conn, "SELECT u.id, u.fullname AS name, u.email, COALESCE(e.active,0) AS active FROM users u LEFT JOIN employees e ON e.user_id = u.id WHERE u.role='employee' ORDER BY u.id DESC LIMIT " . $limit);
        if ($res === false) {
            $out['error'] = 'Query failed for employees';
            echo json_encode($out);
            exit;
        }
        $rows = [];
        while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
        mysqli_free_result($res);
        $out['success'] = true; 
        $out['items'] = $rows; 
        echo json_encode($out); 
        exit;
    }
    
    if ($status === 'BRANCHES') {
        $res = @mysqli_query($conn, "SELECT id, name, address FROM branches ORDER BY id DESC LIMIT " . $limit);
        if ($res === false) { 
            $out['error'] = 'Query failed for branches';
            echo json_encode($out); 
            exit; 
        }
        $rows = [];
        while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
        mysqli_free_result($res);
        $out['success'] = true; 
        $out['items'] = $rows; 
        echo json_encode($out); 
        exit;
    }
    
    if ($status === 'COMPLAINTS') {
        $res = @mysqli_query($conn, "SELECT id, user_id, message, created_at FROM complaints ORDER BY created_at DESC LIMIT " . $limit);
        if ($res === false) { 
            $out['error'] = 'Query failed for complaints';
            echo json_encode($out); 
            exit; 
        }
        $rows = [];
        while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
        mysqli_free_result($res);
        $out['success'] = true; 
        $out['items'] = $rows; 
        echo json_encode($out); 
        exit;
    }

    // Parcel-based lists - simplified query
    $allowedStatuses = ['New','Pending Pickup','Shipped','In Transit','Arrived','Out for Delivery','Delivered'];
    $where = [];
    
    if ($status !== 'ALL' && in_array($status, $allowedStatuses, true)) {
        $where[] = "parcels.status = '" . mysqli_real_escape_string($conn, $status) . "'";
    }

    // Build simple query from parcels table directly
    $sql = "SELECT parcels.* FROM parcels";
    
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    
    $sql .= " ORDER BY parcels.created_at DESC LIMIT " . $limit;

    $res = @mysqli_query($conn, $sql);
    
    if ($res === false) {
        $out['error'] = 'Query failed: ' . mysqli_error($conn);
        echo json_encode($out);
        exit;
    }
    
    $rows = [];
    while ($r = mysqli_fetch_assoc($res)) {
        // Rename branch_from to branch_id for frontend compatibility if needed
        if (!isset($r['branch_name']) && isset($r['branch_from'])) {
            $bres = @mysqli_query($conn, "SELECT name FROM branches WHERE id = " . (int)$r['branch_from'] . " LIMIT 1");
            if ($bres && $br = mysqli_fetch_assoc($bres)) {
                $r['branch_name'] = $br['name'];
                mysqli_free_result($bres);
            } else {
                $r['branch_name'] = '';
            }
        }
        $rows[] = $r;
    }
    mysqli_free_result($res);
    
    $out['success'] = true; 
    $out['items'] = $rows;
    
} catch (Exception $e) {
    $out['success'] = false;
    $out['error'] = $e->getMessage();
}

echo json_encode($out);
?>
