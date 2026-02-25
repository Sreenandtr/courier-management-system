<?php
session_start();
include_once __DIR__ . '/../db.php';

// Only allow logged-in employees with active flag
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header('Location: ../index.php');
    exit;
}
$user_id = (int)$_SESSION['user_id'];

// check employee active
if ($conn) {
    $r = @mysqli_query($conn, "SELECT active FROM employees WHERE user_id = " . $user_id . " LIMIT 1");
    if ($r) {
        $row = mysqli_fetch_assoc($r);
        if (isset($row['active']) && !(int)$row['active']) {
            // logout and block
            session_unset(); session_destroy();
            echo "Your account is inactive. Contact administrator.";
            exit;
        }
        mysqli_free_result($r);
    }
}

function safe_count($conn, $sql) {
    if (!$conn) return 0;
    $sql_trim = trim($sql);
    // If the query is in the form 'SELECT id FROM ...' convert to a COUNT query to avoid errors when 'id' column is missing
    if (preg_match('/^SELECT\s+id\s+FROM\s+/i', $sql_trim)) {
        $count_sql = preg_replace('/^SELECT\s+id\s+FROM\s+/i', 'SELECT COUNT(*) AS cnt FROM ', $sql_trim);
        $res = @mysqli_query($conn, $count_sql);
        if ($res) {
            $row = mysqli_fetch_assoc($res);
            mysqli_free_result($res);
            return isset($row['cnt']) ? (int)$row['cnt'] : 0;
        }
    }
    // Fallback: run original query and return number of rows if possible
    $res = @mysqli_query($conn, $sql_trim);
    if ($res) {
        $n = mysqli_num_rows($res);
        mysqli_free_result($res);
        return $n;
    }
    return 0;
}

$total = safe_count($conn, "SELECT id FROM parcels");
$new = safe_count($conn, "SELECT id FROM parcels WHERE status='New'");
$pickup = safe_count($conn, "SELECT id FROM parcels WHERE status='Pending Pickup'");
$shipped = safe_count($conn, "SELECT id FROM parcels WHERE status='Shipped'");
$in_transit = safe_count($conn, "SELECT id FROM parcels WHERE status='In Transit'");
$arrived = safe_count($conn, "SELECT id FROM parcels WHERE status='Arrived'");
$out = safe_count($conn, "SELECT id FROM parcels WHERE status='Out for Delivery'");
$delivered = safe_count($conn, "SELECT id FROM parcels WHERE status='Delivered'");

