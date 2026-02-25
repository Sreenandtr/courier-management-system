<?php
session_start();
include_once __DIR__ . '/../db.php';
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

// Ensure supporting tables exist
if (function_exists('ensure_branches_table') && $conn) ensure_branches_table($conn);
if (function_exists('ensure_employees_table') && $conn) ensure_employees_table($conn);

$msg = '';
$branches = [];
if ($conn) {
    $r = @mysqli_query($conn, "SELECT id, name, city FROM branches ORDER BY name ASC");
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) $branches[] = $row;
        mysqli_free_result($r);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $branch_id = intval($_POST['branch_id'] ?? 0);

    if ($fullname === '' || $email === '' || $password === '' || $phone === '') {
        $msg = 'Please provide name, email, phone and password for the employee.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'Please provide a valid email address.';
    } elseif ($branch_id <= 0) {
        $msg = 'Please select a branch for the employee.';
    } elseif (!$conn) {
        $msg = 'Database unavailable.';
    } else {
        // Check duplicate email
        $chk = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
        if ($chk) {
            mysqli_stmt_bind_param($chk, 's', $email);
            mysqli_stmt_execute($chk);
            mysqli_stmt_store_result($chk);
            if (mysqli_stmt_num_rows($chk) > 0) {
                $msg = 'This email is already registered. Choose another email.';
            } else {
                // Insert into users
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'employee';
                $ins = mysqli_prepare($conn, 'INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)');
                if ($ins) {
                    mysqli_stmt_bind_param($ins, 'ssss', $fullname, $email, $hash, $role);
                    if (mysqli_stmt_execute($ins)) {
                        $user_id = mysqli_insert_id($conn);
                        // Insert into employees table (active defaults to 1)
                        $ins2 = mysqli_prepare($conn, 'INSERT INTO employees (user_id, branch_id, fullname, phone) VALUES (?, ?, ?, ?)');
                        if ($ins2) {
                            mysqli_stmt_bind_param($ins2, 'iiss', $user_id, $branch_id, $fullname, $phone);
                            if (mysqli_stmt_execute($ins2)) {
                                $msg = 'Employee added and assigned to branch successfully.';
                            } else {
                                $msg = 'Employee created but failed to set branch: ' . mysqli_error($conn);
                            }
                            mysqli_stmt_close($ins2);
                        } else {
                            $msg = 'User created but employees table error.';
                        }
                    } else {
                        $msg = 'Failed to create user: ' . mysqli_error($conn);
                    }
                    mysqli_stmt_close($ins);
                } else {
                    $msg = 'Database error while creating user.';
                }
            }
            mysqli_stmt_close($chk);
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
    <title>Add Staff - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>body{font-family:Poppins,Arial,Helvetica,sans-serif;background:#f3f4f6;margin:0} .wrap{max-width:820px;margin:40px auto;background:#fff;padding:24px;border-radius:12px;box-shadow:0 8px 24px rgba(2,6,23,0.06)} label{display:block;margin-bottom:8px;font-weight:600} input,select{width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:12px} button{background:#0d6efd;color:#fff;padding:10px 14px;border:0;border-radius:8px;cursor:pointer} .msg{padding:10px;border-radius:8px;margin-bottom:12px} .msg.success{background:#e6ffed;color:#065f46;border:1px solid #b7f5d8} .msg.error{background:#fff0f0;color:#7f1d1d;border:1px solid #fecaca}</style>
</head>
<body>
    <div class="wrap">
        <h2>Add Staff / Employee</h2>
        <?php if($msg): ?>
            <div class="msg <?php echo strpos($msg,'successfully')!==false ? 'success' : 'error'; ?>"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>

        <form method="post">
            <div>
                <label for="fullname">Staff Name</label>
                <input id="fullname" name="fullname" required value="<?php echo htmlspecialchars($_POST['fullname'] ?? ''); ?>">
            </div>

            <div>
                <label for="email">Staff Email</label>
                <input id="email" name="email" type="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <div>
                    <label for="phone">Staff Mobile Number</label>
                    <input id="phone" name="phone" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>
                <div>
                    <label for="branch_id">Branch Name</label>
                    <select id="branch_id" name="branch_id" required>
                        <option value="">-- Select Branch --</option>
                        <?php foreach ($branches as $br): ?>
                            <option value="<?php echo (int)$br['id']; ?>" <?php echo (isset($_POST['branch_id']) && $_POST['branch_id']==$br['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($br['name'] . ($br['city'] ? ' — ' . $br['city'] : '')); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label for="password">Staff Password</label>
                <input id="password" name="password" type="password" required>
            </div>

            <div style="display:flex;gap:12px;margin-top:12px">
                <button type="submit">Submit</button>
                <a href="dashboard.php" style="display:inline-block;padding:10px 14px;border-radius:8px;background:#f3f4f6;color:#111;text-decoration:none">Back</a>
            </div>
        </form>
    </div>
</body>
</html>
