<?php
$conn = new mysqli("localhost","root","","ukrbd_db");

if($conn->connect_error){
    die("DB Connection Failed");
}
?>