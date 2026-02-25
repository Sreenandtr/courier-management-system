<?php
session_start();
include_once __DIR__ . '/../db.php';
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

// Ensure branches table exists
if (function_exists('ensure_branches_table')) { ensure_branches_table($conn); }

$msg = '';

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete' && !empty($_POST['id'])) {
    $id = (int)$_POST['id'];
    if ($conn) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM branches WHERE id = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            if (mysqli_stmt_execute($stmt)) {
                $msg = 'Branch deleted successfully.';
            } else {
                $msg = 'Failed to delete branch.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $msg = 'Database error.';
        }
    } else {
        $msg = 'Database unavailable.';
    }
}

// Fetch branches
$branches = [];
if ($conn) {
    $res = @mysqli_query($conn, 'SELECT id, name, phone, email, address, city, state, pincode, country, created_at FROM branches ORDER BY id DESC');
    if ($res) $branches = mysqli_fetch_all($res, MYSQLI_ASSOC);
}
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Branches - Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
body{font-family:Poppins,Arial,Helvetica,sans-serif;background:#f3f4f6;margin:0}
.wrapper{display:flex}
.sidebar{width:240px;background:#1e1e2f;color:#ccc;min-height:100vh;padding-top:20px}
.content{flex:1;padding:30px;margin-left:0}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 8px 24px rgba(2,6,23,0.06)}
.table{width:100%;border-collapse:collapse;margin-top:12px}
.table th,.table td{padding:10px;border-bottom:1px solid #eef2ff;text-align:left}
.btn{display:inline-block;padding:8px 12px;border-radius:6px;text-decoration:none;color:#fff}
.btn-edit{background:#0d6efd}
.btn-delete{background:#dc3545}
.msg{padding:10px;border-radius:8px;margin-bottom:12px}
.msg.success{background:#e6ffed;color:#065f46;border:1px solid #b7f5d8}
.msg.error{background:#fff0f0;color:#7f1d1d;border:1px solid #fecaca}
</style>
</head>
<body>
<div class="content" style="max-width:1200px;margin:40px auto">
    <h2>Manage Branches</h2>
    <p><a href="add_branch.php" class="btn" style="background:#0066ff;margin-bottom:12px">Add Branch</a></p>
    <?php if($msg): ?>
        <div class="msg <?php echo strpos($msg,'successfully')!==false ? 'success' : 'error'; ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>S.NO</th>
                    <th>Branch Name</th>
                    <th>Contact</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>City</th>
                    <th>State</th>
                    <th>Pincode</th>
                    <th>Country</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($branches)===0): ?>
                    <tr><td colspan="6">No branches found.</td></tr>
                <?php else: $i=1; foreach($branches as $b): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><?php echo htmlspecialchars($b['name']); ?></td>
                            <td><?php echo htmlspecialchars($b['phone']); ?></td>
                            <td><?php echo htmlspecialchars($b['email']); ?></td>
                            <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo htmlspecialchars($b['address']); ?></td>
                            <td><?php echo htmlspecialchars($b['city']); ?></td>
                            <td><?php echo htmlspecialchars($b['state']); ?></td>
                            <td><?php echo htmlspecialchars($b['pincode']); ?></td>
                            <td><?php echo htmlspecialchars($b['country']); ?></td>
                            <td><?php echo htmlspecialchars($b['created_at']); ?></td>
                            <td>
                                <a class="btn btn-edit" href="edit_branch.php?id=<?php echo $b['id']; ?>">Edit</a>
                                <form method="post" style="display:inline" onsubmit="return confirm('Delete this branch?');">
                                    <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-delete" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
