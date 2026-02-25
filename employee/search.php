<?php
session_start();
include_once __DIR__ . '/../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header('Location: ../index.php');
    exit();
}

$user_id = (int)($_SESSION['user_id'] ?? 0);
$branch_from = null;
if ($conn && $user_id) {
    $r = @mysqli_query($conn, "SELECT branch_id FROM employees WHERE user_id = " . $user_id . " LIMIT 1");
    if ($r && $row = mysqli_fetch_assoc($r)) { $branch_from = (int)$row['branch_id']; mysqli_free_result($r); }
}

$q = trim((string)($_GET['q'] ?? ''));
$results = [];
if ($q !== '' && $conn) {
    $esc = mysqli_real_escape_string($conn, $q);
    $like = "%" . $esc . "%";
    $sql = "SELECT tracking_id, sender_name, sender_phone, recipient_name, recipient_phone, status, branch_from, branch_to, created_at FROM parcels WHERE (tracking_id LIKE '". $like ."' OR sender_name LIKE '".$like."' OR sender_phone LIKE '".$like."' OR recipient_name LIKE '".$like."' OR recipient_phone LIKE '".$like."') ";
    // Limit results to parcels in this staff's branch or created by this staff
    if ($branch_from) {
        $sql .= " AND (branch_from = " . (int)$branch_from . " OR user_id = " . (int)$user_id . ")";
    } else {
        $sql .= " AND user_id = " . (int)$user_id;
    }
    $sql .= " ORDER BY created_at DESC LIMIT 200";
    $r = @mysqli_query($conn, $sql);
    if ($r) { while ($row = mysqli_fetch_assoc($r)) $results[] = $row; mysqli_free_result($r); }
}

?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Search Courier - Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{font-family:Poppins,Arial,Helvetica,sans-serif;background:#f6f7fb;padding:20px} .box{background:#fff;padding:16px;border-radius:8px}</style>
</head>
<body>
    <div class="container">
        <h3>Search Courier</h3>
        <div class="box mt-3">
            <form method="get" class="mb-3">
                <div class="row g-2">
                    <div class="col-md-8"><input type="text" name="q" class="form-control" placeholder="Tracking ID, sender/recipient name or phone" value="<?php echo htmlspecialchars($q); ?>"></div>
                    <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
                    <div class="col-md-2"><a href="dashboard.php" class="btn btn-outline-secondary w-100">Back</a></div>
                </div>
            </form>

            <?php if ($q === ''): ?>
                <div>Enter a search term above to find parcels.</div>
            <?php else: ?>
                <?php if (empty($results)): ?>
                    <div>No results found for "<?php echo htmlspecialchars($q); ?>".</div>
                <?php else: ?>
                    <div style="overflow:auto">
                    <table class="table table-sm">
                        <thead><tr><th>#</th><th>Tracking</th><th>Sender</th><th>Recipient</th><th>Phone</th><th>Status</th><th>Branch From</th><th>Branch To</th><th>Created</th></tr></thead>
                        <tbody>
                        <?php $cnt = 1; foreach ($results as $r): ?>
                            <tr>
                                <td><?php echo $cnt++; ?></td>
                                <td><a href="../tracking_report.php?tracking=<?php echo urlencode($r['tracking_id']); ?>" target="_blank"><?php echo htmlspecialchars($r['tracking_id']); ?></a></td>
                                <td><?php echo htmlspecialchars($r['sender_name']); ?></td>
                                <td><?php echo htmlspecialchars($r['recipient_name']); ?></td>
                                <td><?php echo htmlspecialchars($r['recipient_phone'] ?: $r['sender_phone']); ?></td>
                                <td><?php echo htmlspecialchars($r['status']); ?></td>
                                <td><?php echo htmlspecialchars($r['branch_from']); ?></td>
                                <td><?php echo htmlspecialchars($r['branch_to']); ?></td>
                                <td><?php echo htmlspecialchars($r['created_at']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
