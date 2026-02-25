<?php
session_start();
include_once __DIR__ . '/../db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header('Location: ../index.php');
    exit();
}

// Ensure tables
if (function_exists('ensure_parcels_table') && $conn) ensure_parcels_table($conn);
if (function_exists('ensure_employees_table') && $conn) ensure_employees_table($conn);
if (function_exists('ensure_branches_table') && $conn) ensure_branches_table($conn);

$msg = '';
$user_id = (int)($_SESSION['user_id'] ?? 0);
$branch_from = null;

// fetch employee branch
if ($conn && $user_id) {
    $r = @mysqli_query($conn, "SELECT branch_id FROM employees WHERE user_id = " . $user_id . " LIMIT 1");
    if ($r && $row = mysqli_fetch_assoc($r)) {
        $branch_from = $row['branch_id'];
        mysqli_free_result($r);
    }
}

// fetch branches for destination
$branches = [];
if ($conn) {
    $r = @mysqli_query($conn, "SELECT id, name, city FROM branches ORDER BY name ASC");
    if ($r) { while ($row = mysqli_fetch_assoc($r)) $branches[] = $row; mysqli_free_result($r); }
}

// helper: generate unique tracking id
function generate_tracking_id($conn) {
    $tries = 0;
    do {
        // generate compact id: TRK + 5 alphanumeric chars
        try {
            $rand = bin2hex(random_bytes(3)); // 6 hex chars
            $id = 'TRK' . strtoupper(substr($rand, 0, 5));
        } catch (Exception $e) {
            $id = 'TRK' . strtoupper(substr(md5(uniqid('', true)), 0, 5));
        }
        // use simple query to check existence to avoid prepared-statement exceptions
        $q = "SELECT 1 FROM parcels WHERE tracking_id = '" . mysqli_real_escape_string($conn, $id) . "' LIMIT 1";
        $res = @mysqli_query($conn, $q);
        $exists = ($res && mysqli_num_rows($res) > 0);
        $tries++;
    } while ($exists && $tries < 10);
    return $id;
}

