<?php
include_once __DIR__ . '/db.php';

// Ensure tables exist
if (function_exists('ensure_all_tables')) {
    ensure_all_tables($conn);
}

echo "<h2 style='text-align:center;color:#0d6efd'>🔍 Employee Data Verification</h2>";

if (!$conn) {
    echo "<div style='background:#ff6b6b;color:white;padding:20px;border-radius:5px;text-align:center'>";
    echo "<h3>Database NOT Connected!</h3>";
    echo "</div>";
    exit;
}

// 1. Check Users Table
echo "<h3>1️⃣ Users Table (Auth):</h3>";
$users_res = @mysqli_query($conn, "SELECT id, fullname, email, password, role FROM users WHERE role = 'employee'");
if ($users_res && mysqli_num_rows($users_res) > 0) {
    echo "<table border='1' cellpadding='10' style='width:100%;border-collapse:collapse;margin-bottom:20px;font-size:13px'>";
    echo "<tr style='background:#e3f2fd'><th>User ID</th><th>Full Name</th><th>Email</th><th>Password Hash (first 40 chars)</th></tr>";
    $user_count = 0;
    while ($row = mysqli_fetch_assoc($users_res)) {
        $user_count++;
        echo "<tr>";
        echo "<td style='text-align:center;font-weight:600'>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['fullname'] ?: '(empty)') . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td style='font-size:11px'>" . substr($row['password'], 0, 40) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "<p><strong>Total employee users: $user_count</strong></p>";
} else {
    echo "<div style='background:#ffd43b;color:black;padding:15px;border-radius:5px;margin-bottom:20px'>";
    echo "⚠️ No employee users found in 'users' table!";
    echo "</div>";
}

// 2. Check Employees Table
echo "<h3>2️⃣ Employees Table (Profile):</h3>";
$emp_res = @mysqli_query($conn, "SELECT id, user_id, fullname, branch_id, phone, active, created_at FROM employees");
if ($emp_res && mysqli_num_rows($emp_res) > 0) {
    echo "<table border='1' cellpadding='10' style='width:100%;border-collapse:collapse;margin-bottom:20px;font-size:13px'>";
    echo "<tr style='background:#f3e5f5'><th>Emp ID</th><th>User ID</th><th>Full Name</th><th>Branch ID</th><th>Phone</th><th>Active</th><th>Created</th></tr>";
    $emp_count = 0;
    while ($row = mysqli_fetch_assoc($emp_res)) {
        $emp_count++;
        $active_badge = $row['active'] ? '<span style="background:#51cf66;color:white;padding:2px 6px;border-radius:3px;font-size:11px">✓ Yes</span>' : '<span style="background:#ff6b6b;color:white;padding:2px 6px;border-radius:3px;font-size:11px">✗ No</span>';
        echo "<tr>";
        echo "<td style='text-align:center;font-weight:600'>" . $row['id'] . "</td>";
        echo "<td style='text-align:center'>" . $row['user_id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['fullname'] ?: '(NULL)') . "</td>";
        echo "<td style='text-align:center'>" . ($row['branch_id'] ?: '-') . "</td>";
        echo "<td>" . htmlspecialchars($row['phone']) . "</td>";
        echo "<td>" . $active_badge . "</td>";
        echo "<td style='font-size:11px'>" . substr($row['created_at'], 0, 10) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "<p><strong>Total employees: $emp_count</strong></p>";
} else {
    echo "<div style='background:#ffd43b;color:black;padding:15px;border-radius:5px;margin-bottom:20px'>";
    echo "⚠️ No records in 'employees' table!";
    echo "</div>";
}

// 3. Verify Data Consistency
echo "<h3>3️⃣ Data Consistency Check:</h3>";
$consistency_res = @mysqli_query($conn, "
    SELECT 
        u.id AS user_id,
        u.email,
        u.fullname AS user_fullname,
        e.id AS emp_id,
        e.user_id AS emp_user_id,
        e.fullname AS emp_fullname,
        e.active
    FROM users u
    LEFT JOIN employees e ON e.user_id = u.id
    WHERE u.role = 'employee'
");

if ($consistency_res && mysqli_num_rows($consistency_res) > 0) {
    $issues = [];
    echo "<table border='1' cellpadding='10' style='width:100%;border-collapse:collapse;margin-bottom:20px;font-size:13px'>";
    echo "<tr style='background:#fff3cd'><th>User ID</th><th>Email</th><th>User Name</th><th>Has Employee Record?</th><th>Status</th></tr>";
    
    while ($row = mysqli_fetch_assoc($consistency_res)) {
        $has_emp = !empty($row['emp_id']);
        $status = '✓ OK';
        
        if (!$has_emp) {
            $status = '<span style="color:red;font-weight:600">✗ Missing employee record!</span>';
            $issues[] = "User ID {$row['user_id']} ({$row['email']}) has no employee record";
        } elseif ($row['emp_user_id'] != $row['user_id']) {
            $status = '<span style="color:red;font-weight:600">✗ Mismatch!</span>';
            $issues[] = "User ID mismatch for {$row['email']}";
        } elseif (empty($row['emp_fullname'])) {
            $status = '<span style="color:orange;font-weight:600">⚠️ NULL fullname in emp</span>';
            $issues[] = "Employee fullname is NULL for user {$row['user_id']}";
        } elseif (!$row['active']) {
            $status = '<span style="color:red;font-weight:600">✗ INACTIVE!</span>';
            $issues[] = "User {$row['user_id']} is INACTIVE - cannot login";
        }
        
        echo "<tr>";
        echo "<td style='text-align:center;font-weight:600'>" . $row['user_id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . htmlspecialchars($row['user_fullname']) . "</td>";
        echo "<td style='text-align:center'>" . ($has_emp ? "Yes (#{$row['emp_id']})" : '<span style="color:red">NO</span>') . "</td>";
        echo "<td>" . $status . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if (!empty($issues)) {
        echo "<div style='background:#ffcccc;color:red;padding:15px;border-radius:5px;margin-bottom:20px'>";
        echo "<h4 style='margin-top:0;color:red'>⚠️ Issues Found:</h4>";
        echo "<ul>";
        foreach ($issues as $issue) {
            echo "<li>" . htmlspecialchars($issue) . "</li>";
        }
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div style='background:#e6ffed;color:green;padding:15px;border-radius:5px;margin-bottom:20px'>";
        echo "<h4 style='margin-top:0;color:green'>✓ All data is consistent!</h4>";
        echo "</div>";
    }
} else {
    echo "<div style='background:#ffd43b;color:black;padding:15px;border-radius:5px'>";
    echo "No employees to check";
    echo "</div>";
}

// 4. Quick Login Test
echo "<h3 style='margin-top:30px'>4️⃣ Quick Login Test:</h3>";
?>

<form method="POST" style='background:#f9f9f9;padding:20px;border-radius:5px;margin-bottom:20px'>
    <p>
        <label><strong>Test Email:</strong><br>
        <input type='email' name='test_email' required style='width:100%;padding:8px;margin-top:5px;border:1px solid #ccc;border-radius:4px'>
        </label>
    </p>
    <p>
        <label><strong>Test Password:</strong><br>
        <input type='password' name='test_password' required style='width:100%;padding:8px;margin-top:5px;border:1px solid #ccc;border-radius:4px'>
        </label>
    </p>
    <p>
        <button type='submit' name='test_login' value='1' style='width:100%;padding:10px;background:#0d6efd;color:white;border:none;border-radius:4px;font-weight:600;cursor:pointer'>Test Login</button>
    </p>
</form>

<?php
    if ($_POST['test_login'] ?? 0) {
    $test_email = trim($_POST['test_email'] ?? '');
    $test_pass = $_POST['test_password'] ?? '';
    
    echo "<div style='background:#f0f0f0;padding:20px;border-radius:5px;margin-bottom:20px'>";
    echo "<h4>Testing email: " . htmlspecialchars($test_email) . "</h4>";
    
    // Find user
    $test_stmt = @mysqli_prepare($conn, "SELECT id, fullname, password, role FROM users WHERE email = ? LIMIT 1");
    if (!$test_stmt) {
        echo "<p style='color:red'>Error: " . mysqli_error($conn) . "</p>";
    } else {
        mysqli_stmt_bind_param($test_stmt, 's', $test_email);
        mysqli_stmt_execute($test_stmt);
        mysqli_stmt_bind_result($test_stmt, $uid, $uname, $uhash, $urole);
        
        if (mysqli_stmt_fetch($test_stmt)) {
            mysqli_stmt_close($test_stmt); // CLOSE STATEMENT BEFORE RUNNING ANOTHER QUERY!
            
            echo "<p>✓ User found: ID=$uid, Name=$uname, Role=$urole</p>";
            
            // Check password
            $pass_ok = password_verify($test_pass, $uhash) || ($test_pass === $uhash);
            if ($pass_ok) {
                echo "<p style='color:green;font-weight:600'>✓ Password is CORRECT</p>";
                
                // Check employee
                if ($urole === 'employee') {
                    $emp_check = @mysqli_query($conn, "SELECT active FROM employees WHERE user_id = " . (int)$uid . " LIMIT 1");
                    if ($emp_check && $emp_row = mysqli_fetch_assoc($emp_check)) {
                        $is_active = (int)($emp_row['active'] ?? 0);
                        if ($is_active) {
                            echo "<p style='color:green;font-weight:600'>✓ Employee is ACTIVE - Login should work!</p>";
                        } else {
                            echo "<p style='color:red;font-weight:600'>✗ Employee is INACTIVE - Cannot login!</p>";
                        }
                        mysqli_free_result($emp_check);
                    } else {
                        echo "<p style='color:orange;font-weight:600'>⚠️ No employee record found!</p>";
                    }
                }
            } else {
                echo "<p style='color:red;font-weight:600'>✗ Password is WRONG</p>";
            }
        } else {
            mysqli_stmt_close($test_stmt);
            echo "<p style='color:red'>✗ User not found with this email</p>";
        }
    }
    echo "</div>";
}

// 5. Go to Add Staff
echo "<div style='background:#f0f0f0;padding:20px;border-radius:5px;margin-top:30px'>";
echo "<a href='admin/add_employee.php' style='display:inline-block;padding:12px 24px;background:#28a745;color:white;text-decoration:none;border-radius:5px;margin-right:10px;font-weight:600'>+ Add New Staff</a>";
echo "<a href='login.php' style='display:inline-block;padding:12px 24px;background:#0d6efd;color:white;text-decoration:none;border-radius:5px;margin-right:10px;font-weight:600'>Go to Login</a>";
echo "<a href='index.php' style='display:inline-block;padding:12px 24px;background:#6c757d;color:white;text-decoration:none;border-radius:5px;font-weight:600'>Back Home</a>";
echo "</div>";

mysqli_close($conn);
?>
