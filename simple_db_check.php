<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once __DIR__ . '/db.php';

echo "<h2>Database Connection Test</h2>";

if (!$conn) {
    echo "<div style='color:red;background:#ff0000;color:white;padding:20px;border-radius:5px;font-weight:bold'>";
    echo "❌ DATABASE CONNECTION FAILED!";
    echo "<br><br>Check your database credentials in db.php:";
    echo "<pre>";
    echo "DB_HOST: Should be 127.0.0.1 or localhost\n";
    echo "DB_USER: Should be 'root'\n";
    echo "DB_PASS: Should be '' (empty) for XAMPP default\n";
    echo "DB_NAME: Should be 'courier'\n";
    echo "</pre>";
    exit;
}

echo "<div style='color:green;background:#00ff00;padding:10px;margin-bottom:10px;font-weight:bold'>✓ Database Connected!</div>";

// Check if users table exists
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if (!$check_table || mysqli_num_rows($check_table) === 0) {
    echo "<div style='color:orange;background:#ffff00;padding:10px;margin-bottom:10px'>";
    echo "⚠️ Users table does NOT exist. Creating it...";
    ensure_users_table($conn);
    echo " Done!</div>";
}

// Check employees table
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'employees'");
if (!$check_table || mysqli_num_rows($check_table) === 0) {
    echo "<div style='color:orange;background:#ffff00;padding:10px;margin-bottom:10px'>";
    echo "⚠️ Employees table does NOT exist. Creating it...";
    ensure_employees_table($conn);
    echo " Done!</div>";
}

// List all users
echo "<h3>Step 1: Show All Users in Database</h3>";
$result = mysqli_query($conn, "SELECT id, fullname, email, role FROM users");
if (!$result) {
    echo "<div style='color:red;background:#ffcccc;padding:10px;'>Error: " . mysqli_error($conn) . "</div>";
} else {
    $num_users = mysqli_num_rows($result);
    echo "<p><strong>Total users: $num_users</strong></p>";
    
    if ($num_users === 0) {
        echo "<div style='color:orange;background:#fff3cd;padding:10px;border-radius:5px;margin-bottom:10px'>";
        echo "<strong>⚠️ No users found!</strong>";
        echo "<br>You need to create a user first.";
        echo "</div>";
    } else {
        echo "<table border='1' cellpadding='10' style='border-collapse:collapse;width:100%;margin-bottom:20px'>";
        echo "<tr style='background:#e0e0e0'><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['fullname']) . "</td>";
            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
            echo "<td>" . htmlspecialchars($row['role']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

// List all employees
echo "<h3>Step 2: Show All Employees in Database</h3>";
$result = mysqli_query($conn, "SELECT e.id, e.user_id, e.fullname, e.active FROM employees e");
if (!$result) {
    echo "<div style='color:red;background:#ffcccc;padding:10px;'>Error: " . mysqli_error($conn) . "</div>";
} else {
    $num_emp = mysqli_num_rows($result);
    echo "<p><strong>Total employees: $num_emp</strong></p>";
    
    if ($num_emp > 0) {
        echo "<table border='1' cellpadding='10' style='border-collapse:collapse;width:100%;margin-bottom:20px'>";
        echo "<tr style='background:#e0e0e0'><th>Emp ID</th><th>User ID</th><th>FullName</th><th>Active</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['user_id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['fullname'] ?: '(NULL)') . "</td>";
            echo "<td>" . ($row['active'] ? 'Yes ✓' : 'No ✗') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

// Quick action section
echo "<h3>Step 3: Quick Actions</h3>";
echo "<div style='background:#f0f0f0;padding:15px;border-radius:5px'>";
echo "<a href='create_test_employee.php' style='display:inline-block;padding:10px 20px;background:#28a745;color:white;text-decoration:none;border-radius:5px;margin-right:10px;font-weight:600'>Create Test Employee</a>";
echo "<a href='index.php' style='display:inline-block;padding:10px 20px;background:#6c757d;color:white;text-decoration:none;border-radius:5px;font-weight:600'>Back to Home</a>";
echo "</div>";

mysqli_close($conn);
?>
