<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once __DIR__ . '/db.php';

echo "<h2 style='color:#0d6efd'>🔧 Complete Login Debugging</h2>";

// 1. Database Connection
echo "<h3>1️⃣ Database Connection:</h3>";
if (!$conn) {
    echo "<div style='background:#ff6b6b;color:white;padding:15px;border-radius:5px'>";
    echo "❌ FAILED - Database not connected";
    echo "</div>";
    exit;
} else {
    echo "<div style='background:#51cf66;color:white;padding:15px;border-radius:5px'>";
    echo "✓ Database connected successfully";
    echo "</div>";
}

// Ensure all tables exist
if (function_exists('ensure_all_tables')) {
    ensure_all_tables($conn);
    echo "<div style='background:#a5d8ff;color:white;padding:10px;border-radius:5px;margin-top:10px'>";
    echo "ℹ️ Tables ensured to exist";
    echo "</div>";
}

// 2. Show Users
echo "<h3 style='margin-top:30px'>2️⃣ Users in Database:</h3>";
$result = mysqli_query($conn, "SELECT id, fullname, email, password, role FROM users");
if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;width:100%'>";
    echo "<tr style='background:#f0f0f0'><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Password (first 30 chars)</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['fullname']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($row['role']) . "</strong></td>";
        echo "<td>" . substr($row['password'], 0, 30) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<div style='background:#ffd43b;color:black;padding:15px;border-radius:5px'>";
    echo "⚠️ NO USERS FOUND - You need to create a user first!";
    echo "</div>";
}

// 3. Show Employees
echo "<h3 style='margin-top:30px'>3️⃣ Employees in Database:</h3>";
$result = mysqli_query($conn, "SELECT e.id, e.user_id, e.fullname, e.branch_id, e.phone, e.active FROM employees e");
if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;width:100%'>";
    echo "<tr style='background:#f0f0f0'><th>Emp ID</th><th>User ID</th><th>Full Name</th><th>Branch ID</th><th>Phone</th><th>Active</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['fullname'] ?: '(NULL)') . "</td>";
        echo "<td>" . ($row['branch_id'] ?: 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['phone']) . "</td>";
        echo "<td>";
        if ($row['active']) {
            echo "<span style='background:#51cf66;color:white;padding:5px 10px;border-radius:3px'>✓ Active</span>";
        } else {
            echo "<span style='background:#ff6b6b;color:white;padding:5px 10px;border-radius:3px'>✗ Inactive</span>";
        }
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<div style='background:#ffd43b;color:black;padding:15px;border-radius:5px'>";
    echo "⚠️ NO EMPLOYEES FOUND - Users exist but no employee records!";
    echo "</div>";
}

// 4. Check employee/dashboard.php exists
echo "<h3 style='margin-top:30px'>4️⃣ Check Dashboard Files:</h3>";
$dash_path = __DIR__ . '/employee/dashboard.php';
if (file_exists($dash_path)) {
    echo "<div style='background:#51cf66;color:white;padding:10px;border-radius:5px'>";
    echo "✓ employee/dashboard.php exists";
    echo "</div>";
} else {
    echo "<div style='background:#ff6b6b;color:white;padding:10px;border-radius:5px'>";
    echo "❌ employee/dashboard.php NOT FOUND!";
    echo "</div>";
}

// 5. Quick login test form
echo "<h3 style='margin-top:30px'>5️⃣ Manual Login Test:</h3>";
?>

<form method="POST" style='background:#f9f9f9;padding:20px;border-radius:5px;max-width:400px'>
    <p>
        <label><strong>Email:</strong><br>
        <input type='email' name='test_email' required style='width:100%;padding:8px;margin-top:5px'>
        </label>
    </p>
    <p>
        <label><strong>Password:</strong><br>
        <input type='password' name='test_password' required style='width:100%;padding:8px;margin-top:5px'>
        </label>
    </p>
    <p>
        <button type='submit' name='do_test' style='width:100%;padding:10px;background:#0d6efd;color:white;border:none;border-radius:5px;font-weight:600;cursor:pointer'>Test Login</button>
    </p>
</form>

