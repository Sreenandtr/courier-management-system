<?php
session_start();
include_once __DIR__ . '/../db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header('Location: ../index.php');
    exit();
}

if (function_exists('ensure_parcels_table') && $conn) ensure_parcels_table($conn);
if (function_exists('ensure_employees_table') && $conn) ensure_employees_table($conn);

$user_id = (int)($_SESSION['user_id'] ?? 0);
$branch_from = null;
if ($conn && $user_id) {
    $r = @mysqli_query($conn, "SELECT branch_id FROM employees WHERE user_id = " . $user_id . " LIMIT 1");
    if ($r && $row = mysqli_fetch_assoc($r)) { $branch_from = (int)$row['branch_id']; mysqli_free_result($r); }
}

$parcels = [];
if ($conn) {
    // show parcels assigned to this staff's branch or created by this staff
    $sql = "SELECT tracking_id, recipient_name, recipient_phone, status, branch_from, branch_to, created_at FROM parcels WHERE branch_from = " . (int)$branch_from . " OR user_id = " . (int)$user_id . " ORDER BY created_at DESC LIMIT 200";
    $r = @mysqli_query($conn, $sql);
    if ($r) { while ($row = mysqli_fetch_assoc($r)) $parcels[] = $row; mysqli_free_result($r); }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Parcel Status - Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{font-family:Poppins,Arial,Helvetica,sans-serif;background:#f6f7fb;padding:20px} .box{background:#fff;padding:16px;border-radius:8px}</style>
</head>
<body>
    <div class="container">
        <h3>Parcel Status</h3>
        <div class="box mt-3">
            <?php if (empty($parcels)): ?>
                <div>No parcels found for your branch or created by you.</div>
            <?php else: ?>
                <div style="overflow:auto">
                <table class="table table-sm">
                    <thead><tr><th>#</th><th>Tracking</th><th>Recipient</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php $cnt = 1; foreach ($parcels as $p): ?>
                        <tr>
                            <td><?php echo $cnt++; ?></td>
                            <td><?php echo htmlspecialchars($p['tracking_id']); ?></td>
                            <td><?php echo htmlspecialchars($p['recipient_name']); ?></td>
                            <td><?php echo htmlspecialchars($p['recipient_phone']); ?></td>
                            <td>
                                <select class="form-select form-select-sm status-select" data-id="<?php echo htmlspecialchars($p['tracking_id']); ?>">
                                    <?php $opts = ['New','Pending Pickup','Shipped','In Transit','Arrived','Out for Delivery','Delivered','Cancelled'];
                                    foreach ($opts as $o) {
                                        $sel = ($p['status'] === $o) ? 'selected' : ''; echo "<option value=\"".htmlspecialchars($o)."\" $sel>".htmlspecialchars($o)."</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary save-status" data-id="<?php echo htmlspecialchars($p['tracking_id']); ?>">Save</button>
                                <a class="btn btn-sm btn-outline-secondary" href="../tracking_report.php?tracking=<?php echo urlencode($p['tracking_id']); ?>" target="_blank">Report</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    document.addEventListener('click', function(e){
        if (e.target && e.target.classList.contains('save-status')) {
            var id = e.target.getAttribute('data-id');
            var sel = document.querySelector('.status-select[data-id="'+id+'"]');
            if (!sel) return;
            var status = sel.value;
            fetch('update_parcel_status.php', {
                method: 'POST',
                headers: {'Content-Type':'application/x-www-form-urlencoded'},
                body: 'tracking_id=' + encodeURIComponent(id) + '&status=' + encodeURIComponent(status)
            }).then(r=>r.json()).then(j=>{
                if (j.success) {
                    alert('Status updated');
                } else alert('Update failed: ' + (j.error||'unknown'));
            }).catch(err=>{ alert('Request failed'); });
        }
    });
    </script>
</body>
</html>
