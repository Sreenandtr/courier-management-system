<?php
session_start();
include_once __DIR__ . '/../db.php';
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

// Ensure tables exist
if (function_exists('ensure_employees_table') && $conn) ensure_employees_table($conn);
if (function_exists('ensure_branches_table') && $conn) ensure_branches_table($conn);

$msg = '';
// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    $delId = intval($_POST['delete_user_id']);
    if ($conn && $delId) {
        // delete employee row first
        @mysqli_query($conn, "DELETE FROM employees WHERE user_id = " . $delId);
        @mysqli_query($conn, "DELETE FROM users WHERE id = " . $delId);
        $msg = 'Staff removed.';
    }
}

// Fetch staff list
$staff = [];
if ($conn) {
    $sql = "SELECT u.id AS user_id, u.fullname AS user_fullname, e.fullname, u.email, e.phone, e.branch_id, e.active, b.name AS branch_name, b.city AS branch_city
            FROM users u
            LEFT JOIN employees e ON e.user_id = u.id
            LEFT JOIN branches b ON b.id = e.branch_id
            WHERE u.role = 'employee' ORDER BY u.id DESC";
    $res = @mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) $staff[] = $row;
        mysqli_free_result($res);
    }
}

?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Staff - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{font-family:Arial,Helvetica,sans-serif;padding:20px;background:#f6f7fb} .box{background:#fff;padding:18px;border-radius:8px;box-shadow:0 8px 24px rgba(2,6,23,0.06)}</style>
</head>
<body>
    <div class="box">
        <h3>Manage Staff</h3>
        <?php if($msg): ?><div class="alert alert-info"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if(empty($staff)): ?>
            <p>No staff found. Use <a href="add_employee.php">Add Staff</a> to create one.</p>
        <?php else: ?>
            <div style="overflow:auto">
            <table class="table table-striped">
                <thead>
                    <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Branch</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach($staff as $s): ?>
                    <tr>
                        <td><?php echo (int)$s['user_id']; ?></td>
                        <td><?php echo htmlspecialchars($s['fullname'] ?: $s['user_fullname']); ?></td>
                        <td><?php echo htmlspecialchars($s['email']); ?></td>
                        <td><?php echo htmlspecialchars($s['phone']); ?></td>
                        <td><?php echo htmlspecialchars($s['branch_name'] ? $s['branch_name'] . ' — ' . $s['branch_city'] : 'Unassigned'); ?></td>
                        <td class="status-cell" data-user-id="<?php echo (int)$s['user_id']; ?>"><?php echo (isset($s['active']) && $s['active']) ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>'; ?></td>
                        <td>
                            <a class="btn btn-sm btn-secondary" href="edit_employee.php?id=<?php echo (int)$s['user_id']; ?>">Edit</a>
                            <button class="btn btn-sm btn-outline-primary toggle-active" data-user-id="<?php echo (int)$s['user_id']; ?>"><?php echo (isset($s['active']) && $s['active']) ? 'Deactivate' : 'Activate'; ?></button>
                            <form style="display:inline" method="post" onsubmit="return confirm('Remove this staff member?');">
                                <input type="hidden" name="delete_user_id" value="<?php echo (int)$s['user_id']; ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
        <p><a href="add_employee.php" class="btn btn-primary">Add Staff</a> <a href="dashboard.php" class="btn btn-light">Back</a></p>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function(){
        document.querySelectorAll('.toggle-active').forEach(function(btn){
            btn.addEventListener('click', function(e){
                var userId = btn.getAttribute('data-user-id');
                btn.disabled = true;
                fetch('toggle_employee.php', {
                    method: 'POST',
                    headers: {'Content-Type':'application/x-www-form-urlencoded'},
                    body: 'user_id=' + encodeURIComponent(userId)
                }).then(function(res){ return res.json(); }).then(function(data){
                    btn.disabled = false;
                    if (data && data.success) {
                        // update status cell badge and button text
                        var cell = document.querySelector('.status-cell[data-user-id="' + userId + '"]');
                        if (cell) {
                            cell.innerHTML = data.active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>';
                        }
                        btn.textContent = data.active ? 'Deactivate' : 'Activate';
                    } else {
                        alert('Toggle failed: ' + (data.error || 'unknown'));
                    }
                }).catch(function(err){ btn.disabled = false; alert('Request failed'); });
            });
        });
    });
    </script>
</body>
</html>
