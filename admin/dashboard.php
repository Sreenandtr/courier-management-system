<?php
session_start();
include("../db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

// Ensure all tables exist
if (function_exists('ensure_all_tables') && $conn) {
    ensure_all_tables($conn);
}

// Safe count queries with fallback to 0 if table doesn't exist
$safeQuery = function($sql) use($conn) {
    if(!$conn) return 0;
    $result = @mysqli_query($conn, $sql);
    return $result ? mysqli_num_rows($result) : 0;
};

$total_courier = $safeQuery("SELECT 1 FROM parcels");
$new_courier = $safeQuery("SELECT 1 FROM parcels WHERE status='New' OR DATE(created_at)=CURDATE()");
$total_pickup = $safeQuery("SELECT 1 FROM parcels WHERE status='Pending Pickup'");
$total_shipped = $safeQuery("SELECT 1 FROM parcels WHERE status='Shipped'");
$in_transit = $safeQuery("SELECT 1 FROM parcels WHERE status='In Transit'");
$total_arrived = $safeQuery("SELECT 1 FROM parcels WHERE status='Arrived'");
$total_out = $safeQuery("SELECT 1 FROM parcels WHERE status='Out for Delivery'");
$total_delivered = $safeQuery("SELECT 1 FROM parcels WHERE status='Delivered'");
$total_staff = $safeQuery("SELECT 1 FROM users WHERE role='employee'");
$total_branches = $safeQuery("SELECT 1 FROM branches");
$total_complaints = $safeQuery("SELECT 1 FROM complaints");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard - CMS</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

<style>
* { box-sizing: border-box; }
html, body { 
    margin: 0; 
    padding: 0;
    background: #f0f2f5; 
    font-family: Poppins, Inter, Arial, sans-serif;
}
.topbar {
    background: #2c3e50;
    color: white;
    padding: 15px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: fixed;
    width: calc(100% - 240px);
    top: 0;
    left: 240px;
    z-index: 9000;
}
.topbar h5 { margin: 0; font-weight: 700; }
.topbar .user { 
    width: 40px; 
    height: 40px; 
    background: #ff8a00; 
    border-radius: 50%; 
    display: flex; 
    align-items: center; 
    justify-content: center;
    color: white;
    font-weight: bold;
    cursor: pointer;
}
.sidebar {
    width: 240px;
    background: #1e1e2f;
    color: #ccc;
    position: fixed;
    left: 0;
    top: 0;
    height: 100vh;
    padding-top: 80px;
    padding-left: 0;
    overflow-y: auto;
    z-index: 2147483647;
}

/* Ensure topbar moves on small screens so sidebar links remain accessible */
@media (max-width: 768px) {
    .topbar {
        left: 0;
        width: 100%;
    }
    .container-main {
        margin-left: 0;
        margin-top: 70px;
        padding: 16px;
    }
    .sidebar {
        position: fixed;
        width: 220px;
        z-index: 2147483647;
        pointer-events: auto;
    }
}

/* Ensure sidebar links sit above any content that may overlap */
.sidebar a { position: relative; z-index: 2147483647; pointer-events: auto; }
.container-main { position: relative; z-index: 1; }
.sidebar h6 {
    text-align: center;
    color: white;
    margin-bottom: 30px;
    font-weight: bold;
    font-size: 14px;
}
.sidebar a {
    display: block;
    padding: 12px 20px;
    text-decoration: none;
    color: #ccc;
    border-left: 4px solid transparent;
    transition: all 0.2s;
}
.sidebar a:hover {
    background: #343a40;
    color: white;
}
.sidebar a.active {
    background: #007bff;
    color: white;
    border-left-color: white;
}
.container-main {
    margin-left: 240px;
    margin-top: 70px;
    padding: 30px;
}
.dashhead {
    margin-bottom: 30px;
}
.dashhead h4 {
    margin: 0;
    font-weight: 700;
    color: #111827;
}
.tiles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.tile {
    padding: 30px 20px;
    border-radius: 12px;
    border: 3px solid;
    background: white;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
}
.tile:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.1);
}
.tile h6 {
    margin: 0;
    font-size: 12px;
    text-transform: uppercase;
    color: #6b7280;
    font-weight: 600;
    letter-spacing: 0.5px;
    line-height: 1.4;
}
.tile h2 {
    margin: 12px 0 0 0;
    font-size: 32px;
    font-weight: bold;
    color: #111827;
}
.tile-icon {
    position: absolute;
    top: 15px;
    right: 15px;
    font-size: 24px;
    opacity: 0.6;
}