<?php
// Test login if form submitted
if ($_POST['do_test'] ?? 0) {
    $test_email = trim($_POST['test_email'] ?? '');
    $test_password = $_POST['test_password'] ?? '';
    
    echo "<div style='background:#f0f0f0;padding:20px;border-radius:5px;margin-top:20px'>";
    echo "<h4>Test Results for: " . htmlspecialchars($test_email) . "</h4>";
    
    // Find user
    $stmt = @mysqli_prepare($conn, "SELECT id, fullname, password, role FROM users WHERE email = ? LIMIT 1");
    if (!$stmt) {
        echo "<div style='color:red'>❌ Database error: " . mysqli_error($conn) . "</div>";
    } else {
        mysqli_stmt_bind_param($stmt, 's', $test_email);
        if (!mysqli_stmt_execute($stmt)) {
            echo "<div style='color:red'>❌ Query failed: " . mysqli_stmt_error($stmt) . "</div>";
        } else {
            mysqli_stmt_bind_result($stmt, $id, $fullname, $hash, $role);
            
            if (mysqli_stmt_fetch($stmt)) {
                echo "<p>✓ User found: ID=$id, Name=$fullname, Role=$role</p>";
                
                // Test password
                $valid = password_verify($test_password, $hash) || ($test_password === $hash);
                if ($valid) {
                    echo "<p style='color:green;font-weight:600'>✓ Password is CORRECT!</p>";
                    
                    // Check employee status
                    if ($role === 'employee') {
                        $emp_res = @mysqli_query($conn, "SELECT active FROM employees WHERE user_id = " . (int)$id . " LIMIT 1");
                        if ($emp_res && $emp_row = mysqli_fetch_assoc($emp_res)) {
                            $active = (int)($emp_row['active'] ?? 0);
                            if ($active) {
                                echo "<p style='color:green;font-weight:600'>✓ Employee is ACTIVE - Should be able to login!</p>";
                            } else {
                                echo "<p style='color:red;font-weight:600'>✗ Employee is INACTIVE - Cannot login!</p>";
                                echo "<p>To fix: Go to Admin → Manage Staff → Toggle Active</p>";
                            }
                        } else {
                            echo "<p style='color:orange;font-weight:600'>⚠️ No employee record found for this user!</p>";
                            echo "<p>The user exists but has no employee profile.</p>";
                        }
                    } else {
                        echo "<p>Role: " . htmlspecialchars($role) . " (not employee)</p>";
                    }
                } else {
                    echo "<p style='color:red;font-weight:600'>✗ Password is WRONG!</p>";
                }
            } else {
                echo "<p style='color:red'>✗ User NOT found with that email!</p>";
            }
        }
        mysqli_stmt_close($stmt);
    }
    echo "</div>";
}

// 6. Create test employee
echo "<h3 style='margin-top:30px'>6️⃣ Create Test Employee:</h3>";
if ($_POST['create_test'] ?? 0) {
    // Clean old test users
    @mysqli_query($conn, "DELETE FROM employees WHERE user_id IN (SELECT id FROM users WHERE email = 'testemployee@courier.com')");
    @mysqli_query($conn, "DELETE FROM users WHERE email = 'testemployee@courier.com'");
    
    // Get branch
    $branch_id = null;
    $b_res = @mysqli_query($conn, "SELECT id FROM branches LIMIT 1");
    if ($b_res && $b_row = mysqli_fetch_assoc($b_res)) {
        $branch_id = $b_row['id'];
    }
    
    // Create user
    $test_email = 'testemployee@courier.com';
    $test_password = 'test123';
    $test_name = 'Test Employee';
    $test_hash = password_hash($test_password, PASSWORD_DEFAULT);
    $test_role = 'employee';
    $test_phone = '9876543210';
    $test_active = 1;
    
    $stmt = @mysqli_prepare($conn, "INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ssss', $test_name, $test_email, $test_hash, $test_role);
        if (mysqli_stmt_execute($stmt)) {
            $new_user_id = mysqli_insert_id($conn);
            
            // Insert employee
            $stmt2 = @mysqli_prepare($conn, "INSERT INTO employees (user_id, fullname, branch_id, phone, active) VALUES (?, ?, ?, ?, ?)");
            if ($stmt2) {
                mysqli_stmt_bind_param($stmt2, 'isisi', $new_user_id, $test_name, $branch_id, $test_phone, $test_active);
                mysqli_stmt_execute($stmt2);
                mysqli_stmt_close($stmt2);
            }
            
            echo "<div style='background:#51cf66;color:white;padding:15px;border-radius:5px'>";
            echo "<h4 style='margin-top:0'>✓ Test Employee Created!</h4>";
            echo "<p><strong>Email:</strong> testemployee@courier.com</p>";
            echo "<p><strong>Password:</strong> test123</p>";
            echo "<p><strong>Status:</strong> Active ✓</p>";
            echo "</div>";
        }
        mysqli_stmt_close($stmt);
    }
} else {
    ?>
    <form method="POST">
        <button type="submit" name="create_test" value="1" style='padding:10px 20px;background:#28a745;color:white;border:none;border-radius:5px;font-weight:600;cursor:pointer'>
            Create Test Employee
        </button>
    </form>
    <?php
}

// Navigation
echo "<div style='margin-top:40px;padding:20px;background:#f0f0f0;border-radius:5px'>";
echo "<a href='login.php' style='display:inline-block;padding:10px 20px;background:#0d6efd;color:white;text-decoration:none;border-radius:5px;margin-right:10px'>Go to Login</a>";
echo "<a href='index.php' style='display:inline-block;padding:10px 20px;background:#6c757d;color:white;text-decoration:none;border-radius:5px'>Back Home</a>";
echo "</div>";

mysqli_close($conn);
?>
