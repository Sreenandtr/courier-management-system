<?php
session_start();
include_once __DIR__ . '/../db.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Only allow regular users (not admin/employee who have their own dashboards)
if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'employee'])) {
    header("Location: ../admin/dashboard.php");
    exit;
}

$user_name = htmlspecialchars($_SESSION['name'] ?? 'User');
$user_id = (int)($_SESSION['user_id'] ?? 0);

// Helper to run safe queries
$safeQuery = function($sql) use($conn) {
    if(!$conn) return [];
    $result = @mysqli_query($conn, $sql);
    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
};

// Load parcels. Check if `user_id` column exists to avoid unknown-column errors.
$parcels = [];
$parcels = [];
if ($conn) {
    // Try to show parcels where user is sender or recipient, or created by user_id
    $user_name_sql = mysqli_real_escape_string($conn, $_SESSION['name'] ?? '');
    $user_id = (int)$user_id;
    $sql = "SELECT tracking_id, status, created_at FROM parcels WHERE (user_id = $user_id OR sender_name = '$user_name_sql' OR recipient_name = '$user_name_sql') ORDER BY created_at DESC LIMIT 10";
    $result = @mysqli_query($conn, $sql);
    if ($result) {
        $parcels = mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_free_result($result);
    }
}
$total_parcels = count($parcels);
$delivered = count(array_filter($parcels, fn($p) => $p['status'] == 'Delivered'));
$in_transit = count(array_filter($parcels, fn($p) => $p['status'] == 'In Transit'));
$pending = count(array_filter($parcels, fn($p) => in_array($p['status'], ['New', 'Pending Pickup'])));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Dashboard - Courier Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            background: #f0f2f5;
            color: #111827;
        }
        
        .topbar {
            background: #2c3e50;
            color: white;
            padding: 16px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .topbar-left {
            font-size: 20px;
            font-weight: 700;
            color: #ff8a00;
        }
        
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            background: #ff8a00;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .welcome-header {
            background: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .welcome-header h1 {
            margin: 0 0 8px;
            font-size: 28px;
            font-weight: 700;
        }
        
        .welcome-header p {
            color: #6b7280;
            margin: 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 4px solid;
        }
        
        .stat-card-blue { border-left-color: #0066ff; }
        .stat-card-green { border-left-color: #00aa44; }
        .stat-card-orange { border-left-color: #ff8a00; }
        .stat-card-red { border-left-color: #ff3333; }
        
        .stat-card h3 {
            color: #6b7280;
            font-size: 13px;
            text-transform: uppercase;
            font-weight: 600;
            margin: 0 0 12px;
            letter-spacing: 0.5px;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: 700;
            color: #111827;
        }
        
        .parcels-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .section-header h2 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
        }
        
        .btn {
            padding: 8px 16px;
            background: #0066ff;
            color: white;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            transition: all 0.2s;
        }
        
        .btn:hover {
            background: #0052cc;
            transform: translateY(-1px);
        }
        
        .btn-outline {
            background: transparent;
            color: #0066ff;
            border: 2px solid #0066ff;
        }
        
        .btn-outline:hover {
            background: #f0f4ff;
        }
        
        .parcels-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .parcels-table th {
            background: #f9fafb;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #6b7280;
            font-size: 13px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .parcels-table td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-delivered { background: #d1fae5; color: #065f46; }
        .status-in-transit { background: #dbeafe; color: #0c4a6e; }
        .status-pending { background: #fef3c7; color: #78350f; }
        .status-new { background: #f3e8ff; color: #5b21b6; }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }
        
        .empty-state i {
            font-size: 48px;
            color: #d1d5db;
            margin-bottom: 16px;
        }
        
        footer {
            background: #111827;
            color: #9ca3af;
            padding: 28px 6%;
            margin-top: 60px;
            text-align: center;
            font-size: 13px;
        }
        
        .logout-btn {
            background: #dc2626;
            padding: 6px 14px;
            font-size: 13px;
        }
        
        .logout-btn:hover {
            background: #b91c1c;
        }
    </style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
    <div class="topbar-left">📦 Courier Tracker</div>
    <div class="topbar-right">
        <div class="user-profile">
            <div class="avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
            <span><?php echo $user_name; ?></span>
        </div>
        <a href="../logout.php" class="btn logout-btn">Logout</a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="container">
    
    <div class="welcome-header">
        <h1>Welcome back, <?php echo $user_name; ?>! 👋</h1>
        <p>Track your parcels and manage your shipments</p>
    </div>
    
    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card stat-card-blue">
            <h3>Total Parcels</h3>
            <div class="number"><?php echo $total_parcels; ?></div>
        </div>
        <div class="stat-card stat-card-orange">
            <h3>Pending Pickup</h3>
            <div class="number"><?php echo $pending; ?></div>
        </div>
        <div class="stat-card stat-card-green">
            <h3>In Transit</h3>
            <div class="number"><?php echo $in_transit; ?></div>
        </div>
        <div class="stat-card stat-card-green">
            <h3>Delivered</h3>
            <div class="number"><?php echo $delivered; ?></div>
        </div>
    </div>
    
    <!-- PARCELS -->
    <div class="parcels-section">
        <div class="section-header">
            <h2>Your Recent Parcels</h2>
            <a href="../index.php" class="btn">home</a>
        </div>
        
        <?php if (count($parcels) > 0): ?>
            <table class="parcels-table">
                <thead>
                    <tr>
                        <th>Tracking ID</th>
                        <th>Status</th>
                        <th>Sent On</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($parcels as $parcel): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($parcel['tracking_id']); ?></strong></td>
                            <td>
                                <?php
                                    $status = $parcel['status'];
                                    $status_class = match($status) {
                                        'Delivered' => 'status-delivered',
                                        'In Transit' => 'status-in-transit',
                                        'New' => 'status-new',
                                        default => 'status-pending'
                                    };
                                ?>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo htmlspecialchars($status); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($parcel['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <div style="font-size:48px;margin-bottom:16px">📭</div>
                <p>You don't have any parcels yet.</p>
                <p style="font-size:13px;margin-top:8px">Start tracking by <a href="../track.php" style="color:#0066ff;text-decoration:none;font-weight:600">entering a tracking ID</a></p>
            </div>
        <?php endif; ?>
    </div>
    
</div>

<footer>
    <p>&copy; 2024 Courier Management System. All rights reserved.</p>
</footer>

</body>
</html>
