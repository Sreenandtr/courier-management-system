<?php
session_start();
include_once __DIR__ . '/../db.php';
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

// Ensure branches table exists
if (function_exists('ensure_branches_table')) { ensure_branches_table($conn); }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $country = trim($_POST['country'] ?? '');

    if ($name === '') {
        $msg = 'Branch name is required.';
    } elseif (!$conn) {
        $msg = 'Database unavailable.';
    } else {
        $stmt = mysqli_prepare($conn, 'UPDATE branches SET name = ?, phone = ?, email = ?, address = ?, city = ?, state = ?, pincode = ?, country = ? WHERE id = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssssssssi', $name, $phone, $email, $address, $city, $state, $pincode, $country, $id);
            if (mysqli_stmt_execute($stmt)) {
                $msg = 'Branch updated successfully.';
            } else {
                $msg = 'Failed to update branch.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $msg = 'Database error.';
        }
    }
}

$branch = null;
if ($id && $conn) {
    $stmt = @mysqli_prepare($conn, 'SELECT id, name, phone, email, address, city, state, pincode, country FROM branches WHERE id = ? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $branch = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
}

if (!$branch && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage_branch.php');
    exit;
}
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Edit Branch - Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:Poppins,Arial,Helvetica,sans-serif;background:#f3f4f6;margin:0}
.container{max-width:720px;margin:40px auto}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 8px 24px rgba(2,6,23,0.06)}
input,textarea{width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:12px}
button{background:#0066ff;color:#fff;padding:10px 14px;border:0;border-radius:8px;cursor:pointer}
.msg{padding:10px;border-radius:8px;margin-bottom:12px}
.msg.success{background:#e6ffed;color:#065f46;border:1px solid #b7f5d8}
.msg.error{background:#fff0f0;color:#7f1d1d;border:1px solid #fecaca}
</style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2>Edit Branch</h2>
        <?php if($msg): ?><div class="msg <?php echo strpos($msg,'successfully')!==false ? 'success' : 'error'; ?>"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
            <label>Branch Name</label>
            <input name="name" value="<?php echo htmlspecialchars($branch['name'] ?? ($_POST['name'] ?? '')); ?>" required>
            <label>Contact Number</label>
            <input name="phone" value="<?php echo htmlspecialchars($branch['phone'] ?? ($_POST['phone'] ?? '')); ?>">
            <label>Branch Email</label>
            <input name="email" value="<?php echo htmlspecialchars($branch['email'] ?? ($_POST['email'] ?? '')); ?>">
            <label>Address</label>
            <textarea name="address"><?php echo htmlspecialchars($branch['address'] ?? ($_POST['address'] ?? '')); ?></textarea>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <div>
                    <label>City</label>
                    <input name="city" value="<?php echo htmlspecialchars($branch['city'] ?? ($_POST['city'] ?? '')); ?>">
                </div>
                <div>
                    <label>State</label>
                    <input name="state" value="<?php echo htmlspecialchars($branch['state'] ?? ($_POST['state'] ?? '')); ?>">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:8px">
                <div>
                    <label>Pincode</label>
                    <input name="pincode" value="<?php echo htmlspecialchars($branch['pincode'] ?? ($_POST['pincode'] ?? '')); ?>">
                </div>
                <div>
                    <label>Country</label>
                    <input name="country" value="<?php echo htmlspecialchars($branch['country'] ?? ($_POST['country'] ?? '')); ?>">
                </div>
            </div>
            <div style="display:flex;gap:12px">
                <button type="submit">Save</button>
                <a href="manage_branch.php" style="display:inline-block;padding:10px 14px;border-radius:8px;background:#f3f4f6;color:#111;text-decoration:none">Back</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>