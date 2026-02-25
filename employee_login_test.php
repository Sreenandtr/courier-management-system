<?php
include_once __DIR__ . '/db.php';

if (function_exists('ensure_all_tables')) {
    ensure_all_tables($conn);
}

echo "<h2 style='text-align:center'>✓ Quick Employee Login Tester</h2>";

if (!$conn) {
    echo "<div style='background:red;color:white;padding:20px;border-radius:5px;text-align:center'>";
    echo "<h3>Database Not Connected!</h3>";
    echo "</div>";
    exit;
}

// Show existing employees
echo "<h3>Employees in Database:</h3>";
$res = @mysqli_query($conn, "SELECT e.id, e.user_id, e.fullname, e.active, u.email FROM employees e LEFT JOIN users u ON u.id = e.user_id");
if ($res && mysqli_num_rows($res) > 0) {
    echo "<table border='1' cellpadding='10' style='width:100%;border-collapse:collapse;margin-bottom:20px'>";
    echo "<tr style='background:#f0f0f0'><th>ID</th><th>User ID</th><th>Name</th><th>Email</th><th>Active</th></tr>";
    while ($row = mysqli_fetch_assoc($res)) {
        $active_badge = $row['active'] ? '<span style="background:green;color:white;padding:3px 8px;border-radius:3px">✓ Yes</span>' : '<span style="background:red;color:white;padding:3px 8px;border-radius:3px">✗ No</span>';
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['fullname']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . $active_badge . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:orange'>No employees found</p>";
}

// Create one if needed
echo "<h3>Create Test Employee:</h3>";
if ($_POST['create'] ?? 0) {
    // Clean
    @mysqli_query($conn, "DELETE FROM employees WHERE user_id IN (SELECT id FROM users WHERE email = 'test@demo.com')");
    @mysqli_query($conn, "DELETE FROM users WHERE email = 'test@demo.com'");
    
    $branch_id = null;
    $b = @mysqli_query($conn, "SELECT id FROM branches LIMIT 1");
    if ($b && $b_row = mysqli_fetch_assoc($b)) {
        $branch_id = $b_row['id'];
    }
    
    $test_name = 'Test Employee';
    $test_email = 'test@demo.com';
    $test_pass = 'test123';
    $test_phone = '9999999999';
    $test_hash = password_hash($test_pass, PASSWORD_DEFAULT);
    $test_role = 'employee';
    $test_active = 1;
    
    $stmt = @mysqli_prepare($conn, "INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ssss', $test_name, $test_email, $test_hash, $test_role);
        if (mysqli_stmt_execute($stmt)) {
            $uid = mysqli_insert_id($conn);
            
            $stmt2 = @mysqli_prepare($conn, "INSERT INTO employees (user_id, fullname, branch_id, phone, active) VALUES (?, ?, ?, ?, ?)");
            if ($stmt2) {
                mysqli_stmt_bind_param($stmt2, 'isisi', $uid, $test_name, $branch_id, $test_phone, $test_active);
                mysqli_stmt_execute($stmt2);
                mysqli_stmt_close($stmt2);
            }
            mysqli_stmt_close($stmt);
            
            echo "<div style='background:#51cf66;color:white;padding:20px;border-radius:5px;margin-bottom:20px'>";
            echo "<h4 style='margin-top:0'>✓ Created Successfully!</h4>";
            echo "<p><strong>Email:</strong> test@demo.com</p>";
            echo "<p><strong>Password:</strong> test123</p>";
            echo "<p><strong>Status:</strong> Active ✓</p>";
            echo "</div>";
        }
    }
} else {
    ?>
    <form method="POST">
        <button type="submit" name="create" value="1" style='padding:12px 24px;background:#28a745;color:white;border:none;border-radius:5px;cursor:pointer;font-weight:600;font-size:16px'>
            Create Test Employee
        </button>
    </form>
    <?php
}

echo "<div style='background:#f0f0f0;padding:20px;border-radius:5px;margin-top:30px'>";
echo "<h3>🔐 To Login:</h3>";
echo "<ol>";
echo "<li><a href='login.php' style='color:#0d6efd;font-weight:600'>Go to Login Page</a></li>";
echo "<li>Use email: <code>test@demo.com</code></li>";
echo "<li>Use password: <code>test123</code></li>";
echo "<li>Click <strong>Sign In</strong></li>";
echo "<li>You should go to the Employee Dashboard</li>";
echo "</ol>";
echo "</div>";

mysqli_close($conn);
?>
