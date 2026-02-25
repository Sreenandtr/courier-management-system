<?php
include_once __DIR__ . '/db.php';
$tracking = trim($_GET['tracking_id'] ?? '');
$parcel = null;
if ($tracking && $conn) {
    $stmt = mysqli_prepare($conn, 'SELECT * FROM parcels WHERE tracking_id = ? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $tracking);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $parcel = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Tracking Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', Arial, sans-serif; background: #f0f2f5; color: #111827; }
        .topbar { background: #2c3e50; color: white; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; }
        .topbar-brand { font-size: 20px; font-weight: 700; color: #ff8a00; }
        .topbar a { color: white; text-decoration: none; font-weight: 600; }
        .topbar a:hover { color: #ff8a00; }
        .container { max-width: 900px; margin: 40px auto; padding: 0 20px; }
        .report-card { background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 40px; }
        .report-header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #f0f2f5; padding-bottom: 20px; }
        .report-header h1 { font-size: 28px; font-weight: 700; margin-bottom: 8px; }
        .tracking-id { font-size: 20px; font-weight: 700; color: #ff8a00; }
        .parcel-image { text-align: center; margin: 30px 0; }
        .parcel-image img { width: 100%; max-width: 300px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .status-section { margin: 30px 0; padding: 20px; border-radius: 8px; background: #f9fafb; }
        .status-badge { display: inline-block; padding: 8px 16px; border-radius: 6px; font-weight: 700; font-size: 14px; }
        .status-delivered { background: #d1fae5; color: #065f46; }
        .status-in-transit { background: #dbeafe; color: #0c4a6e; }
        .status-pending { background: #fef3c7; color: #78350f; }
        .status-new { background: #f3e8ff; color: #5b21b6; }
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin: 20px 0; }
        .detail-group { }
        .detail-label { font-size: 12px; text-transform: uppercase; color: #6b7280; font-weight: 700; margin-bottom: 6px; letter-spacing: 0.5px; }
        .detail-value { font-size: 16px; color: #111827; font-weight: 600; }
        .actions { display: flex; gap: 12px; margin-top: 30px; justify-content: center; }
        .btn { padding: 12px 24px; border-radius: 6px; border: none; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background: #0066ff; color: white; }
        .btn-primary:hover { background: #0052cc; }
        .btn-secondary { background: #e5e7eb; color: #111827; }
        .btn-secondary:hover { background: #d1d5db; }
        .alert { padding: 20px; border-radius: 8px; margin: 20px 0; }
        .alert-warning { background: #fef3c7; color: #78350f; border: 1px solid #fcd34d; }
        @media print { .topbar, .actions { display: none; } }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="topbar-brand">📦 Courier Tracker</div>
        <a href="index.php">← Back to Home</a>
    </div>
    
    <div class="container">
        <?php if (!$parcel): ?>
            <div class="alert alert-warning">
                <strong>Not Found:</strong> No parcel found for tracking ID: <strong><?php echo htmlspecialchars($tracking); ?></strong>
                <br><br>
                <a href="index.php" class="btn btn-secondary">Try Again</a>
            </div>
        <?php else: 
            $status = $parcel['status'] ?? 'Unknown';
            $status_class = match($status) {
                'Delivered' => 'status-delivered',
                'In Transit' => 'status-in-transit',
                'New' => 'status-new',
                default => 'status-pending'
            };
        ?>
            <div class="report-card">
                <div class="report-header">
                    <h1>Parcel Tracking Report</h1>
                    <div class="tracking-id">Tracking ID: <?php echo htmlspecialchars($parcel['tracking_id']); ?></div>
                </div>
                
                <div class="parcel-image">
                    <img src="https://media2.dev.to/dynamic/image/width=1000,height=420,fit=cover,gravity=auto,format=auto/https%3A%2F%2Fdev-to-uploads.s3.amazonaws.com%2Fi%2Fqrlr4upsgcnia8h7n7qo.png" alt="Parcel package">
                </div>
                
                <div class="status-section">
                    <div style="font-size: 12px; color: #6b7280; font-weight: 700; text-transform: uppercase; margin-bottom: 8px;">Current Status</div>
                    <span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($status); ?></span>
                    <div style="color: #6b7280; margin-top: 8px; font-size: 14px;">Last Update: <?php echo date('M d, Y • H:i A', strtotime($parcel['created_at'] ?? 'now')); ?></div>
                </div>
                
                <div class="detail-grid">
                    <div class="detail-group">
                        <div class="detail-label">Recipient</div>
                        <div class="detail-value"><?php echo htmlspecialchars($parcel['recipient_name'] ?? 'N/A'); ?></div>
                        <div style="color: #6b7280; font-size: 13px; margin-top: 4px;">📞 <?php echo htmlspecialchars($parcel['recipient_phone'] ?? 'N/A'); ?></div>
                        <div style="color: #6b7280; font-size: 13px; margin-top: 6px;">📍 <?php echo htmlspecialchars($parcel['recipient_address'] ?? 'N/A'); ?><?php if (!empty($parcel['recipient_city'])) echo ', ' . htmlspecialchars($parcel['recipient_city']); ?></div>
                    </div>
                    
                    <div class="detail-group">
                        <div class="detail-label">Sender</div>
                        <div class="detail-value"><?php echo htmlspecialchars($parcel['sender_name'] ?? 'N/A'); ?></div>
                        <div style="color: #6b7280; font-size: 13px; margin-top: 4px;">📞 <?php echo htmlspecialchars($parcel['sender_phone'] ?? 'N/A'); ?></div>
                        <div style="color: #6b7280; font-size: 13px; margin-top: 6px;">📍 <?php echo htmlspecialchars($parcel['sender_address'] ?? 'N/A'); ?><?php if (!empty($parcel['sender_city'])) echo ', ' . htmlspecialchars($parcel['sender_city']); ?></div>
                    </div>
                </div>
                
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
                    <div class="detail-grid">
                        <div class="detail-group">
                            <div class="detail-label">Package Description</div>
                            <div class="detail-value"><?php echo htmlspecialchars($parcel['description'] ?? 'No description'); ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label">Weight & Dimensions</div>
                            <div class="detail-value">
                                <?php if (!empty($parcel['weight'])) echo htmlspecialchars($parcel['weight']); ?>
                                <?php if (!empty($parcel['dim_length'])) echo " | " . htmlspecialchars($parcel['dim_length']) . "×" . htmlspecialchars($parcel['dim_width'] ?? '') . "×" . htmlspecialchars($parcel['dim_height'] ?? ''); ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="actions">
                    <button onclick="window.print()" class="btn btn-primary">🖨️ Print Report</button>
                    <a href="index.php" class="btn btn-secondary">← Back to Home</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
