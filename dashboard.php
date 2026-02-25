<?php
session_start();
include("../db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

// Stats Queries
$total_parcels = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM parcels"));
$delivered = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM parcels WHERE status='Delivered'"));
$in_transit = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM parcels WHERE status='In Transit'"));
$total_users = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM users WHERE role='user'"));
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<style>
body{
    background:#f4f6f9;
}
.sidebar{
    height:100vh;
    background:#1e1e2f;
    color:white;
    position:fixed;
    width:240px;
}
.sidebar a{
    color:#ccc;
    text-decoration:none;
    display:block;
    padding:15px;
}
.sidebar a:hover{
    background:#343a40;
    color:white;
}
.content{
    margin-left:240px;
    padding:20px;
}
.card{
    border:none;
    border-radius:15px;
}
.topbar{
    background:white;
    padding:15px;
    border-radius:10px;
    margin-bottom:20px;
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h4 class="text-center py-3">CMS Admin</h4>
    <a href="#"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <a href="view_parcels.php"><i class="bi bi-box"></i> Parcels</a>
    <a href="add_branch.php"><i class="bi bi-building"></i> Branches</a>
    <a href="add_employee.php"><i class="bi bi-people"></i> Employees</a>
    <a href="#"><i class="bi bi-person"></i> Users</a>
    <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
</div>

<!-- CONTENT -->
<div class="content">

<div class="topbar d-flex justify-content-between">
    <h4>Dashboard Overview</h4>
    <div>Welcome, <?php echo $_SESSION['name']; ?></div>
</div>

<div class="row g-4">

    <!-- Total Parcels -->
    <div class="col-md-3">
        <div class="card bg-primary text-white p-4">
            <h5>Total Parcels</h5>
            <h2><?php echo $total_parcels; ?></h2>
        </div>
    </div>

    <!-- Delivered -->
    <div class="col-md-3">
        <div class="card bg-success text-white p-4">
            <h5>Delivered</h5>
            <h2><?php echo $delivered; ?></h2>
        </div>
    </div>

    <!-- In Transit -->
    <div class="col-md-3">
        <div class="card bg-warning text-white p-4">
            <h5>In Transit</h5>
            <h2><?php echo $in_transit; ?></h2>
        </div>
    </div>

    <!-- Users -->
    <div class="col-md-3">
        <div class="card bg-dark text-white p-4">
            <h5>Total Users</h5>
            <h2><?php echo $total_users; ?></h2>
        </div>
    </div>

</div>

<!-- Chart Section -->
<div class="card mt-4 p-4">
    <h5>Parcel Statistics</h5>
    <canvas id="myChart"></canvas>
</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const ctx = document.getElementById('myChart');

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Total', 'Delivered', 'In Transit'],
        datasets: [{
            label: 'Parcels',
            data: [<?php echo $total_parcels; ?>, <?php echo $delivered; ?>, <?php echo $in_transit; ?>],
            backgroundColor: ['#0d6efd','#198754','#ffc107']
        }]
    }
});
</script>

</body>
</html>