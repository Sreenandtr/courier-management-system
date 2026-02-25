<?php
session_start();
if($_SESSION['role'] != 'employee'){
    header("Location: ../index.php");
}
include_once __DIR__ . '/db.php';
$user_id = $_SESSION['user_id'] ?? 0;
$profile = null;
if ($user_id && $conn) {
    $sql = "SELECT e.fullname, u.email, e.phone, e.branch_id, e.created_at, e.active, b.name AS branch_name, b.city AS branch_city
            FROM employees e
            LEFT JOIN users u ON u.id = e.user_id
            LEFT JOIN branches b ON b.id = e.branch_id
            WHERE e.user_id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $profile = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
}
?>

<h2>Employee Dashboard</h2>
<div style="background:#fff;padding:18px;border-radius:8px;max-width:500px;margin-bottom:24px;box-shadow:0 8px 24px rgba(2,6,23,0.06)">
    <h4>Profile Details</h4>
    <?php if($profile): ?>
        <table style="width:100%;font-size:14px">
            <tr><th style="text-align:left">Full Name:</th><td><?php echo htmlspecialchars($profile['fullname'] ?: '(none)'); ?></td></tr>
            <tr><th style="text-align:left">Email:</th><td><?php echo htmlspecialchars($profile['email'] ?: '(none)'); ?></td></tr>
            <tr><th style="text-align:left">Phone:</th><td><?php echo htmlspecialchars($profile['phone'] ?: '(none)'); ?></td></tr>
            <tr><th style="text-align:left">Branch:</th><td><?php echo $profile['branch_name'] ? htmlspecialchars($profile['branch_name'] . ' — ' . $profile['branch_city']) : '<span style="color:#999">Unassigned</span>'; ?></td></tr>
            <tr><th style="text-align:left">Created At:</th><td><?php echo htmlspecialchars(substr($profile['created_at'],0,10)); ?></td></tr>
            <tr><th style="text-align:left">Status:</th><td><?php echo ($profile['active']) ? '<span style="color:green;font-weight:600">Active</span>' : '<span style="color:red;font-weight:600">Inactive</span>'; ?></td></tr>
        </table>
    <?php else: ?>
        <div style="color:#a00">Profile not found.</div>
    <?php endif; ?>
</div>
<a href="add_parcel.php">Add Parcel</a><br>
<a href="../logout.php">Logout</a>