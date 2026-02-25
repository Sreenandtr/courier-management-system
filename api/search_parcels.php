<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
include_once __DIR__ . '/../db.php';

if (!$conn) {
    echo json_encode(['success'=>false,'error'=>'Database unavailable']);
    exit;
}

$trackingId = trim($_GET['tracking_id'] ?? '');
$sender = trim($_GET['sender'] ?? '');
$recipient = trim($_GET['recipient'] ?? '');

if (empty($trackingId) && empty($sender) && empty($recipient)) {
    echo json_encode(['success'=>false,'error'=>'No search criteria provided']);
    exit;
}

$where = [];

if (!empty($trackingId)) {
    $where[] = "tracking_id LIKE '%" . mysqli_real_escape_string($conn, $trackingId) . "%'";
}

if (!empty($sender)) {
    $sender_esc = mysqli_real_escape_string($conn, $sender);
    $where[] = "(sender_name LIKE '%" . $sender_esc . "%' OR sender_phone LIKE '%" . $sender_esc . "%')";
}

if (!empty($recipient)) {
    $recipient_esc = mysqli_real_escape_string($conn, $recipient);
    $where[] = "(recipient_name LIKE '%" . $recipient_esc . "%' OR recipient_phone LIKE '%" . $recipient_esc . "%')";
}

$sql = "SELECT p.id, p.tracking_id, p.sender_name, p.sender_phone, p.recipient_name, p.recipient_phone, p.status, p.branch_from, p.created_at, COALESCE(b.name, '') AS branch_name FROM parcels p LEFT JOIN branches b ON p.branch_from = b.id";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY p.created_at DESC LIMIT 100";

$res = @mysqli_query($conn, $sql);

if (!$res) {
    echo json_encode(['success'=>false,'error'=>mysqli_error($conn)]);
    exit;
}

$rows = [];
while ($row = mysqli_fetch_assoc($res)) {
    $rows[] = $row;
}
mysqli_free_result($res);

echo json_encode(['success'=>true,'items'=>$rows]);
?>