?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Staff Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
    body{font-family: Poppins, Arial, Helvetica, sans-serif; background:#f6f7fb;margin:0}
    .topbar{background:#243447;color:#fff;padding:14px 24px;position:fixed;left:0;right:0;top:0;display:flex;justify-content:space-between;align-items:center;z-index:50}
    .sidebar{width:220px;background:#fff;padding-top:70px;position:fixed;left:0;top:0;height:100vh;border-right:1px solid #e6eef6;overflow-y:auto}
    .sidebar a{display:block;padding:14px 18px;color:#2b5876;text-decoration:none;font-weight:600}
    .sidebar a:hover{background:#f0f6fb}
    .sidebar-status-toggle{display:block;padding:14px 18px;color:#2b5876;text-decoration:none;font-weight:600;cursor:pointer;background:none;border:none;width:100%;text-align:left}
    .sidebar-status-toggle:hover{background:#f0f6fb}
    .sidebar-status-panel{display:none;padding:10px 18px;background:#f9fafb;border-top:1px solid #e6eef6}
    .sidebar-status-panel.active{display:block}
    .status-buttons{display:flex;flex-direction:column;gap:6px}
    .status-btn{padding:8px 10px;background:#fff;border:1px solid #ddd;border-radius:4px;color:#2b5876;font-size:11px;cursor:pointer;transition:all 0.2s}
    .status-btn:hover{background:#0066ff;color:#fff;border-color:#0066ff}
    .container-main{margin-left:220px;padding:90px 24px}
    .tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px}
    .tile{background:#fff;border-radius:8px;padding:22px;box-shadow:0 6px 18px rgba(2,6,23,0.06);position:relative}
    .tile h6{margin:0;font-size:12px;color:#6b7280;font-weight:700;text-transform:uppercase}
    .tile h2{margin:12px 0 0;font-size:28px}
    .tile .icon{position:absolute;right:16px;top:16px;opacity:0.45;font-size:22px}
    .tile.border-blue{border:2px solid #6b5cff}
    .tile.border-red{border:2px solid #ff6b6b}
    .tile.border-yellow{border:2px solid #ffd54f}
    .tile.border-black{border:2px solid #111}
    .tile.border-cyan{border:2px solid #00c4d6}
    .tile.border-green{border:2px solid #2ecc71}
    .footer{margin-top:40px;text-align:center;color:#9aa7b2}
    </style>
    </head>
<body>
    <div class="topbar">
        <div style="font-weight:700">STAFF PANEL</div>
        <div style="display:flex;gap:12px;align-items:center"><div style="color:#fff;"><?php echo htmlspecialchars($_SESSION['name'] ?? 'Staff'); ?></div><a href="../logout.php" style="color:#fff;text-decoration:none">Logout</a></div>
    </div>

    <div class="sidebar">
        <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a href="add_parcel.php"><i class="bi bi-plus-circle"></i> Add Courier</a>
        <button class="sidebar-status-toggle" onclick="toggleStatusPanel()"><i class="bi bi-list-task"></i> Status</button>
        <div id="statusPanel" class="sidebar-status-panel">
            <div id="statusButtonsContainer" class="status-buttons">
                <button class="status-btn" onclick="showStatusModal('ALL', 'All Parcels')">All Parcels</button>
                <button class="status-btn" onclick="showStatusModal('New', 'New')">New</button>
                <button class="status-btn" onclick="showStatusModal('Pending Pickup', 'Pending Pickup')">Pending Pickup</button>
                <button class="status-btn" onclick="showStatusModal('Shipped', 'Shipped')">Shipped</button>
                <button class="status-btn" onclick="showStatusModal('In Transit', 'In Transit')">In Transit</button>
                <button class="status-btn" onclick="showStatusModal('Arrived', 'Arrived')">Arrived</button>
                <button class="status-btn" onclick="showStatusModal('Out for Delivery', 'Out for Delivery')">Out for Delivery</button>
                <button class="status-btn" onclick="showStatusModal('Delivered', 'Delivered')">Delivered</button>
            </div>
        </div>
        <a href="search.php"><i class="bi bi-search"></i> Search Courier</a>
    </div>

    <div class="container-main">
        <h4>Dashboard</h4>
        <div class="tiles" style="margin-top:18px">
            <div class="tile border-blue" onclick="showDetail('ALL', 'Total Courier', <?php echo $total; ?>, 'All parcels in the system')">
                <div class="icon"><i class="bi bi-file-earmark"></i></div>
                <h6>TOTAL COURIER</h6>
                <h2><?php echo $total; ?></h2>
            </div>
            <div class="tile border-red" onclick="showDetail('New', 'New Courier', <?php echo $new; ?>, 'Recently added couriers')">
                <div class="icon"><i class="bi bi-file-earmark-plus"></i></div>
                <h6>NEW COURIER</h6>
                <h2><?php echo $new; ?></h2>
            </div>
            <div class="tile border-yellow" onclick="showDetail('Pending Pickup', 'Pickup', <?php echo $pickup; ?>, 'Parcels waiting for pickup')">
                <div class="icon"><i class="bi bi-box-seam"></i></div>
                <h6>TOTAL COURIER PICKUP</h6>
                <h2><?php echo $pickup; ?></h2>
            </div>
            <div class="tile border-black" onclick="showDetail('Shipped', 'Shipped', <?php echo $shipped; ?>, 'Parcels shipped')">
                <div class="icon"><i class="bi bi-send"></i></div>
                <h6>TOTAL SHIPPED</h6>
                <h2><?php echo $shipped; ?></h2>
            </div>

            <div class="tile border-red" onclick="showDetail('In Transit', 'In Transit', <?php echo $in_transit; ?>, 'Parcels in transit')">
                <div class="icon"><i class="bi bi-rocket"></i></div>
                <h6>IN TRANSIT</h6>
                <h2><?php echo $in_transit; ?></h2>
            </div>
            <div class="tile border-cyan" onclick="showDetail('Arrived', 'Arrived', <?php echo $arrived; ?>, 'Parcels arrived at destination')">
                <div class="icon"><i class="bi bi-stack"></i></div>
                <h6>TOTAL ARRIVED</h6>
                <h2><?php echo $arrived; ?></h2>
            </div>
            <div class="tile border-yellow" onclick="showDetail('Out for Delivery', 'Out for Delivery', <?php echo $out; ?>, 'Parcels out for delivery')">
                <div class="icon"><i class="bi bi-bicycle"></i></div>
                <h6>OUT FOR DELIVERY</h6>
                <h2><?php echo $out; ?></h2>
            </div>
            <div class="tile border-green" onclick="showDetail('Delivered', 'Delivered', <?php echo $delivered; ?>, 'Delivered parcels')">
                <div class="icon"><i class="bi bi-bar-chart"></i></div>
                <h6>TOTAL DELIVERED</h6>
                <h2><?php echo $delivered; ?></h2>
            </div>
        </div>

        <div class="footer">Courier Management System</div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // fetch and show detail list for staff
    function showDetail(filter, title, count, description) {
        // create modal if not present
        var existing = document.getElementById('staffDetailModal');
        if (!existing) {
            var div = document.createElement('div');
            div.innerHTML = '\n<div class="modal fade" id="staffDetailModal" tabindex="-1">\n  <div class="modal-dialog modal-dialog-centered">\n    <div class="modal-content">\n      <div class="modal-header">\n        <h5 class="modal-title" id="staffModalTitle">Details</h5>\n        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>\n      </div>\n      <div class="modal-body">\n        <p><strong>Count:</strong> <span id="staffModalCount">0</span></p>\n        <p><strong>Description:</strong> <span id="staffModalDesc">-</span></p>\n        <hr>\n        <div id="staffModalList">Loading...</div>\n      </div>\n    </div>\n  </div>\n</div>\n';
            document.body.appendChild(div);
        }
        document.getElementById('staffModalTitle').textContent = title;
        document.getElementById('staffModalCount').textContent = count;
        document.getElementById('staffModalDesc').textContent = description;
        var list = document.getElementById('staffModalList');
        list.innerHTML = 'Loading...';
        fetch('../api/get_parcels.php?status=' + encodeURIComponent(filter))
            .then(function(r){ return r.json(); })
            .then(function(data){
                if (!data || !data.success) {
                    var msg = 'Failed to load details.';
                    if (data && data.error) msg += '\n' + data.error;
                    list.innerHTML = '<div class="text-danger" style="white-space:pre-wrap">' + msg.replace(/</g,'&lt;') + '</div>';
                    return;
                }
                var items = data.items || [];
                if (items.length === 0) { list.innerHTML = '<div>No items found.</div>'; return; }
                var html = [];
                if (filter === 'EMPLOYEES') {
                    html.push('<div style="overflow:auto"><table class="table table-sm"><thead><tr><th>#</th><th>Name</th><th>Email</th><th>Active</th></tr></thead><tbody>');
                    for (var i=0;i<items.length;i++){
                        var it = items[i];
                        var active = it.active ? 1 : 0;
                        var btnClass = active ? 'btn btn-sm btn-success' : 'btn btn-sm btn-warning';
                        var btnText = active ? 'Active' : 'Inactive';
                        html.push('<tr>');
                        html.push('<td>' + (i+1) + '</td>');
                        html.push('<td>' + (it.name ? it.name.replace(/</g,'&lt;') : '') + '</td>');
                        html.push('<td>' + (it.email ? it.email.replace(/</g,'&lt;') : '') + '</td>');
                        // Staff view will show toggle but will call admin endpoint; it will fail if not authorized.
                        html.push('<td><button data-user-id="' + (it.id || '') + '" class="' + btnClass + ' toggle-emp-btn" onclick="toggleEmployee(this)">' + btnText + '</button></td>');
                        html.push('</tr>');
                    }
                    html.push('</tbody></table></div>');
                } else if (filter === 'BRANCHES') {
                    html.push('<div style="overflow:auto"><table class="table table-sm"><thead><tr><th>#</th><th>Name</th><th>Address</th><th>Actions</th></tr></thead><tbody>');
                    for (var i=0;i<items.length;i++){
                        var it = items[i];
                        html.push('<tr>');
                        html.push('<td>' + (i+1) + '</td>');
                        html.push('<td>' + (it.name ? it.name.replace(/</g,'&lt;') : '') + '</td>');
                        html.push('<td>' + (it.address ? it.address.replace(/</g,'&lt;') : '') + '</td>');
                        html.push('<td><a class="btn btn-sm btn-outline-secondary" href="../admin/manage_branch.php?id=' + encodeURIComponent(it.id || '') + '">View</a></td>');
                        html.push('</tr>');
                    }
                    html.push('</tbody></table></div>');
                } else {
                    html.push('<div style="overflow:auto"><table class="table table-sm"><thead><tr><th>#</th><th>Tracking</th><th>Recipient</th><th>Phone</th><th>Status</th><th>Created</th></tr></thead><tbody>');
                    for (var i=0;i<items.length;i++){
                        var it = items[i];
                        html.push('<tr>');
                        html.push('<td>' + (i+1) + '</td>');
                        html.push('<td><a href="../tracking_report.php?tracking=' + encodeURIComponent(it.tracking_id || '') + '" target="_blank">' + (it.tracking_id || '') + '</a></td>');
                        html.push('<td>' + (it.recipient_name || '').replace(/</g,'&lt;') + '</td>');
                        html.push('<td>' + ((it.recipient_phone || it.sender_phone || '') + '').replace(/</g,'&lt;') + '</td>');
                        var statusHtml = '<td><a href="#" style="color:#0066ff;text-decoration:none" onclick="showParcelDetail(\'' + (it.tracking_id || '').replace(/'/g, "\\\'" ) + '\', \'' + (it.sender_name || '').replace(/'/g, "\\\'" ) + '\', \'' + (it.sender_phone || '').replace(/'/g, "\\\'" ) + '\', \'' + (it.recipient_name || '').replace(/'/g, "\\\'" ) + '\', \'' + ((it.recipient_phone || it.sender_phone) || '').replace(/'/g, "\\\'" ) + '\', \'' + (it.branch_name || '').replace(/'/g, "\\\'" ) + '\', \'' + (it.status || '').replace(/'/g, "\\\'" ) + '\', ' + (it.id || 0) + '); return false;\">' + ((it.status || '') + '').replace(/</g,'&lt;') + '</a></td>';
                        html.push(statusHtml);
                        html.push('<td>' + ((it.created_at || '') + '').replace(/</g,'&lt;') + '</td>');
                        html.push('</tr>');
                    }
                    html.push('</tbody></table></div>');
                }
                list.innerHTML = html.join('\n');
            }).catch(function(){ list.innerHTML = '<div class="text-danger">Request failed.</div>'; });

        new bootstrap.Modal(document.getElementById('staffDetailModal')).show();
    }
    </script>
            <script>
            // Toggle employee active status using admin endpoint (will require admin session)
            function toggleEmployee(btn) {
                var userId = btn.getAttribute('data-user-id');
                if (!userId) return;
                btn.disabled = true;
                var origText = btn.textContent;
                fetch('../admin/toggle_employee.php', {
                    method: 'POST',
                    headers: {'Content-Type':'application/x-www-form-urlencoded'},
                    body: 'user_id=' + encodeURIComponent(userId)
                }).then(r=>r.json()).then(function(j){
                    if (j && j.success) {
                        var active = j.active ? 1 : 0;
                        btn.className = active ? 'btn btn-sm btn-success toggle-emp-btn' : 'btn btn-sm btn-warning toggle-emp-btn';
                        btn.textContent = active ? 'Active' : 'Inactive';
                    } else {
                        alert('Update failed: ' + (j && j.error ? j.error : 'unknown'));
                        btn.textContent = origText;
                    }
                }).catch(function(){ alert('Request failed'); btn.textContent = origText; }).finally(function(){ btn.disabled = false; });
            }

            // Show full parcel details in modal
            function showParcelDetail(trackingId, sender, senderPhone, recipient, recipientPhone, branch, status, parcelId) {
                // ensure modal exists
                var existing = document.getElementById('staffDetailModal');
                if (!existing) {
                    var div = document.createElement('div');
                    div.innerHTML = '<div class="modal fade" id="staffDetailModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Parcel Details</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"></div></div></div></div>';
                    document.body.appendChild(div);
                }
                
                var modalBody = document.getElementById('staffDetailModal').querySelector('.modal-body');
                modalBody.innerHTML = `
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-gradient" style="background: linear-gradient(135deg, #0066ff 0%, #0052cc 100%); color: white; border-radius: 8px 8px 0 0;">
                            <h5 style="margin: 0; font-weight: 700;">Parcel ID: ${parcelId}</h5>
                            <small style="opacity: 0.9;">Tracking: ${trackingId}</small>
                        </div>
                        <div class="card-body" style="padding: 24px;">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <h6 style="color: #666; font-weight: 600; text-transform: uppercase; font-size: 11px; margin-bottom: 8px;">SENDER INFO</h6>
                                    <p style="margin: 0 0 4px 0; font-size: 15px; font-weight: 500;">${sender}</p>
                                    <p style="margin: 0; color: #0066ff; font-size: 14px;">${senderPhone}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6 style="color: #666; font-weight: 600; text-transform: uppercase; font-size: 11px; margin-bottom: 8px;">RECIPIENT INFO</h6>
                                    <p style="margin: 0 0 4px 0; font-size: 15px; font-weight: 500;">${recipient}</p>
                                    <p style="margin: 0; color: #0066ff; font-size: 14px;">${recipientPhone}</p>
                                </div>
                            </div>
                            <hr style="margin: 16px 0; border: none; border-top: 1px solid #eee;">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <h6 style="color: #666; font-weight: 600; text-transform: uppercase; font-size: 11px; margin-bottom: 8px;">BRANCH</h6>
                                    <p style="margin: 0; font-size: 15px; font-weight: 500;">${branch}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6 style="color: #666; font-weight: 600; text-transform: uppercase; font-size: 11px; margin-bottom: 8px;">CURRENT STATUS</h6>
                                    <div style="display: inline-block; background: #e8f3ff; color: #0066ff; padding: 6px 12px; border-radius: 4px; font-weight: 600; font-size: 13px;">${status}</div>
                                </div>
                            </div>
                            <hr style="margin: 16px 0; border: none; border-top: 1px solid #eee;">
                            <div>
                                <h6 style="color: #666; font-weight: 600; text-transform: uppercase; font-size: 11px; margin-bottom: 12px;">UPDATE STATUS</h6>
                                <select id="statusDropdown" class="form-select" style="padding: 10px 12px; font-size: 14px;">
                                    <option value="New" ${status === 'New' ? 'selected' : ''}>New</option>
                                    <option value="Pending Pickup" ${status === 'Pending Pickup' ? 'selected' : ''}>Pending Pickup</option>
                                    <option value="Shipped" ${status === 'Shipped' ? 'selected' : ''}>Shipped</option>
                                    <option value="In Transit" ${status === 'In Transit' ? 'selected' : ''}>In Transit</option>
                                    <option value="Arrived" ${status === 'Arrived' ? 'selected' : ''}>Arrived</option>
                                    <option value="Out for Delivery" ${status === 'Out for Delivery' ? 'selected' : ''}>Out for Delivery</option>
                                    <option value="Delivered" ${status === 'Delivered' ? 'selected' : ''}>Delivered</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-footer bg-light border-top" style="padding: 16px 24px;">
                            <button class="btn btn-primary" style="background: #0066ff; border: none; padding: 10px 24px; font-weight: 600;" onclick="updateParcelStatus('${trackingId}', ${parcelId})">Update Status</button>
                            <button class="btn btn-outline-secondary" style="padding: 10px 24px; font-weight: 600;" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                `;
                new bootstrap.Modal(document.getElementById('staffDetailModal')).show();
            }

            // Update parcel status via POST request
            function updateParcelStatus(trackingId, parcelId) {
                var newStatus = document.getElementById('statusDropdown').value;
                fetch('update_parcel_status.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'tracking_id=' + encodeURIComponent(trackingId) + '&status=' + encodeURIComponent(newStatus)
                }).then(r => r.json()).then(function(j) {
                    if (j && j.success) {
                        alert('Status updated successfully');
                        bootstrap.Modal.getInstance(document.getElementById('staffDetailModal')).hide();
                        location.reload();
                    } else {
                        alert('Update failed: ' + (j && j.error ? j.error : 'unknown'));
                    }
                }).catch(function(e) {
                    alert('Request failed: ' + e);
                });
            }

            // Open search modal
            function openSearchModal() {
                var existing = document.getElementById('staffSearchModal');
                if (!existing) {
                    var div = document.createElement('div');
                    div.innerHTML = '\n                        <div class="modal fade" id="staffSearchModal" tabindex="-1">\n                            <div class="modal-dialog modal-dialog-centered">\n                                <div class="modal-content">\n                                    <div class="modal-header">\n                                        <h5 class="modal-title">Search Parcels</h5>\n                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>\n                                    </div>\n                                    <div class="modal-body">\n                                        <form id="staffSearchForm">\n                                            <div class="input-group">\n                                                <input type="text" id="staffSearchQuery" class="form-control" placeholder="Enter tracking ID, name or phone">\n                                                <button class="btn btn-primary" type="submit">Search</button>\n                                            </div>\n                                        </form>\n                                        <hr>\n                                        <div id="staffSearchResults" style="display:none">\n                                            <h6>Results:</h6>\n                                            <div id="staffSearchResultsContainer"></div>\n                                        </div>\n                                    </div>\n                                </div>\n                            </div>\n                        </div>\n                    ';
                    document.body.appendChild(div);

                    // single-field search handler
                    document.getElementById('staffSearchForm').addEventListener('submit', function(e){
                        e.preventDefault();
                        var q = document.getElementById('staffSearchQuery').value.trim();
                        if(!q) { alert('Please enter search text'); return; }

                        var params = new URLSearchParams();
                        params.append('tracking_id', q);
                        params.append('sender', q);
                        params.append('recipient', q);

                        var resultsContainer = document.getElementById('staffSearchResultsContainer');
                        resultsContainer.innerHTML = 'Searching...';

                        fetch('../api/search_parcels.php?' + params.toString())
                            .then(r => r.json())
                            .then(function(data){
                                if(!data || !data.success) { resultsContainer.innerHTML = '<div class="text-danger">No results found</div>'; return; }
                                var items = data.items || [];
                                if(items.length === 0) { resultsContainer.innerHTML = '<div>No parcels found matching your search.</div>'; }
                                else {
                                    var html = ['<div style="overflow:auto"><table class="table table-sm"><thead><tr><th>#</th><th>Tracking</th><th>Recipient</th><th>Phone</th><th>Status</th></tr></thead><tbody>'];
                                    for(var i=0;i<items.length;i++){
                                        var it = items[i];
                                        html.push('<tr>');
                                        html.push('<td>' + (i+1) + '</td>');
                                        html.push('<td><a href="../tracking_report.php?tracking=' + encodeURIComponent(it.tracking_id || '') + '" target="_blank">' + (it.tracking_id || '') + '</a></td>');
                                        html.push('<td>' + (it.recipient_name || '').replace(/</g,'&lt;') + '</td>');
                                        html.push('<td>' + ((it.recipient_phone || it.sender_phone || '') + '').replace(/</g,'&lt;') + '</td>');
                                        var statusHtml = '<td><a href="#" style="color:#0066ff;text-decoration:none" onclick="showParcelDetail(\'' + (it.tracking_id || '').replace(/'/g, "\\\'") + '\', \'' + (it.sender_name || '').replace(/'/g, "\\\'") + '\', \'' + (it.sender_phone || '').replace(/'/g, "\\\'") + '\', \'' + (it.recipient_name || '').replace(/'/g, "\\\'") + '\', \'' + ((it.recipient_phone || it.sender_phone) || '').replace(/'/g, "\\\'") + '\', \'' + (it.branch_name || '').replace(/'/g, "\\\'") + '\', \'' + (it.status || '').replace(/'/g, "\\\'") + '\', ' + (it.id || 0) + '); return false;">' + ((it.status || '') + '').replace(/</g,'&lt;') + '</a></td>';
                                        html.push(statusHtml);
                                        html.push('</tr>');
                                    }
                                    html.push('</tbody></table></div>');
                                    resultsContainer.innerHTML = html.join('\n');
                                }
                                document.getElementById('staffSearchResults').style.display = 'block';
                            })
                            .catch(function(e){ resultsContainer.innerHTML = '<div class="text-danger">Search failed: ' + e + '</div>'; document.getElementById('staffSearchResults').style.display = 'block'; });
                    });
                }
                document.getElementById('staffSearchResults').style.display = 'none';
                document.getElementById('staffSearchForm').reset();
                new bootstrap.Modal(document.getElementById('staffSearchModal')).show();
            }

            // Toggle status panel in sidebar
            function toggleStatusPanel() {
                var panel = document.getElementById('statusPanel');
                panel.classList.toggle('active');
                if(panel.classList.contains('active')) {
                    loadSidebarStatus('ALL');
                }
            }

            // Show status modal with parcel list
            function showStatusModal(filter, title) {
                // create modal if not present
                var existing = document.getElementById('statusListModal');
                if (!existing) {
                    var div = document.createElement('div');
                    div.innerHTML = '<div class="modal fade" id="statusListModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="statusModalTitle">Parcels</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="statusModalBody">Loading...</div></div></div></div>';
                    document.body.appendChild(div);
                }
                
                document.getElementById('statusModalTitle').textContent = title;
                var body = document.getElementById('statusModalBody');
                body.innerHTML = 'Loading...';
                
                fetch('../api/get_parcels.php?status=' + encodeURIComponent(filter))
                    .then(r => r.json())
                    .then(function(data){
                        if(!data || !data.success) {
                            var msg = 'Error loading parcels';
                            if(data && data.error) msg += ': ' + data.error;
                            body.innerHTML = '<div class="text-danger">' + msg + '</div>';
                            return;
                        }
                        
                        var items = data.items || [];
                        if(items.length === 0) {
                            body.innerHTML = '<div class="text-muted">No parcels found</div>';
                        } else {
                            var html = '<div style="overflow:auto"><table class="table table-sm"><thead><tr><th>#</th><th>Tracking</th><th>Recipient</th><th>Phone</th><th>Status</th><th>Action</th></tr></thead><tbody>';
                            for(var i=0; i<items.length; i++) {
                                var it = items[i];
                                html += '<tr>';
                                html += '<td>' + (i+1) + '</td>';
                                html += '<td>' + (it.tracking_id || '') + '</td>';
                                html += '<td>' + (it.recipient_name || '') + '</td>';
                                html += '<td>' + ((it.recipient_phone || it.sender_phone) || '') + '</td>';
                                html += '<td>' + (it.status || '') + '</td>';
                                html += '<td><a href="#" style="color:#0066ff;font-size:12px" onclick="showParcelDetail(\'' + (it.tracking_id || '').replace(/'/g, "\\'") + '\', \'' + (it.sender_name || '').replace(/'/g, "\\'") + '\', \'' + (it.sender_phone || '').replace(/'/g, "\\'") + '\', \'' + (it.recipient_name || '').replace(/'/g, "\\'") + '\', \'' + ((it.recipient_phone || it.sender_phone) || '').replace(/'/g, "\\'") + '\', \'' + (it.branch_name || '').replace(/'/g, "\\'") + '\', \'' + (it.status || '').replace(/'/g, "\\'") + '\', ' + (it.id || 0) + '); return false;">View</a></td>';
                                html += '</tr>';
                            }
                            html += '</tbody></table></div>';
                            body.innerHTML = html;
                        }
                    })
                    .catch(function(e){
                        body.innerHTML = '<div class="text-danger">Request failed: ' + e + '</div>';
                    });
                
                new bootstrap.Modal(document.getElementById('statusListModal')).show();
            }
            </script>
</body>
</html>