.tile-blue { border-color: #0066ff; }
.tile-red { border-color: #ff3333; }
.tile-yellow { border-color: #ffcc00; }
.tile-black { border-color: #222; }
.tile-pink { border-color: #ff6b9d; }
.tile-cyan { border-color: #00ccff; }
.tile-green { border-color: #00aa44; }

.modal-body { max-height: 70vh; overflow-y: auto; }
.footer-text {
    text-align: center;
    color: #999;
    margin-top: 50px;
    font-size: 13px;
}
</style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
    <h5>ADMIN PANEL</h5>
    <div style="display:flex;align-items:center;gap:12px">
        <i class="bi bi-list" style="font-size:24px;cursor:pointer;color:white"></i>
        <div class="user" title="Profile">A</div>
        <a href="../logout.php" class="btn btn-sm btn-outline-light" style="margin-left:8px;">Logout</a>
    </div>
</div>

<!-- SIDEBAR -->
<div class="sidebar">
    <h6 style="margin-top:0">ADMIN PANEL</h6>
    <a href="#" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <div class="sidebar-section">
        <a href="#" id="branchesToggle" style="display:flex;align-items:center;justify-content:space-between;padding:12px 20px;color:#cbd5e1;text-decoration:none"><span><i class="bi bi-building"></i> Branches</span><i class="bi bi-chevron-down" id="branchesCaret"></i></a>
        <div id="branchesMenu" style="display:none">
            <a href="add_branch.php" style="padding-left:28px"><i class="bi bi-plus-circle"></i> Add Branch</a>
            <a href="manage_branch.php" style="padding-left:28px"><i class="bi bi-list-ul"></i> Manage Branch</a>
        </div>
    </div>
        <div class="sidebar-item has-sub">
            <a href="#" class="toggle-sub"><i class="bi bi-people"></i> CMS Staff <span style="float:right;opacity:0.8">▸</span></a>
            <div class="sub-links" style="display:none;padding-left:8px">
                <a href="add_employee.php" style="padding:10px 15px;display:block;color:#ccc;text-decoration:none">Add Staff</a>
                <a href="manage_staff.php" style="padding:10px 15px;display:block;color:#ccc;text-decoration:none">Manage Staff</a>
            </div>
        </div>
    <a href="javascript:void(0)" onclick="openSearchModal()"><i class="bi bi-seach"></i> Search</a>
    <a href="#" onclick="openParcelsModal();return false;"><i class="bi bi-file-earmark-text"></i> Parcels</a>
    <a href="#" onclick="openComplaintsModal();return false;"><i class="bi bi-exclamation-circle"></i> Complaints</a>
    
    <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
</div>

<!-- CONTENT -->
<div class="container-main">

<div class="dashhead">
    <h4>Dashboard</h4>
</div>

<div class="tiles-grid">
    <!-- Row 1 -->
    <div class="tile tile-blue" onclick="showDetail('ALL', 'Total Courier', <?php echo $total_courier; ?>, 'All parcels in the system')">
        <div class="tile-icon"><i class="bi bi-file"></i></div>
        <h6>TOTAL COURIER</h6>
        <h2><?php echo $total_courier; ?></h2>
    </div>
    <div class="tile tile-red" onclick="showDetail('New', 'New Courier', <?php echo $new_courier; ?>, 'Recently added couriers')">
        <div class="tile-icon"><i class="bi bi-file"></i></div>
        <h6>NEW COURIER</h6>
        <h2><?php echo $new_courier; ?></h2>
    </div>
    <div class="tile tile-yellow" onclick="showDetail('Pending Pickup', 'Total Courier Pickup', <?php echo $total_pickup; ?>, 'Parcels waiting for pickup')">
        <div class="tile-icon"><i class="bi bi-file"></i></div>
        <h6>TOTAL COURIER PICKUP</h6>
        <h2><?php echo $total_pickup; ?></h2>
    </div>
    <div class="tile tile-black" onclick="showDetail('Shipped', 'Total Shipped', <?php echo $total_shipped; ?>, 'Parcels already shipped')">
        <div class="tile-icon"><i class="bi bi-arrow-down"></i></div>
        <h6>TOTAL SHIPPED</h6>
        <h2><?php echo $total_shipped; ?></h2>
    </div>

    <!-- Row 2 -->
    <div class="tile tile-pink" onclick="showDetail('In Transit', 'In Transit Courier', <?php echo $in_transit; ?>, 'Parcels currently in transit')">
        <div class="tile-icon"><i class="bi bi-rocket"></i></div>
        <h6>INSTRANSIT COURIER</h6>
        <h2><?php echo $in_transit; ?></h2>
    </div>
    <div class="tile tile-cyan" onclick="showDetail('Arrived', 'Arrived at Destination', <?php echo $total_arrived; ?>, 'Parcels reached destination')">
        <div class="tile-icon"><i class="bi bi-stack"></i></div>
        <h6>TOTAL COURIER ARRIVED AT DESTINATION</h6>
        <h2><?php echo $total_arrived; ?></h2>
    </div>
    <div class="tile tile-yellow" onclick="showDetail('Out for Delivery', 'Out For Delivery', <?php echo $total_out; ?>, 'Parcels out for final delivery')">
        <div class="tile-icon"><i class="bi bi-bicycle"></i></div>
        <h6>TOTAL COURIER OUT FOR DELIVERY</h6>
        <h2><?php echo $total_out; ?></h2>
    </div>
    <div class="tile tile-green" onclick="showDetail('Delivered', 'Total Delivered', <?php echo $total_delivered; ?>, 'Successfully delivered parcels')">
        <div class="tile-icon"><i class="bi bi-bar-chart"></i></div>
        <h6>TOTAL DELIVERED COURIER</h6>
        <h2><?php echo $total_delivered; ?></h2>
    </div>

    <!-- Row 3 -->
    <div class="tile tile-blue" onclick="showDetail('EMPLOYEES', 'Total Staff/Employees', <?php echo $total_staff; ?>, 'All employees in system')">
        <div class="tile-icon"><i class="bi bi-people"></i></div>
        <h6>TOTAL STAFF/EMP</h6>
        <h2><?php echo $total_staff; ?></h2>
    </div>
    <div class="tile tile-black" onclick="showDetail('BRANCHES', 'Total Branches', <?php echo $total_branches; ?>, 'All branch locations')">
        <div class="tile-icon"><i class="bi bi-building"></i></div>
        <h6>TOTAL BRANCHES</h6>
        <h2><?php echo $total_branches; ?></h2>
    </div>
  
    <div class="tile tile-red" onclick="showDetail('COMPLAINTS', 'Total Complaints (2)', <?php echo $total_complaints; ?>, 'Customer complaints received')">
        <div class="tile-icon"><i class="bi bi-file"></i></div>
        <h6>TOTAL COMPLAINTS</h6>
        <h2><?php echo $total_complaints; ?></h2>
    </div>
</div>

<div class="footer-text">
    <p>Courier Management System</p>
</div>

</div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p><strong id="modalCount">Count:</strong> <span id="modalCountVal">0</span></p>
                <p><strong>Description:</strong> <span id="modalDesc">-</span></p>
                <hr>
                <div id="modalListContainer">Loading...</div>
                <p style="color:#999;font-size:13px">Click a tile to view more details and manage items.</p>
            </div>
        </div>
    </div>
</div>

<!-- Search Modal -->
<div class="modal fade" id="searchModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Search Parcels</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="searchForm">
                    <div class="mb-3">
                        <label for="searchTrackingId" class="form-label">Tracking ID</label>
                        <input type="text" class="form-control" id="searchTrackingId" placeholder="Enter tracking ID">
                    </div>
                    <div class="mb-3">
                        <label for="searchSender" class="form-label">Sender Name/Phone</label>
                        <input type="text" class="form-control" id="searchSender" placeholder="Name or phone number">
                    </div>
                    <div class="mb-3">
                        <label for="searchRecipient" class="form-label">Recipient Name/Phone</label>
                        <input type="text" class="form-control" id="searchRecipient" placeholder="Name or phone number">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </form>
                <hr>
                <div id="searchResults" style="display:none">
                    <h6>Results:</h6>
                    <div id="searchResultsContainer"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Complaints modal logic
function openComplaintsModal() {
    // create modal if not present
    if (!document.getElementById('complaintsModal')) {
        var modalHtml = `
        <div class="modal fade" id="complaintsModal" tabindex="-1">
          <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Complaints</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body" id="complaintsModalBody">Loading...</div>
            </div>
          </div>
        </div>`;
        document.body.insertAdjacentHTML('beforeend', modalHtml);
    }
    var body = document.getElementById('complaintsModalBody');
    body.innerHTML = 'Loading...';
    fetch('get_complaints.php').then(r=>r.json()).then(function(j){
        if (!j || !j.success) { body.innerHTML = '<div class="text-danger">Failed to load complaints</div>'; return; }
        var items = j.items || [];
        if (items.length === 0) { body.innerHTML = '<div>No complaints found.</div>'; return; }
        var html = ['<div style="overflow:auto"><table class="table table-sm"><thead><tr><th>#</th><th>Name</th><th>Email</th><th>Message</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead><tbody>'];
        items.forEach(function(c){
            html.push('<tr>');
            html.push('<td>' + (c.id||'') + '</td>');
            html.push('<td>' + (c.name? escapeHtml(c.name) : '(anon)') + '</td>');
            html.push('<td>' + (c.email? escapeHtml(c.email) : '') + '</td>');
            html.push('<td style="max-width:300px;white-space:pre-wrap">' + (c.message? escapeHtml(c.message) : '') + '</td>');
            html.push('<td>' + (c.status? escapeHtml(c.status) : '') + '</td>');
            html.push('<td>' + (c.created_at? escapeHtml(c.created_at) : '') + '</td>');
            html.push('<td>');
            html.push('<button class="btn btn-sm btn-' + (c.status==='open' ? 'warning' : 'success') + '" onclick="complaintToggle(' + c.id + ', this)">' + (c.status==='open' ? 'Mark Closed' : 'Reopen') + '</button> ');
            html.push('<button class="btn btn-sm btn-outline-danger" onclick="complaintDelete(' + c.id + ', this)">Delete</button>');
            html.push('</td>');
            html.push('</tr>');
        });
        html.push('</tbody></table></div>');
        body.innerHTML = html.join('\n');
        new bootstrap.Modal(document.getElementById('complaintsModal')).show();
    }).catch(function(){ body.innerHTML = '<div class="text-danger">Request failed.</div>'; });
}

function complaintToggle(id, btn) {
    btn.disabled = true;
    fetch('complaint_action.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'action=toggle&id='+encodeURIComponent(id)})
    .then(r=>r.json()).then(function(j){
        if (j && j.success) {
            // refresh modal
            openComplaintsModal();
        } else {
            alert('Action failed');
        }
    }).catch(function(){ alert('Request failed'); }).finally(function(){ btn.disabled = false; });
}

function complaintDelete(id, btn) {
    if (!confirm('Delete this complaint?')) return;
    btn.disabled = true;
    fetch('complaint_action.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'action=delete&id='+encodeURIComponent(id)})
    .then(r=>r.json()).then(function(j){
        if (j && j.success) {
            openComplaintsModal();
        } else {
            alert('Delete failed');
        }
    }).catch(function(){ alert('Request failed'); }).finally(function(){ btn.disabled = false; });
}

function escapeHtml(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

// Parcels modal logic
function openParcelsModal() {
        if (!document.getElementById('parcelsModal')) {
                var modalHtml = `
                <div class="modal fade" id="parcelsModal" tabindex="-1">
                    <div class="modal-dialog modal-xl modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">All Parcels</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body" id="parcelsModalBody">Loading...</div>
                        </div>
                    </div>
                </div>`;
                document.body.insertAdjacentHTML('beforeend', modalHtml);
        }
        var body = document.getElementById('parcelsModalBody');
        body.innerHTML = 'Loading...';
        fetch('../api/get_parcels.php?status=ALL').then(r=>r.json()).then(function(j){
                if (!j || !j.success) { body.innerHTML = '<div class="text-danger">Failed to load parcels</div>'; return; }
                var items = j.items || [];
                if (items.length === 0) { body.innerHTML = '<div>No parcels found.</div>'; return; }
                var html = ['<div style="overflow:auto"><table class="table table-sm"><thead><tr><th>#</th><th>Tracking</th><th>Sender</th><th>Sender Phone</th><th>Sender Address</th><th>Recipient Address</th><th>Branch From</th><th>Branch To</th><th>Weight</th><th>Price</th><th>Description</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead><tbody>'];
                items.forEach(function(c){
                    var trk = c.tracking_id || '';
                    var senderName = c.sender_name || '';
                    var senderPhone = c.sender_phone || '';
                    var senderAddress = c.sender_full_address || c.sender_address || '';
                    var recipientAddress = c.recipient_full_address || c.recipient_address || '';
                    var branchFrom = c.branch_name || c.branch_from || '';
                    var branchTo = c.branch_to_name || c.branch_to || '';
                    var weight = c.weight ? (c.weight + ' kg') : '';
                    var price = c.price ? ('₹' + c.price) : '';
                    var desc = c.description ? c.description : '';
                    var status = c.status || '';
                    var created = c.created_at || '';
                    html.push('<tr>');
                    html.push('<td>' + (c.id || '') + '</td>');
                    html.push('<td><a href="../tracking_report.php?tracking=' + encodeURIComponent(trk) + '" target="_blank">' + escapeHtml(trk) + '</a></td>');
                    html.push('<td>' + escapeHtml(senderName) + '</td>');
                    html.push('<td>' + escapeHtml(senderPhone) + '</td>');
                    html.push('<td style="max-width:220px;white-space:pre-wrap">' + escapeHtml(senderAddress) + '</td>');
                    html.push('<td style="max-width:220px;white-space:pre-wrap">' + escapeHtml(recipientAddress) + '</td>');
                    html.push('<td>' + escapeHtml(branchFrom) + '</td>');
                    html.push('<td>' + escapeHtml(branchTo) + '</td>');
                    html.push('<td>' + escapeHtml(weight) + '</td>');
                    html.push('<td>' + escapeHtml(price) + '</td>');
                    html.push('<td style="max-width:200px;white-space:pre-wrap">' + escapeHtml(desc.length>120 ? (desc.substring(0,120)+'...') : desc) + '</td>');
                    html.push('<td>' + escapeHtml(status) + '</td>');
                    html.push('<td>' + escapeHtml(created) + '</td>');
                    html.push('<td>');
                    html.push('<button class="btn btn-sm btn-primary view-parcel-btn" data-id="' + (c.id||'') + '" data-trk="' + encodeURIComponent(trk) + '" data-sender="' + encodeURIComponent(c.sender_name||'') + '" data-sender-phone="' + encodeURIComponent(c.sender_phone||'') + '" data-recipient="' + encodeURIComponent(c.recipient_name||'') + '" data-recipient-phone="' + encodeURIComponent(c.recipient_phone||'') + '" data-branch="' + encodeURIComponent(c.branch_name||'') + '" data-status="' + encodeURIComponent(status) + '">View Details</button>');
                    html.push('</td>');
                    html.push('</tr>');
                });
                html.push('</tbody></table></div>');
                body.innerHTML = html.join('\n');

                // attach click handlers
                document.querySelectorAll('#parcelsModal .view-parcel-btn').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        var id = parseInt(btn.dataset.id || '0', 10) || 0;
                        var trk = decodeURIComponent(btn.dataset.trk || '');
                        var sender = decodeURIComponent(btn.dataset.sender || '');
                        var senderPhone = decodeURIComponent(btn.dataset.senderPhone || '');
                        var recipient = decodeURIComponent(btn.dataset.recipient || '');
                        var recipientPhone = decodeURIComponent(btn.dataset.recipientPhone || '');
                        var branch = decodeURIComponent(btn.dataset.branch || '');
                        var status = decodeURIComponent(btn.dataset.status || '');
                        // hide parcels modal then open detail modal
                        var pm = bootstrap.Modal.getInstance(document.getElementById('parcelsModal'));
                        if (pm) pm.hide();
                        // call existing showParcelDetail which will fetch full details and show detailModal (read-only)
                        showParcelDetail(trk, sender, senderPhone, recipient, recipientPhone, branch, status, id, false);
                    });
                });

                new bootstrap.Modal(document.getElementById('parcelsModal')).show();
        }).catch(function(){ body.innerHTML = '<div class="text-danger">Request failed.</div>'; });
}

function showDetail(filter, title, count, description) {
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalCountVal').textContent = count;
    document.getElementById('modalDesc').textContent = description;
    var container = document.getElementById('modalListContainer');
    container.innerHTML = 'Loading...';
    // Fetch details from API
    fetch('../api/get_parcels.php?status=' + encodeURIComponent(filter))
        .then(function(r){ return r.json(); })
        .then(function(data){
            if (!data || !data.success) {
                var msg = 'Failed to load details.';
                if (data && data.error) msg += '\n' + data.error;
                container.innerHTML = '<div class="text-danger" style="white-space:pre-wrap">' + msg.replace(/</g,'&lt;') + '</div>';
                return;
            }
            var items = data.items || [];
            if (items.length === 0) {
                container.innerHTML = '<div>No items found.</div>';
                return;
            }
            var html = [];
            if (filter === 'EMPLOYEES') {
                html.push('<div style="overflow:auto"><table class="table table-sm"><thead><tr><th>#</th><th>Name</th><th>Email</th><th>Active</th></tr></thead><tbody>');
                for (var i=0;i<items.length;i++){
                    var it = items[i];
                    var active = (parseInt(it.active,10) === 1);
                    var btnClass = active ? 'btn btn-sm btn-success' : 'btn btn-sm btn-warning';
                    var btnText = active ? 'Active' : 'Inactive';
                    html.push('<tr>');
                    html.push('<td>' + (i+1) + '</td>');
                    html.push('<td>' + (it.name ? it.name.replace(/</g,'&lt;') : '') + '</td>');
                    html.push('<td>' + (it.email ? it.email.replace(/</g,'&lt;') : '') + '</td>');
                    html.push('<td><button data-user-id="' + (it.id || '') + '" data-active="' + (active ? '1' : '0') + '" class="' + btnClass + ' toggle-emp-btn" onclick="toggleEmployee(this)">' + btnText + '</button></td>');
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
                    html.push('<td><a class="btn btn-sm btn-outline-secondary" href="manage_branch.php?id=' + encodeURIComponent(it.id || '') + '">View</a></td>');
                    html.push('</tr>');
                }
                html.push('</tbody></table></div>');
            } else if (filter === 'COMPLAINTS') {
                html.push('<div style="overflow:auto"><table class="table table-sm"><thead><tr><th>#</th><th>User ID</th><th>Message</th><th>Created</th></tr></thead><tbody>');
                for (var i=0;i<items.length;i++){
                    var it = items[i];
                    html.push('<tr>');
                    html.push('<td>' + (i+1) + '</td>');
                    html.push('<td>' + (it.user_id ? String(it.user_id).replace(/</g,'&lt;') : '') + '</td>');
                    html.push('<td>' + (it.message ? it.message.replace(/</g,'&lt;') : '') + '</td>');
                    html.push('<td>' + (it.created_at ? it.created_at.replace(/</g,'&lt;') : '') + '</td>');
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
            container.innerHTML = html.join('\n');
        }).catch(function(){ container.innerHTML = '<div class="text-danger">Request failed.</div>'; });

    new bootstrap.Modal(document.getElementById('detailModal')).show();
}
</script>

<script>
// Show full parcel details in modal (use staff layout for parity)
function showParcelDetail(trackingId, sender, senderPhone, recipient, recipientPhone, branch, status, parcelId, editable = true) {
    // ensure modal exists (reuse same detailModal body)
    var modalBody = document.getElementById('detailModal').querySelector('.modal-body');
    modalBody.innerHTML = 'Loading...';

    // Fetch full parcel details and then render a detailed, read-only view when editable=false or include update controls when editable=true
    fetch('../api/get_parcel_detail.php?id=' + encodeURIComponent(parcelId))
        .then(r => r.json())
        .then(function(data){
            var details = (data && data.success) ? data.parcel : null;
            var weight = details && details.weight ? (details.weight + ' kg') : '-';
            var dims = '-';
            if (details) dims = (details.dim_length||'-') + '×' + (details.dim_width||'-') + '×' + (details.dim_height||'-');
            var price = details && details.price ? ('₹' + details.price) : '-';
            var branchTo = (details && details.branch_to_name) ? details.branch_to_name : ((details && details.branch_to) ? details.branch_to : '-');
            var createdBy = (details && details.created_by_name) ? details.created_by_name : ((details && details.user_id) ? ('User #' + details.user_id) : '-');
            var senderFullAddress = (details && details.sender_full_address) ? details.sender_full_address : (details && details.sender_address ? details.sender_address : '');
            var recipientFullAddress = (details && details.recipient_full_address) ? details.recipient_full_address : (details && details.recipient_address ? details.recipient_address : '');
            var createdAtDisplay = (details && details.created_at_display) ? details.created_at_display : (details && details.created_at ? details.created_at : '');

            // Build the modal body
            var updateSection = '';
            if (editable) {
                updateSection = `
                    <div style="margin-top:16px">
                        <h6 style="color: #666; font-weight: 600; text-transform: uppercase; font-size: 11px; margin-bottom: 12px;">UPDATE STATUS</h6>
                        <select id="statusDropdown" class="form-select" style="padding: 10px 12px; font-size: 14px;">
                            <option value="New">New</option>
                            <option value="Pending Pickup">Pending Pickup</option>
                            <option value="Shipped">Shipped</option>
                            <option value="In Transit">In Transit</option>
                            <option value="Arrived">Arrived</option>
                            <option value="Out for Delivery">Out for Delivery</option>
                            <option value="Delivered">Delivered</option>
                        </select>
                    </div>`;
            }

            modalBody.innerHTML = `
                <div class="card border-0 shadow-sm">
                    <div class="card-header" style="background: linear-gradient(135deg, #0066ff 0%, #0052cc 100%); color: white; border-radius: 8px 8px 0 0;">
                        <h5 style="margin: 0; font-weight: 700;">Parcel ID: ${parcelId}</h5>
                        <small style="opacity: 0.9;">Tracking: ${trackingId}</small>
                    </div>
                    <div class="card-body" style="padding: 24px;">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6 style="color:#666">SENDER INFO</h6>
                                <p style="margin:0 0 4px 0;font-size:15px;font-weight:500;">${escapeHtml(sender || (details && details.sender_name ? details.sender_name : '') || '-')}</p>
                                <p style="margin:0;color:#0066ff;">${escapeHtml(senderPhone || (details && details.sender_phone ? details.sender_phone : '') || '-')}</p>
                                <p style="margin-top:8px;font-size:13px;color:#444;">${escapeHtml(senderFullAddress)}</p>
                            </div>
                            <div class="col-md-6">
                                <h6 style="color:#666">RECIPIENT INFO</h6>
                                <p style="margin:0 0 4px 0;font-size:15px;font-weight:500;">${escapeHtml(recipient || (details && details.recipient_name ? details.recipient_name : '') || '-')}</p>
                                <p style="margin:0;color:#0066ff;">${escapeHtml(recipientPhone || (details && details.recipient_phone ? details.recipient_phone : '') || '-')}</p>
                                <p style="margin-top:8px;font-size:13px;color:#444;">${escapeHtml(recipientFullAddress)}</p>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4"><h6 style="color:#666">Branch From</h6><p style="margin:0;font-size:15px;font-weight:500;">${escapeHtml(details && details.branch_name ? details.branch_name : (branch||'-'))}</p></div>
                            <div class="col-md-4"><h6 style="color:#666">Branch To</h6><p style="margin:0;font-size:15px;font-weight:500;">${escapeHtml(branchTo)}</p></div>
                            <div class="col-md-4"><h6 style="color:#666">Created By</h6><p style="margin:0;font-size:15px;font-weight:500;">${escapeHtml(createdBy)}</p></div>
                        </div>

                        <hr style="margin: 16px 0; border: none; border-top: 1px solid #eee;">

                        <div>
                            <h6 style="color: #666; font-weight: 600; text-transform: uppercase; font-size: 11px; margin-bottom: 12px;">PARCEL DETAILS</h6>
                            <div style="display:flex;gap:18px;flex-wrap:wrap">
                                <div style="min-width:200px"><strong>Weight:</strong> ${escapeHtml(weight)}</div>
                                <div style="min-width:200px"><strong>Dimensions (L×W×H):</strong> ${escapeHtml(dims)}</div>
                                <div style="min-width:200px"><strong>Price:</strong> ${escapeHtml(price)}</div>
                                <div style="min-width:200px"><strong>Tracking ID:</strong> ${escapeHtml(details && details.tracking_id ? details.tracking_id : trackingId)}</div>
                                <div style="min-width:200px"><strong>Created:</strong> ${escapeHtml(createdAtDisplay)}</div>
                            </div>
                        </div>

                        <div style="margin-top:16px">
                            <h6 style="color:#666">Description</h6>
                            <div style="color:#444;white-space:pre-wrap">${escapeHtml(details && details.description ? details.description : '')}</div>
                        </div>

                        ${updateSection}

                        <hr style="margin:16px 0; border:none; border-top:1px solid #eee">
                        <details style="margin-top:12px">
                            <summary style="cursor:pointer;font-weight:600">Raw data (JSON)</summary>
                            <pre id="parcelRaw" style="background:#f6f8fa;padding:12px;border-radius:6px;max-height:260px;overflow:auto;margin-top:8px;white-space:pre-wrap;word-break:break-word">Loading...</pre>
                        </details>
                    </div>
                    <div class="card-footer" style="background: #f9f9f9; padding: 16px 24px;">
                        ${editable ? (`<button class="btn btn-primary" style="background: #0066ff; border: none; padding: 10px 24px; font-weight: 600;" onclick="updateParcelStatus('${trackingId}', ${parcelId})">Update Status</button>`) : ''}
                        <button class="btn btn-outline-secondary" style="padding: 10px 24px; font-weight: 600;" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            `;
            // if editable, preselect current status
            if (editable) {
                try { var sel = document.getElementById('statusDropdown'); if (sel && details && details.status) sel.value = details.status; } catch(e){}
            }

            // fill raw JSON debug block if present
            try { if (details && document.getElementById('parcelRaw')) document.getElementById('parcelRaw').textContent = JSON.stringify(details, null, 2); } catch(e){}
        })
        .catch(function(){
            // fallback: render staff-like view using provided params
            modalBody.innerHTML = `
                <div class="card border-0 shadow-sm">
                    <div class="card-header" style="background: linear-gradient(135deg, #0066ff 0%, #0052cc 100%); color: white; border-radius: 8px 8px 0 0;">
                        <h5 style="margin: 0; font-weight: 700;">Parcel ID: ${parcelId}</h5>
                        <small style="opacity: 0.9;">Tracking: ${trackingId}</small>
                    </div>
                    <div class="card-body" style="padding: 24px;">
                        <div class="row mb-4">
                            <div class="col-md-6"><h6 style="color:#666">SENDER INFO</h6><p style="margin:0 0 4px 0;font-size:15px;font-weight:500;">${escapeHtml(sender||'-')}</p><p style="margin:0;color:#0066ff;">${escapeHtml(senderPhone||'-')}</p></div>
                            <div class="col-md-6"><h6 style="color:#666">RECIPIENT INFO</h6><p style="margin:0 0 4px 0;font-size:15px;font-weight:500;">${escapeHtml(recipient||'-')}</p><p style="margin:0;color:#0066ff;">${escapeHtml(recipientPhone||'-')}</p></div>
                        </div>
                        <div><h6 style="color:#666">BRANCH</h6><p style="margin:0;font-size:15px;font-weight:500;">${escapeHtml(branch||'-')}</p></div>
                        <div style="margin-top:12px"><h6 style="color:#666">Status</h6><div style="display:inline-block;background:#e8f3ff;color:#0066ff;padding:6px 12px;border-radius:4px;font-weight:600;">${escapeHtml(status||'-')}</div></div>
                    </div>
                    <div class="card-footer" style="background:#f9f9f9;padding:16px 24px;"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div>
                </div>
            `;
        })
        .finally(function(){
            new bootstrap.Modal(document.getElementById('detailModal')).show();
        });
}

// Update parcel status via POST request
function updateParcelStatus(trackingId, parcelId) {
    var newStatus = document.getElementById('statusDropdown').value;
    fetch('../employee/update_parcel_status.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'tracking_id=' + encodeURIComponent(trackingId) + '&status=' + encodeURIComponent(newStatus)
    }).then(r => r.json()).then(function(j) {
        if (j && j.success) {
            alert('Status updated successfully');
            bootstrap.Modal.getInstance(document.getElementById('detailModal')).hide();
            location.reload();
        } else {
            alert('Update failed: ' + (j && j.error ? j.error : 'unknown'));
        }
    }).catch(function(e) {
        alert('Request failed: ' + e);
    });
}

// Toggle employee active status (admin-only endpoint)
function toggleEmployee(btn) {
    var userId = btn.getAttribute('data-user-id');
    if (!userId) return;
    btn.disabled = true;
    var origText = btn.textContent;
    fetch('toggle_employee.php', {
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

// Open search modal
function openSearchModal() {
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('searchForm').reset();
    new bootstrap.Modal(document.getElementById('searchModal')).show();
}

// Handle search form
document.addEventListener('DOMContentLoaded', function(){
    var searchForm = document.getElementById('searchForm');
    if(searchForm) {
        searchForm.addEventListener('submit', function(e){
            e.preventDefault();
            var trackingId = document.getElementById('searchTrackingId').value.trim();
            var sender = document.getElementById('searchSender').value.trim();
            var recipient = document.getElementById('searchRecipient').value.trim();
            
            if(!trackingId && !sender && !recipient) {
                alert('Please enter at least one search criteria');
                return;
            }
            
            // Build query string
            var params = new URLSearchParams();
            if(trackingId) params.append('tracking_id', trackingId);
            if(sender) params.append('sender', sender);
            if(recipient) params.append('recipient', recipient);
            
            var resultsContainer = document.getElementById('searchResultsContainer');
            resultsContainer.innerHTML = 'Searching...';
            
            fetch('../api/search_parcels.php?' + params.toString())
                .then(r => r.json())
                .then(function(data){
                    if(!data || !data.success) {
                        resultsContainer.innerHTML = '<div class="text-danger">No results found</div>';
                        return;
                    }
                    
                    var items = data.items || [];
                    if(items.length === 0) {
                        resultsContainer.innerHTML = '<div>No parcels found matching your search.</div>';
                    } else {
                        var html = ['<div style="overflow:auto"><table class="table table-sm"><thead><tr><th>#</th><th>Tracking</th><th>Recipient</th><th>Phone</th><th>Status</th></tr></thead><tbody>'];
                        for(var i=0; i<items.length; i++) {
                            var it = items[i];
                            html.push('<tr>');
                            html.push('<td>' + (i+1) + '</td>');
                            html.push('<td><a href="../tracking_report.php?tracking=' + encodeURIComponent(it.tracking_id || '') + '" target="_blank">' + (it.tracking_id || '') + '</a></td>');
                            html.push('<td>' + (it.recipient_name || '').replace(/</g,'&lt;') + '</td>');
                            html.push('<td>' + ((it.recipient_phone || it.sender_phone || '') + '').replace(/</g,'&lt;') + '</td>');
                            var statusHtml = '<td><a href="#" style="color:#0066ff;text-decoration:none" onclick="showParcelDetail(\'' + (it.tracking_id || '').replace(/'/g, "\\\'" ) + '\', \'' + (it.sender_name || '').replace(/'/g, "\\\'" ) + '\', \'' + (it.sender_phone || '').replace(/'/g, "\\\'" ) + '\', \'' + (it.recipient_name || '').replace(/'/g, "\\\'" ) + '\', \'' + ((it.recipient_phone || it.sender_phone) || '').replace(/'/g, "\\\'" ) + '\', \'' + (it.branch_name || '').replace(/'/g, "\\\'" ) + '\', \'' + (it.status || '').replace(/'/g, "\\\'" ) + '\', ' + (it.id || 0) + '); return false;">' + ((it.status || '') + '').replace(/</g,'&lt;') + '</a></td>';
                            html.push(statusHtml);
                            html.push('</tr>');
                        }
                        html.push('</tbody></table></div>');
                        resultsContainer.innerHTML = html.join('\n');
                    }
                    document.getElementById('searchResults').style.display = 'block';
                })
                .catch(function(e){
                    resultsContainer.innerHTML = '<div class="text-danger">Search failed: ' + e + '</div>';
                    document.getElementById('searchResults').style.display = 'block';
                });
        });
    }
});

</script>

<script>
// Sidebar dropdown for Branches
document.addEventListener('DOMContentLoaded', function(){
    var toggle = document.getElementById('branchesToggle');
    var menu = document.getElementById('branchesMenu');
    var caret = document.getElementById('branchesCaret');
    if(toggle && menu){
        toggle.addEventListener('click', function(e){
            e.preventDefault();
            if(menu.style.display === 'none'){
                menu.style.display = 'block';
                caret.classList.remove('bi-chevron-down');
                caret.classList.add('bi-chevron-up');
            } else {
                menu.style.display = 'none';
                caret.classList.remove('bi-chevron-up');
                caret.classList.add('bi-chevron-down');
            }
        });
    }
});
</script>

<script>
// Sidebar submenu toggle for CMS Staff
document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.sidebar-item.has-sub .toggle-sub').forEach(function(el){
        el.addEventListener('click', function(e){
            e.preventDefault();
            var parent = el.parentElement;
            var menu = parent.querySelector('.sub-links');
            if (!menu) return;
            if (menu.style.display === 'none' || menu.style.display === '') {
                menu.style.display = 'block';
            } else {
                menu.style.display = 'none';
            }
        });
    });
});
</script>

</body>
</html>