// generate default tracking id for form display
$tracking_id_default = $conn ? generate_tracking_id($conn) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect sender details (from employee where possible) and recipient + parcel details
    $tracking_id = trim($_POST['tracking_id'] ?? '');
    // ensure tracking id exists and is unique; if not, generate a new one
    if ($tracking_id === '') {
        $tracking_id = generate_tracking_id($conn);
    } elseif ($conn) {
        $q = "SELECT 1 FROM parcels WHERE tracking_id = '" . mysqli_real_escape_string($conn, $tracking_id) . "' LIMIT 1";
        $r = @mysqli_query($conn, $q);
        if ($r && mysqli_num_rows($r) > 0) {
            $tracking_id = generate_tracking_id($conn);
        }
    }
    $sender_name = trim($_POST['sender_name'] ?? '');
    $sender_phone = trim($_POST['sender_phone'] ?? '');
    $sender_address = trim($_POST['sender_address'] ?? '');
    $sender_city = trim($_POST['sender_city'] ?? '');
    $sender_state = trim($_POST['sender_state'] ?? '');
    $sender_pincode = trim($_POST['sender_pincode'] ?? '');

    $recipient_name = trim($_POST['recipient_name'] ?? '');
    $recipient_phone = trim($_POST['recipient_phone'] ?? '');
    $recipient_address = trim($_POST['recipient_address'] ?? '');
    $recipient_city = trim($_POST['recipient_city'] ?? '');
    $recipient_state = trim($_POST['recipient_state'] ?? '');
    $recipient_pincode = trim($_POST['recipient_pincode'] ?? '');

    $description = trim($_POST['description'] ?? '');
    $weight = trim($_POST['weight'] ?? '');
    $dim_length = trim($_POST['dim_length'] ?? '');
    $dim_width = trim($_POST['dim_width'] ?? '');
    $dim_height = trim($_POST['dim_height'] ?? '');
    $price = trim($_POST['price'] ?? '');

    $branch_to = intval($_POST['branch_to'] ?? 0) ?: null;

    // basic validation
    if ($tracking_id === '' || $recipient_name === '' || $recipient_phone === '' || !$branch_to) {
        $msg = 'Please fill all required fields (tracking id, recipient name/phone and destination branch).';
    } elseif (!$conn) {
        $msg = 'Database unavailable.';
    } else {
        $ins = mysqli_prepare($conn, 'INSERT INTO parcels (tracking_id, user_id, branch_from, branch_to, status, recipient_name, recipient_phone, recipient_address, recipient_city, recipient_state, recipient_pincode, sender_name, sender_phone, sender_address, sender_city, sender_state, sender_pincode, description, weight, dim_length, dim_width, dim_height, price) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if ($ins) {
            $status = 'New';
            // types: tracking_id(s), user_id(i), branch_from(i), branch_to(i), status(s) + remaining fields all strings
            $types = 'siii' . str_repeat('s', 19); // total 23 parameters
            mysqli_stmt_bind_param($ins, $types, $tracking_id, $user_id, $branch_from, $branch_to, $status, $recipient_name, $recipient_phone, $recipient_address, $recipient_city, $recipient_state, $recipient_pincode, $sender_name, $sender_phone, $sender_address, $sender_city, $sender_state, $sender_pincode, $description, $weight, $dim_length, $dim_width, $dim_height, $price);
            if (mysqli_stmt_execute($ins)) {
                $msg = 'Parcel added successfully.';
            } else {
                $msg = 'Failed to add parcel: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($ins);
        } else {
            $msg = 'Database error preparing parcel insert.';
        }
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Add Parcel - Staff</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body{font-family:Poppins,Arial,Helvetica,sans-serif;background:#f3f4f6;margin:0}
        .wrap{max-width:1200px;margin:28px auto;background:#fff;padding:28px;border-radius:12px;box-shadow:0 12px 36px rgba(2,6,23,0.08)}
        /* Box styling for form sections */
        .box{background:#fff;padding:22px;border-radius:10px;margin-bottom:22px;box-shadow:0 8px 24px rgba(2,6,23,0.06)}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:20px}
        label{display:block;margin-bottom:8px;font-weight:600}
        input,select,textarea{width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:12px}
        button{background:#0d6efd;color:#fff;padding:10px 14px;border:0;border-radius:8px;cursor:pointer}
        @media (max-width:900px){.form-grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <div class="wrap">
        <h2>Add Parcel</h2>
        <?php if ($msg): ?>
            <div style="padding:10px;margin-bottom:12px;border-radius:8px;background:#eef2ff;color:#0b3d91"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="form-grid">
                <div class="box">
                    <h4 style="margin-top:0">Sender Detail</h4>
                    <div>
                        <label>Sender Branch</label>
                        <input type="text" value="<?php echo htmlspecialchars(($branch_from && isset($branches) && count($branches)) ? (array_values(array_filter($branches, function($b) use ($branch_from){ return $b['id']==$branch_from; })) ? array_values(array_filter($branches, function($b) use ($branch_from){ return $b['id']==$branch_from; }))[0]['name'] : '') : ''); ?>" readonly style="width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:6px;margin-bottom:10px">
                    </div>
                    <div>
                        <label for="sender_name">Sender Name</label>
                        <input id="sender_name" name="sender_name" value="<?php echo htmlspecialchars($_POST['sender_name'] ?? ''); ?>">
                    </div>
                    <div>
                        <label for="sender_phone">Sender Contact Number</label>
                        <input id="sender_phone" name="sender_phone" value="<?php echo htmlspecialchars($_POST['sender_phone'] ?? ''); ?>">
                    </div>
                    <div>
                        <label for="sender_address">Sender Address</label>
                        <textarea id="sender_address" name="sender_address"><?php echo htmlspecialchars($_POST['sender_address'] ?? ''); ?></textarea>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label for="sender_city">Sender City</label>
                            <input id="sender_city" name="sender_city" value="<?php echo htmlspecialchars($_POST['sender_city'] ?? ''); ?>">
                        </div>
                        <div>
                            <label for="sender_state">Sender State</label>
                            <input id="sender_state" name="sender_state" value="<?php echo htmlspecialchars($_POST['sender_state'] ?? ''); ?>">
                        </div>
                    </div>
                    <div>
                        <label for="sender_pincode">Sender Pincode</label>
                        <input id="sender_pincode" name="sender_pincode" value="<?php echo htmlspecialchars($_POST['sender_pincode'] ?? ''); ?>">
                    </div>
                </div>

                <div class="box">
                    <h4 style="margin-top:0">Recipient Detail</h4>
                    <div>
                        <label for="recipient_name">Recipient Name</label>
                        <input id="recipient_name" name="recipient_name" required value="<?php echo htmlspecialchars($_POST['recipient_name'] ?? ''); ?>">
                    </div>
                    <div>
                        <label for="recipient_phone">Recipient Contact Number</label>
                        <input id="recipient_phone" name="recipient_phone" required value="<?php echo htmlspecialchars($_POST['recipient_phone'] ?? ''); ?>">
                    </div>
                    <div>
                        <label for="recipient_address">Recipient Address</label>
                        <textarea id="recipient_address" name="recipient_address"><?php echo htmlspecialchars($_POST['recipient_address'] ?? ''); ?></textarea>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label for="recipient_city">Recipient City</label>
                            <input id="recipient_city" name="recipient_city" value="<?php echo htmlspecialchars($_POST['recipient_city'] ?? ''); ?>">
                        </div>
                        <div>
                            <label for="recipient_state">Recipient State</label>
                            <input id="recipient_state" name="recipient_state" value="<?php echo htmlspecialchars($_POST['recipient_state'] ?? ''); ?>">
                        </div>
                    </div>
                    <div>
                        <label for="recipient_pincode">Recipient Pincode</label>
                        <input id="recipient_pincode" name="recipient_pincode" value="<?php echo htmlspecialchars($_POST['recipient_pincode'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <div class="box">
                <h4 style="margin-top:0">Courier Detail</h4>
                <div>
                    <label for="tracking_id">Tracking ID</label>
                    <input id="tracking_id" name="tracking_id" readonly value="<?php echo htmlspecialchars($_POST['tracking_id'] ?? $tracking_id_default); ?>">
                </div>
                <div>
                    <label for="description">Courier Description</label>
                    <textarea id="description" name="description"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div>
                        <label for="weight">Parcel weight(in kg)</label>
                        <input id="weight" name="weight" placeholder="for example:2kg or .2kg" value="<?php echo htmlspecialchars($_POST['weight'] ?? ''); ?>">
                    </div>
                    <div>
                        <label for="price">Parcel Price</label>
                        <input id="price" name="price" value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">
                    </div>
                </div>
                <div style="display:flex;gap:8px;margin-top:8px">
                    <div style="flex:1">
                        <label>Parcel Dimension (L x W x H in inch)</label>
                        <div style="display:flex;gap:8px">
                            <input name="dim_length" placeholder="length" value="<?php echo htmlspecialchars($_POST['dim_length'] ?? ''); ?>">
                            <input name="dim_width" placeholder="width" value="<?php echo htmlspecialchars($_POST['dim_width'] ?? ''); ?>">
                            <input name="dim_height" placeholder="height" value="<?php echo htmlspecialchars($_POST['dim_height'] ?? ''); ?>">
                        </div>
                    </div>
                    <div style="width:320px">
                        <label for="branch_to">Destination Branch</label>
                        <select id="branch_to" name="branch_to" required>
                            <option value="">-- Select Destination Branch --</option>
                            <?php foreach ($branches as $br): ?>
                                <option value="<?php echo (int)$br['id']; ?>" <?php echo (isset($_POST['branch_to']) && $_POST['branch_to']==$br['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($br['name'] . ($br['city'] ? ' — ' . $br['city'] : '')); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="margin-top:12px;display:flex;gap:12px">
                    <button type="submit">Submit</button>
                    <a href="dashboard.php" style="display:inline-block;padding:10px 14px;border-radius:8px;background:#f3f4f6;color:#111;text-decoration:none">Back</a>
                </div>
            </div>
        </form>
    </div>
</body>
</html>
