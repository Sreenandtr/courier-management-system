<?php
include_once __DIR__ . '/db.php';

echo "<h2>DEBUG: Database Status</h2>";

if (!$conn) {
    echo "<div style='color:red'>❌ Database connection FAILED</div>";
    exit;
}

echo "<div style='color:green'>✓ Database connected</div><br>";

// Check users table
echo "<h3>Users Table:</h3>";
$res = @mysqli_query($conn, "SELECT id, fullname, email, role FROM users");
if ($res && mysqli_num_rows($res) > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>FullName</th><th>Email</th><th>Role</th></tr>";
    while ($row = mysqli_fetch_assoc($res)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['fullname']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . htmlspecialchars($row['role']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<div style='color:red'>❌ No users found</div>";
}

// Check employees table
echo "<h3>Employees Table:</h3>";
$res = @mysqli_query($conn, "SELECT id, user_id, fullname, branch_id, phone, active, created_at FROM employees");
if ($res && mysqli_num_rows($res) > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>User ID</th><th>FullName</th><th>Branch ID</th><th>Phone</th><th>Active</th><th>Created</th></tr>";
    while ($row = mysqli_fetch_assoc($res)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['fullname'] ?: '<span style="color:red">NULL</span>') . "</td>";
        echo "<td>" . ($row['branch_id'] ?: 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['phone']) . "</td>";
        echo "<td>" . ($row['active'] ? '✓ Yes' : '✗ No (INACTIVE)') . "</td>";
        echo "<td>" . substr($row['created_at'], 0, 10) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<div style='color:red'>❌ No employees found</div>";
}

// Show how to add test employee
echo "<h3>To Add Test Employee:</h3>";
echo "<ol>";
echo "<li>Go to <a href='admin/add_employee.php'>Admin → Add Staff</a></li>";
echo "<li>Fill in: Name, Email, Password, Branch (optional), check 'Active'</li>";
echo "<li>Submit the form</li>";
echo "<li>Then try login with that email/password</li>";
echo "</ol>";

echo "<br><br><a href='index.php' class='btn' style='padding:10px 15px;background:#0d6efd;color:white;text-decoration:none;border-radius:5px'>Back to Home</a>";
?>
