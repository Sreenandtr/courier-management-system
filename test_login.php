<?php
include_once __DIR__ . '/db.php';

// Ensure all tables exist
if (function_exists('ensure_all_tables') && $conn) {
    ensure_all_tables($conn);
    echo "<div style='color:green;background:#e6ffed;padding:10px;margin-bottom:10px;border-radius:5px'>✓ All tables ensured</div>";
}

echo "<h2>Login Diagnostic Test</h2>";

if (!$conn) {
    echo "<div style='color:red;background:#fff0f0;padding:15px;border-radius:5px'>";
    echo "<strong>❌ CRITICAL: Database connection FAILED!</strong>";
    echo "<p>Check your db.php file - host, user, password, database name.</p>";
    echo "</div>";
    exit;
} else {
    echo "<div style='color:green;background:#e6ffed;padding:10px;margin-bottom:10px;border-radius:5px'>✓ Database connected</div>";
}

// Test users table
echo "<h3>Users Table:</h3>";
$res = @mysqli_query($conn, "SELECT id, fullname, email, password, role FROM users LIMIT 5");
if ($res) {
    $count = mysqli_num_rows($res);
    echo "<p>Total users: <strong>$count</strong></p>";
    if ($count > 0) {
        echo "<table border='1' cellpadding='8' style='border-collapse:collapse;margin-bottom:20px'>";
        echo "<tr style='background:#f0f0f0'><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Password Hash (first 20 chars)</th></tr>";
        while ($row = mysqli_fetch_assoc($res)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['fullname'] ?: '(empty)') . "</td>";
            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
            echo "<td>" . htmlspecialchars($row['role']) . "</td>";
            echo "<td>" . substr($row['password'], 0, 20) . "...</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<div style='color:orange;background:#fff3cd;padding:10px;border-radius:5px'>⚠ No users found in database</div>";
    }
} else {
    echo "<div style='color:red'>❌ Error querying users: " . mysqli_error($conn) . "</div>";
}

// Test employees table
echo "<h3>Employees Table:</h3>";
$res = @mysqli_query($conn, "SELECT id, user_id, fullname, active FROM employees LIMIT 5");
if ($res) {
    $count = mysqli_num_rows($res);
    echo "<p>Total employees: <strong>$count</strong></p>";
    if ($count > 0) {
        echo "<table border='1' cellpadding='8' style='border-collapse:collapse;margin-bottom:20px'>";
        echo "<tr style='background:#f0f0f0'><th>ID</th><th>User ID</th><th>FullName</th><th>Active</th></tr>";
        while ($row = mysqli_fetch_assoc($res)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['user_id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['fullname'] ?: '(empty)') . "</td>";
            echo "<td>" . ($row['active'] ? '✓ Yes' : '✗ No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<div style='color:orange;background:#fff3cd;padding:10px;border-radius:5px'>⚠ No employees found in database</div>";
    }
} else {
    echo "<div style='color:red'>❌ Error querying employees: " . mysqli_error($conn) . "</div>";
}

// Test login directly
echo "<h3>Test Login Logic:</h3>";
echo "<form method='POST' style='background:#f9f9f9;padding:15px;border-radius:5px'>";
echo "<input type='hidden' name='test_login' value='1'>";
echo "<p>";
echo "  <label>Email: <input type='email' name='test_email' value='" . htmlspecialchars($_POST['test_email'] ?? '') . "' style='padding:5px;border:1px solid #ccc;border-radius:3px;width:200px'></label><br><br>";
echo "  <label>Password: <input type='password' name='test_password' style='padding:5px;border:1px solid #ccc;border-radius:3px;width:200px'></label><br><br>";
echo "  <button type='submit' style='padding:8px 16px;background:#0d6efd;color:white;border:none;border-radius:4px;cursor:pointer'>Test Login</button>";
echo "</p>";
echo "</form>";

if ($_POST['test_login'] ?? 0) {
    $email = trim($_POST['test_email'] ?? '');
    $password = $_POST['test_password'] ?? '';
    
    if ($email && $password) {
        echo "<div style='background:#f0f0f0;padding:15px;border-radius:5px;margin-top:15px'>";
        echo "<h4>Testing credentials: $email</h4>";
        
        $stmt = @mysqli_prepare($conn, "SELECT id, fullname, password, role FROM users WHERE email = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $id, $fullname, $hash, $role);
            
            if (mysqli_stmt_fetch($stmt)) {
                echo "<p>✓ User found: ID=$id, Name=$fullname, Role=$role</p>";
                
                $valid = password_verify($password, $hash) || ($password === $hash);
                if ($valid) {
                    echo "<p style='color:green;font-weight:600'>✓ Password is CORRECT!</p>";
                    
                    if ($role === 'employee') {
                        $r = @mysqli_query($conn, "SELECT active FROM employees WHERE user_id = " . (int)$id . " LIMIT 1");
                        if ($r && $row = mysqli_fetch_assoc($r)) {
                            $active = (int)($row['active'] ?? 0);
                            echo "<p>Employee active status: " . ($active ? '✓ ACTIVE' : '✗ INACTIVE') . "</p>";
                        }
                    }
                } else {
                    echo "<p style='color:red;font-weight:600'>✗ Password is WRONG!</p>";
                }
            } else {
                echo "<p style='color:red'>✗ User NOT found with that email</p>";
            }
            mysqli_stmt_close($stmt);
        }
        echo "</div>";
    }
}

echo "<br><br><a href='create_test_employee.php' class='btn' style='padding:10px 15px;background:#28a745;color:white;text-decoration:none;border-radius:5px;display:inline-block;margin-right:10px'>Create Test Employee</a>";
echo "<a href='index.php' style='padding:10px 15px;background:#6c757d;color:white;text-decoration:none;border-radius:5px;display:inline-block'>Back to Home</a>";
?>
