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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $country = trim($_POST['country'] ?? '');

    if ($name === '') {
        $msg = 'Branch name is required.';
    } elseif (!$conn) {
        $msg = 'Database unavailable.';
    } else {
        $stmt = mysqli_prepare($conn, 'INSERT INTO branches (name, phone, email, address, city, state, pincode, country) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssssssss', $name, $contact, $email, $address, $city, $state, $pincode, $country);
            if (mysqli_stmt_execute($stmt)) {
                $msg = 'Branch added successfully.';
            } else {
                $msg = 'Failed to add branch: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        } else {
            $msg = 'Database error: could not prepare statement.';
        }
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Add Branch - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body{font-family:Poppins,Arial,Helvetica,sans-serif;background:#f3f4f6;margin:0}
        .wrap{max-width:720px;margin:40px auto;background:#fff;padding:24px;border-radius:12px;box-shadow:0 8px 24px rgba(2,6,23,0.06)}
        label{display:block;margin-bottom:8px;font-weight:600}
        input,textarea{width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:12px}
        button{background:#0066ff;color:#fff;padding:10px 14px;border:0;border-radius:8px;cursor:pointer}
        .msg{padding:10px;border-radius:8px;margin-bottom:12px}
        .msg.success{background:#e6ffed;color:#065f46;border:1px solid #b7f5d8}
        .msg.error{background:#fff0f0;color:#7f1d1d;border:1px solid #fecaca}
    </style>
</head>
<body>
    <div class="wrap">
        <h2>Add Branch</h2>
        <?php if($msg): ?>
            <div class="msg <?php echo strpos($msg,'successfully')!==false ? 'success' : 'error'; ?>"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>

        <form method="post">
            <div>
                <label for="name">Branch Name</label>
                <input id="name" name="name" required>
            </div>
            <div>
                <label for="contact">Branch Contact Number</label>
                <input id="contact" name="contact" placeholder="e.g. 1234567890">
            </div>
            <div>
                <label for="email">Branch Email</label>
                <input id="email" name="email" type="email" placeholder="optional">
            </div>
            <div>
                <label for="address">Branch Address</label>
                <textarea id="address" name="address" rows="2"></textarea>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <div>
                    <label for="city">Branch City</label>
                    <input id="city" name="city">
                </div>
                <div>
                    <label for="state">Branch State</label>
                    <input id="state" name="state">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:8px">
                <div>
                    <label for="pincode">Branch Pincode</label>
                    <input id="pincode" name="pincode">
                </div>
                <div>
                    <label for="country">Branch Country</label>
                    <input id="country" name="country" value="<?php echo htmlspecialchars($_POST['country'] ?? ''); ?>">
                </div>
            </div>
            <div style="display:flex;gap:12px;margin-top:12px">
                <button type="submit">Add Branch</button>
                <a href="dashboard.php" style="display:inline-block;padding:10px 14px;border-radius:8px;background:#f3f4f6;color:#111;text-decoration:none">Back</a>
            </div>
        </form>
    </div>
</body>
</html>