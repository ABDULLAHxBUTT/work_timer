<?php
include 'db.php';
date_default_timezone_set('Asia/Dubai'); // Apne hisab se set karein

if (isset($_POST['action'])) {
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');

    if ($_POST['action'] == 'toggle') {
        // Check karein ke koi session pehle se open toh nahi?
        $check = mysqli_query($conn, "SELECT * FROM work_logs WHERE status='active' LIMIT 1");
        
        if (mysqli_num_rows($check) > 0) {
            // Check-Out Logic
            $row = mysqli_fetch_assoc($check);
            $start_time = strtotime($row['check_in']);
            $end_time = strtotime($now);
            $duration = $end_time - $start_time;

            mysqli_query($conn, "UPDATE work_logs SET 
                check_out = '$now', 
                duration_seconds = '$duration', 
                status = 'completed' 
                WHERE id = " . $row['id']);
        } else {
            // Check-In Logic
            mysqli_query($conn, "INSERT INTO work_logs (work_date, check_in, status) 
                VALUES ('$today', '$now', 'active')");
        }
    }
    header("Location: index.php");
}
?>