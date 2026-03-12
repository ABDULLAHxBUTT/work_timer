<?php
$conn = mysqli_connect("localhost", "root", "", "personal_tracker");
if (!$conn) { die("Connection failed: " . mysqli_connect_error()); }
?>