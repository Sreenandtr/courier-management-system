<?php
// Debug page to check DB connectivity and table status
session_start();
include_once __DIR__ . '/../db.php';
header('Content-Type: text/plain; charset=utf-8');

echo "DB connection: ";
if (!$conn) {
    echo "FAILED\n";
    echo "mysqli_connect_error: " . mysqli_connect_error() . "\n";
    exit;
}
echo "OK\n";

// Ensure helpers exist
if (function_exists('ensure_all_tables')) {
    $r = ensure_all_tables($conn) ? 'ok' : 'failed';
    echo "ensure_all_tables(): " . $r . "\n";
} else {
    // Fall back to individual ensures
    if (function_exists('ensure_branches_table')) { $r = ensure_branches_table($conn) ? 'ok' : 'failed'; echo "ensure_branches_table(): " . $r . "\n"; } else { echo "ensure_branches_table() missing\n"; }
    if (function_exists('ensure_employees_table')) { $r = ensure_employees_table($conn) ? 'ok' : 'failed'; echo "ensure_employees_table(): " . $r . "\n"; } else { echo "ensure_employees_table() missing\n"; }
    if (function_exists('ensure_users_table')) { $r = ensure_users_table($conn) ? 'ok' : 'failed'; echo "ensure_users_table(): " . $r . "\n"; } else { echo "ensure_users_table() missing\n"; }
    if (function_exists('ensure_parcels_table')) { $r = ensure_parcels_table($conn) ? 'ok' : 'failed'; echo "ensure_parcels_table(): " . $r . "\n"; } else { echo "ensure_parcels_table() missing\n"; }
    if (function_exists('ensure_complaints_table')) { $r = ensure_complaints_table($conn) ? 'ok' : 'failed'; echo "ensure_complaints_table(): " . $r . "\n"; } else { echo "ensure_complaints_table() missing\n"; }
}

// Counts
$tables = ['branches','users','employees','parcels','complaints'];
foreach ($tables as $t) {
    $res = @mysqli_query($conn, "SELECT COUNT(*) AS c FROM `" . mysqli_real_escape_string($conn,$t) . "`");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        echo "Table {$t}: " . ($row['c'] ?? '0') . "\n";
        mysqli_free_result($res);
    } else {
        echo "Table {$t}: MISSING or query failed (" . mysqli_error($conn) . ")\n";
    }
}

// Show recent branches
echo "\nRecent branches:\n";
$res = @mysqli_query($conn, "SELECT id,name,city,phone,email FROM branches ORDER BY created_at DESC LIMIT 10");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        echo "- [" . $r['id'] . "] " . $r['name'] . " (" . ($r['city']?:'') . ") phone:" . ($r['phone']?:'') . " email:" . ($r['email']?:'') . "\n";
    }
    mysqli_free_result($res);
} else {
    echo "No branches or query failed.\n";
}

// Show recent employees
echo "\nRecent employees:\n";
$res = @mysqli_query($conn, "SELECT u.id,u.fullname,u.email,e.phone,b.name AS branch FROM users u LEFT JOIN employees e ON e.user_id=u.id LEFT JOIN branches b ON b.id=e.branch_id WHERE u.role='employee' ORDER BY u.id DESC LIMIT 10");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        echo "- [" . $r['id'] . "] " . $r['fullname'] . " email:" . $r['email'] . " phone:" . ($r['phone']?:'') . " branch:" . ($r['branch']?:'Unassigned') . "\n";
    }
    mysqli_free_result($res);
} else {
    echo "No employees or query failed.\n";
}

echo "\nDone.\n";

?>
