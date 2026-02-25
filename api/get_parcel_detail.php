<?php
header('Content-Type: application/json');
session_start();
include_once __DIR__ . '/../db.php';

$id = intval($_GET['id'] ?? 0);

if (!$id || !$conn) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$query = "SELECT id, tracking_id, user_id, branch_from, branch_to, sender_name, sender_phone, sender_address, sender_city, sender_state, sender_pincode, recipient_name, recipient_phone, recipient_address, recipient_city, recipient_state, recipient_pincode, description, weight, dim_length, dim_width, dim_height, price, status, created_at FROM parcels WHERE id = " . $id . " LIMIT 1";

$result = @mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) === 0) {
    echo json_encode(['success' => false, 'error' => 'Parcel not found']);
    exit;
}

$parcel = mysqli_fetch_assoc($result);
mysqli_free_result($result);

// Attach branch names (from and to) if available
$parcel['branch_name'] = '';
$parcel['branch_to_name'] = '';
if (!empty($parcel['branch_from'])) {
    $bf = (int)$parcel['branch_from'];
    $bres = @mysqli_query($conn, "SELECT name FROM branches WHERE id = " . $bf . " LIMIT 1");
    if ($bres && $brow = mysqli_fetch_assoc($bres)) { $parcel['branch_name'] = $brow['name']; mysqli_free_result($bres); }
}
if (!empty($parcel['branch_to'])) {
    $bt = (int)$parcel['branch_to'];
    $tres = @mysqli_query($conn, "SELECT name FROM branches WHERE id = " . $bt . " LIMIT 1");
    if ($tres && $trow = mysqli_fetch_assoc($tres)) { $parcel['branch_to_name'] = $trow['name']; mysqli_free_result($tres); }
}

// Attach creator (user) name if available
$parcel['created_by_name'] = '';
if (!empty($parcel['user_id'])) {
    $uid = (int)$parcel['user_id'];
    $ures = @mysqli_query($conn, "SELECT fullname, email FROM users WHERE id = " . $uid . " LIMIT 1");
    if ($ures && $urow = mysqli_fetch_assoc($ures)) { $parcel['created_by_name'] = $urow['fullname'] ? $urow['fullname'] : $urow['email']; mysqli_free_result($ures); }
}

echo json_encode(['success' => true, 'parcel' => $parcel]);
