<?php
session_start();
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>View Parcels</title></head><body>
<h2>View Parcels (placeholder)</h2>
<p>Parcel listing will go here.</p>
<p><a href="dashboard.php">Back to dashboard</a></p>
</body></html>