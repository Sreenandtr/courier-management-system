<?php
include("db.php");

if(isset($_POST['track'])){
    $tracking = $_POST['tracking'];

    $query = mysqli_query($conn,"SELECT * FROM parcels WHERE tracking_id='$tracking'");

    if(mysqli_num_rows($query) > 0){
        $row = mysqli_fetch_assoc($query);
        echo "Status: ".$row['status'];
    } else {
        echo "Tracking ID Not Found";
    }
}
?>

<form method="POST">
<input name="tracking" placeholder="Enter Tracking ID">
<button name="track">Track</button>
</form>