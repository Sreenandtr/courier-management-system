<?php
include_once __DIR__ . '/db.php';

// Auto-ensure tables exist
if (function_exists('ensure_all_tables') && $conn) {
    ensure_all_tables($conn);
}

// Delete old test users
if ($conn) {
    @mysqli_query($conn, "DELETE FROM employees WHERE user_id IN (SELECT id FROM users WHERE email LIKE 'test%@courier.com')");
    @mysqli_query($conn, "DELETE FROM users WHERE email LIKE 'test%@courier.com'");
}

echo "<h2 style='text-align:center;color:#0d6efd'>Login Test Setup</h2>";

if (!$conn) {
    echo "<div style='background:#ffcccc;color:red;padding:20px;border-radius:10px;text-align:center'>";
    echo "<h3>❌ DATABASE NOT CONNECTED!</h3>";
    echo "<p>Check db.php file and XAMPP is running</p>";
    echo "</div>";
    exit;
}

// Get branch list
$branches = [];
$res = @mysqli_query($conn, "SELECT id FROM branches LIMIT 1");
if ($res && $row = mysqli_fetch_assoc($res)) {
    $branch_id = $row['id'];
} else {
    $branch_id = null;
}

// Create test user + employee
$email = 'test@courier.com';
$password = 'test123';
$fullname = 'Test User';
$phone = '9999999999';
$hash = password_hash($password, PASSWORD_DEFAULT);

// Insert user
$stmt = @mysqli_prepare($conn, "INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)");
if ($stmt) {
    $role = 'employee';
    mysqli_stmt_bind_param($stmt, 'ssss', $fullname, $email, $hash, $role);
    if (mysqli_stmt_execute($stmt)) {
        $user_id = mysqli_insert_id($conn);
        
        // Insert employee
        $stmt2 = @mysqli_prepare($conn, "INSERT INTO employees (user_id, fullname, branch_id, phone, active) VALUES (?, ?, ?, ?, ?)");
        if ($stmt2) {
            $active = 1;
            mysqli_stmt_bind_param($stmt2, 'isisi', $user_id, $fullname, $branch_id, $phone, $active);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
        }
    }
    mysqli_stmt_close($stmt);
}

echo "<div style='max-width:600px;margin:30px auto;text-align:center'>";

// Show test credentials
echo "<div style='background:#e6ffed;border:2px solid #28a745;padding:30px;border-radius:10px;margin-bottom:30px'>";
echo "<h3 style='color:#28a745;margin-top:0'>✓ Test Account Created!</h3>";
echo "<p style='font-size:16px'><strong>Email:</strong></p>";
echo "<code style='background:white;padding:10px;border-radius:5px;display:block;margin:10px 0;font-size:18px'>test@courier.com</code>";
echo "<p style='font-size:16px'><strong>Password:</strong></p>";
echo "<code style='background:white;padding:10px;border-radius:5px;display:block;margin:10px 0;font-size:18px'>test123</code>";
echo "<p style='font-size:14px;color:#666;margin-top:20px'><em>Role: Employee (Active)</em></p>";
echo "</div>";

// Instructions
echo "<div style='background:#f0f0f0;padding:20px;border-radius:10px;margin-bottom:30px'>";
echo "<h3 style='margin-top:0'>📋 Next Steps:</h3>";
echo "<ol style='text-align:left;display:inline-block'>";
echo "<li>Click '<strong>Go to Login</strong>' button below</li>";
echo "<li>Enter email: <code>test@courier.com</code></li>";
echo "<li>Enter password: <code>test123</code></li>";
echo "<li>Click <strong>Sign In</strong></li>";
echo "<li>You should see the Employee Dashboard</li>";
echo "</ol>";
echo "</div>";

// Buttons
echo "<div style='display:flex;gap:10px;justify-content:center;flex-wrap:wrap'>";
echo "<a href='login.php' style='display:inline-block;padding:15px 30px;background:#0d6efd;color:white;text-decoration:none;border-radius:8px;font-weight:600;font-size:16px;cursor:pointer'>Go to Login</a>";
echo "<a href='index.php' style='display:inline-block;padding:15px 30px;background:#6c757d;color:white;text-decoration:none;border-radius:8px;font-weight:600;font-size:16px'>Back to Home</a>";
echo "</div>";

echo "</div>";

mysqli_close($conn);
?>
