<?php
session_start();
include_once __DIR__ . '/../db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header('Location: ../index.php');
    exit();
}

// ensure table
if ($conn) ensure_complaints_table($conn);

// Handle POST actions: toggle_status, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id > 0) {
        if ($action === 'toggle') {
            $res = @mysqli_query($conn, "SELECT status FROM complaints WHERE id = " . $id . " LIMIT 1");
            if ($res && $row = mysqli_fetch_assoc($res)) {
                $new = ($row['status'] === 'open') ? 'closed' : 'open';
                $stmt = mysqli_prepare($conn, "UPDATE complaints SET status = ? WHERE id = ?");
                if ($stmt) { mysqli_stmt_bind_param($stmt, 'si', $new, $id); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); }
            }
        } elseif ($action === 'delete') {
            $stmt = mysqli_prepare($conn, "DELETE FROM complaints WHERE id = ?");
            if ($stmt) { mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); }
        }
    }
    // redirect back to avoid resubmission
    header('Location: view_complaints.php');
    exit();
}

// Fetch complaints
$complaints = [];
if ($conn) {
    $res = @mysqli_query($conn, "SELECT id, user_id, name, email, subject, message, status, created_at FROM complaints ORDER BY created_at DESC LIMIT 1000");
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) $complaints[] = $r;
        mysqli_free_result($res);
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>View Complaints - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{font-family:Poppins,Inter,Arial;margin:0;background:#f3f4f6}
        .wrap{max-width:1100px;margin:24px auto;padding:18px}
        .card{padding:16px;background:#fff;border-radius:8px}
        table td, table th {vertical-align: middle}
    </style>
</head>
<body>
    <div class="wrap">
        <h3>Complaints</h3>
        <div class="card mt-3">
            <?php if (empty($complaints)): ?>
                <div class="p-4">No complaints found.</div>
            <?php else: ?>
                <div style="overflow:auto">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $c): ?>
                            <tr>
                                <td><?php echo (int)$c['id']; ?></td>
                                <td><?php echo htmlspecialchars($c['name'] ?: '(anon)'); ?></td>
                                <td><?php echo htmlspecialchars($c['email'] ?: ''); ?></td>
                                <td><?php echo htmlspecialchars($c['subject'] ?: ''); ?></td>
                                <td style="max-width:300px;white-space:pre-wrap;overflow:hidden;text-overflow:ellipsis"><?php echo htmlspecialchars($c['message']); ?></td>
                                <td><?php echo htmlspecialchars($c['status']); ?></td>
                                <td><?php echo htmlspecialchars($c['created_at']); ?></td>
                                <td>
                                    <form method="post" style="display:inline">
                                        <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <button class="btn btn-sm btn-<?php echo $c['status']==='open' ? 'warning' : 'success'; ?>" type="submit"><?php echo $c['status']==='open' ? 'Mark Closed' : 'Reopen'; ?></button>
                                    </form>
                                    <form method="post" style="display:inline;margin-left:6px" onsubmit="return confirm('Delete this complaint?');">
                                        <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
