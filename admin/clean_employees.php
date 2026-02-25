<?php
session_start();
include_once __DIR__ . '/../db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

if (!$conn) {
    die('Database unavailable.');
}

// Delete employees with NULL fullname
$del1 = @mysqli_query($conn, "DELETE FROM employees WHERE fullname IS NULL OR fullname = ''");
if ($del1) {
    echo "Deleted " . mysqli_affected_rows($conn) . " employee records with NULL fullname.<br>";
}

// Get remaining employees and delete the test ones if user_id = 5
$del2 = @mysqli_query($conn, "DELETE FROM users WHERE id = 5 AND role = 'employee'");
if ($del2) {
    echo "Deleted user id=5.<br>";
}

// Show current employees
echo "<h3>Current Employees:</h3>";
$res = @mysqli_query($conn, "SELECT e.id, e.user_id, e.fullname, e.branch_id, e.phone, e.active, e.created_at FROM employees ORDER BY e.id");
if ($res && mysqli_num_rows($res) > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>User ID</th><th>Fullname</th><th>Branch</th><th>Phone</th><th>Active</th><th>Created</th></tr>";
    while ($row = mysqli_fetch_assoc($res)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . ($row['fullname'] ?: '<span style="color:red">NULL</span>') . "</td>";
        echo "<td>" . ($row['branch_id'] ?: 'N/A') . "</td>";
        echo "<td>" . ($row['phone'] ?: 'N/A') . "</td>";
        echo "<td>" . ($row['active'] ? 'Yes' : 'No') . "</td>";
        echo "<td>" . substr($row['created_at'], 0, 10) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No employees found.";
}

echo "<br><br><a href='add_employee.php' class='btn btn-primary'>Add Test Employee</a> <a href='manage_staff.php' class='btn btn-secondary'>Manage Staff</a>";
?>
