<?php
session_start();
include("../db.php");

if(isset($_POST['add'])){
    
    $tracking_id = "TRK".rand(100000,999999);
    $sender = $_POST['sender'];
    $receiver = $_POST['receiver'];
    $description = $_POST['description'];
    $weight = $_POST['weight'];
    $price = $_POST['price'];

    mysqli_query($conn,"INSERT INTO parcels 
    (tracking_id,sender_name,receiver_name,description,weight,price)
    VALUES 
    ('$tracking_id','$sender','$receiver','$description','$weight','$price')");

    echo "Parcel Added! Tracking ID: ".$tracking_id;
}
?>

<form method="POST">
<input name="sender" placeholder="Sender Name" required>
<input name="receiver" placeholder="Receiver Name" required>
<input name="description" placeholder="Description">
<input name="weight" placeholder="Weight">
<input name="price" placeholder="Price">
<button name="add">Add Parcel</button>
</form>