<?php
session_start();
include_once __DIR__ . '/../db.php';
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

if (function_exists('ensure_branches_table') && $conn) ensure_branches_table($conn);
if (function_exists('ensure_employees_table') && $conn) ensure_employees_table($conn);

$msg = '';
$id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
if (!$id) {
    echo "Invalid staff id.";
    exit;
}

// Fetch branches
$branches = [];
if ($conn) {
    $r = @mysqli_query($conn, "SELECT id, name, city FROM branches ORDER BY name ASC");
    if ($r) { while ($row = mysqli_fetch_assoc($r)) $branches[] = $row; mysqli_free_result($r); }
}

// Load existing user + employee
$user = null; $employee = null;
if ($conn) {
    $sql = "SELECT u.id,u.fullname AS user_fullname,u.email,e.fullname,e.phone,e.branch_id,e.active FROM users u LEFT JOIN employees e ON e.user_id=u.id WHERE u.id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
}

if (!$user) {
    echo "Staff not found.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $branch_id = intval($_POST['branch_id'] ?? 0) ?: null;
    $password = $_POST['password'] ?? '';
    $active = isset($_POST['active']) ? 1 : 0;

    if ($fullname === '' || $email === '') {
        $msg = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'Invalid email.';
    } elseif (!$conn) {
        $msg = 'Database unavailable.';
    } else {
        // check if email used by another user
        $chk = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        if ($chk) {
            mysqli_stmt_bind_param($chk, 'si', $email, $id);
            mysqli_stmt_execute($chk);
            mysqli_stmt_store_result($chk);
            if (mysqli_stmt_num_rows($chk) > 0) {
                $msg = 'Email already used by another account.';
                mysqli_stmt_close($chk);
            } else {
                mysqli_stmt_close($chk);
                // update users
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = mysqli_prepare($conn, 'UPDATE users SET fullname = ?, email = ?, password = ? WHERE id = ?');
                    mysqli_stmt_bind_param($upd, 'sssi', $fullname, $email, $hash, $id);
                } else {
                    $upd = mysqli_prepare($conn, 'UPDATE users SET fullname = ?, email = ? WHERE id = ?');
                    mysqli_stmt_bind_param($upd, 'ssi', $fullname, $email, $id);
                }
                if ($upd) {
                    if (mysqli_stmt_execute($upd)) {
                        mysqli_stmt_close($upd);
                        // update or insert into employees
                        $res = @mysqli_query($conn, "SELECT id FROM employees WHERE user_id = " . (int)$id . " LIMIT 1");
                        if ($res && mysqli_num_rows($res) > 0) {
                            $eup = mysqli_prepare($conn, 'UPDATE employees SET fullname = ?, branch_id = ?, phone = ?, active = ? WHERE user_id = ?');
                            if ($eup) {
                                mysqli_stmt_bind_param($eup, 'sisii', $fullname, $branch_id, $phone, $active, $id);
                                mysqli_stmt_execute($eup);
                                mysqli_stmt_close($eup);
                            }
                        } else {
                            $ein = mysqli_prepare($conn, 'INSERT INTO employees (user_id, fullname, branch_id, phone, active) VALUES (?, ?, ?, ?, ?)');
                            if ($ein) {
                                mysqli_stmt_bind_param($ein, 'isisi', $id, $fullname, $branch_id, $phone, $active);
                                mysqli_stmt_execute($ein);
                                mysqli_stmt_close($ein);
                            }
                        }
                        $msg = 'Staff updated successfully.';
                        // reload user
                        $user['fullname'] = $fullname;
                        $user['email'] = $email;
                    } else {
                        $msg = 'Failed to update user: ' . mysqli_error($conn);
                    }
                } else {
                    $msg = 'Database error preparing update.';
                }
            }
        } else {
            $msg = 'Database error while checking email.';
        }
    }
}

?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Edit Staff - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>body{font-family:Poppins,Arial,Helvetica,sans-serif;background:#f3f4f6;margin:0} .wrap{max-width:820px;margin:40px auto;background:#fff;padding:24px;border-radius:12px;box-shadow:0 8px 24px rgba(2,6,23,0.06)} label{display:block;margin-bottom:8px;font-weight:600} input,select{width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:12px} button{background:#0d6efd;color:#fff;padding:10px 14px;border:0;border-radius:8px;cursor:pointer} .msg{padding:10px;border-radius:8px;margin-bottom:12px} .msg.success{background:#e6ffed;color:#065f46;border:1px solid #b7f5d8} .msg.error{background:#fff0f0;color:#7f1d1d;border:1px solid #fecaca}</style>
</head>
<body>
    <div class="wrap">
        <h2>Edit Staff</h2>
        <?php if($msg): ?>
            <div class="msg <?php echo strpos($msg,'successfully')!==false ? 'success' : 'error'; ?>"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <div>
                <label for="fullname">Staff Name</label>
                <input id="fullname" name="fullname" required value="<?php echo htmlspecialchars($user['fullname'] ?: $user['user_fullname']); ?>">
            </div>
            <div>
                <label for="email">Staff Email</label>
                <input id="email" name="email" type="email" required value="<?php echo htmlspecialchars($user['email']); ?>">
            </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <div>
                    <label for="phone">Staff Mobile Number</label>
                    <input id="phone" name="phone" placeholder="optional" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                </div>
                <div>
                    <label for="branch_id">Branch Name</label>
                    <select id="branch_id" name="branch_id">
                        <option value="">-- Select Branch (optional) --</option>
                        <?php foreach ($branches as $br): ?>
                            <option value="<?php echo (int)$br['id']; ?>" <?php echo (isset($user['branch_id']) && $user['branch_id']==$br['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($br['name'] . ($br['city'] ? ' — ' . $br['city'] : '')); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label><input type="checkbox" name="active" value="1" <?php echo (isset($user['active']) ? ($user['active'] ? 'checked' : '') : 'checked'); ?>> Active account</label>
            </div>
            <div>
                <label for="password">New Password (leave blank to keep current)</label>
                <input id="password" name="password" type="password">
            </div>
            <div style="display:flex;gap:12px;margin-top:12px">
                <button type="submit">Save Changes</button>
                <a href="manage_staff.php" style="display:inline-block;padding:10px 14px;border-radius:8px;background:#f3f4f6;color:#111;text-decoration:none">Back</a>
            </div>
        </form>
    </div>
</body>
</html>
