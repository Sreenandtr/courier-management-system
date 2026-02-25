<?php
include_once __DIR__ . '/db.php';

// Ensure tables exist
if (function_exists('ensure_users_table') && $conn) ensure_users_table($conn);
if (function_exists('ensure_employees_table') && $conn) ensure_employees_table($conn);
if (function_exists('ensure_branches_table') && $conn) ensure_branches_table($conn);

echo "<h2>Quick Test: Add Test Employee</h2>";

if (!$conn) {
    echo "<div style='color:red'>❌ Database connection FAILED</div>";
    exit;
}

// Delete any existing test employee
@mysqli_query($conn, "DELETE FROM employees WHERE user_id IN (SELECT id FROM users WHERE email = 'testemployee@courier.com')");
@mysqli_query($conn, "DELETE FROM users WHERE email = 'testemployee@courier.com'");

// Get first branch
$branch_id = null;
$res = @mysqli_query($conn, "SELECT id FROM branches LIMIT 1");
if ($res && $row = mysqli_fetch_assoc($res)) {
    $branch_id = $row['id'];
}

// Create test employee
$fullname = 'Test Employee';
$email = 'testemployee@courier.com';
$password = 'test123';
$phone = '9876543210';
$hash = password_hash($password, PASSWORD_DEFAULT);
$role = 'employee';
$active = 1;

// Insert into users
$ins = mysqli_prepare($conn, 'INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)');
if ($ins) {
    mysqli_stmt_bind_param($ins, 'ssss', $fullname, $email, $hash, $role);
    if (mysqli_stmt_execute($ins)) {
        $user_id = mysqli_insert_id($conn);
        echo "<div style='color:green;font-weight:600;margin-bottom:10px'>✓ User created (ID: $user_id)</div>";
        
        // Insert into employees
        $ins2 = mysqli_prepare($conn, 'INSERT INTO employees (user_id, fullname, branch_id, phone, active) VALUES (?, ?, ?, ?, ?)');
        if ($ins2) {
            mysqli_stmt_bind_param($ins2, 'isisi', $user_id, $fullname, $branch_id, $phone, $active);
            if (mysqli_stmt_execute($ins2)) {
                echo "<div style='color:green;font-weight:600;margin-bottom:20px'>✓ Employee record created</div>";
                
                echo "<div style='background:#e6ffed;border:1px solid #b7f5d8;padding:15px;border-radius:5px;margin-bottom:20px'>";
                echo "<h3 style='margin-top:0'>✓ Test Employee Created!</h3>";
                echo "<p><strong>Email:</strong> <code>testemployee@courier.com</code></p>";
                echo "<p><strong>Password:</strong> <code>test123</code></p>";
                echo "<p><strong>Status:</strong> Active ✓</p>";
                echo "</div>";
                
                echo "<div style='background:#f0f0f0;padding:15px;border-radius:5px'>";
                echo "<p><strong>Now you can:</strong></p>";
                echo "<ol>";
                echo "<li><a href='index.php'>Go to Home</a></li>";
                echo "<li>Click 'Login'</li>";
                echo "<li>Use email: <code>testemployee@courier.com</code></li>";
                echo "<li>Use password: <code>test123</code></li>";
                echo "<li>Login should work now!</li>";
                echo "</ol>";
                echo "</div>";
            } else {
                echo "<div style='color:red'>❌ Failed to create employee record: " . mysqli_error($conn) . "</div>";
            }
            mysqli_stmt_close($ins2);
        }
    } else {
        echo "<div style='color:red'>❌ Failed to create user: " . mysqli_error($conn) . "</div>";
    }
    mysqli_stmt_close($ins);
}

mysqli_close($conn);
?>
