<?php 
include 'db.php';
date_default_timezone_set('Asia/Dubai');

// Filters
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$selected_date = isset($_GET['date']) ? $_GET['date'] : '';

// 1. Current Active Session (Running)
$status_res = mysqli_query($conn, "SELECT * FROM work_logs WHERE status='active' LIMIT 1");
$active_session = mysqli_fetch_assoc($status_res);
$is_active = mysqli_num_rows($status_res) > 0;

// Running session ke seconds nikalna
$running_session_seconds = 0;
if($is_active) {
    $running_session_seconds = time() - strtotime($active_session['check_in']);
}

// 2. Aaj ka total (Completed + Running)
$today = date('Y-m-d');
$res_today = mysqli_query($conn, "SELECT SUM(duration_seconds) as total FROM work_logs WHERE work_date = '$today' AND status='completed'");
$row_today = mysqli_fetch_assoc($res_today);
$already_completed_seconds = $row_today['total'] ?? 0;
$today_live_total = $already_completed_seconds + $running_session_seconds;

// 3. Filtered Total (Jo aap dhund rahe hain - Month Total)
$filter_query = "work_date LIKE '$selected_month%'";
if (!empty($selected_date)) { $filter_query = "work_date = '$selected_date'"; }

$res_filter = mysqli_query($conn, "SELECT SUM(duration_seconds) as total FROM work_logs WHERE $filter_query");
$row_filter = mysqli_fetch_assoc($res_filter);
$total_from_db = $row_filter['total'] ?? 0;

// Filtered total mein bhi current running session add karna agar wo filter criteria mein aata hai
$grand_total_seconds = $total_from_db + $running_session_seconds;

$start_time_js = $is_active ? strtotime($active_session['check_in']) * 1000 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Work Tracker Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Roboto+Mono:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { 
            background-color: #f0f2f5;
            font-family: 'Poppins', sans-serif;
        }
        #live-clock {
            font-family: 'Roboto Mono', monospace;
            font-size: 4.5rem;
            font-weight: 700;
            color: #2c3e50;
        }
        .main-card { 
            background: white; 
            border-radius: 1rem;
            border: none; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.07);
        }
        .day-badge { 
            font-size: 0.7rem; 
            font-weight: 600;
            padding: 3px 8px; 
            border-radius: 5px; 
            vertical-align: middle;
            margin-left: 8px;
        }
        .weekend { 
            background-color: #fff0f1;
            color: #e74c3c !important; 
        }
        .weekday { 
            background-color: #ebf5ff;
            color: #3498db;
        }
        .total-display-box {
            background: #34495e;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            font-family: 'Roboto Mono', monospace;
            font-size: 1.1rem;
            font-weight: 600;
        }
        .accordion-button {
            font-weight: 600;
            color: #34495e;
        }
        .accordion-button:not(.collapsed) {
            background-color: #f8f9fa;
            box-shadow: inset 0 -1px 0 rgba(0,0,0,.125);
        }
        .accordion-button:focus {
            box-shadow: 0 0 0 0.25rem rgba(52,142,219,.25);
        }
        .btn-success {
            background-color: #27ae60;
            border-color: #27ae60;
        }
        .btn-danger {
            background-color: #e74c3c;
            border-color: #e74c3c;
        }
    </style>
</head>
<body class="py-5">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-4 vh-100 bg-light p-4 p-md-5" style="overflow-y: auto;">
                <div class="main-card text-center p-4 p-md-5 mb-4">
                    <h1 class="h6 text-muted text-uppercase fw-bold mb-3">Live Work Tracker</h1>
                    <div id="live-clock" class="mb-4">00:00:00</div>
                    
                    <form action="actions.php" method="POST">
                        <input type="hidden" name="action" value="toggle">
                        <button type="submit" class="btn <?php echo $is_active ? 'btn-danger' : 'btn-success'; ?> btn-lg rounded-pill fw-bold px-5 py-3 shadow-sm">
                            <?php echo $is_active ? '⏹ &nbsp; STOP WORK' : '▶ &nbsp; START WORK'; ?>
                        </button>
                    </form>
                </div>

                <div class="main-card p-4 mb-4">
                    <form method="GET" class="row g-3 align-items-center">
                        <div class="col-12">
                            <label class="form-label small fw-bold">Month:</label>
                            <input type="month" name="month" class="form-control" value="<?php echo $selected_month; ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Date:</label>
                            <input type="date" name="date" class="form-control" value="<?php echo $selected_date; ?>">
                        </div>
                        <div class="col-6">
                            <button type="submit" class="btn btn-dark w-100 fw-bold">Filter</button>
                        </div>
                        <div class="col-6">
                            <a href="index.php" class="btn btn-outline-secondary w-100">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
            <div class="col-lg-8 vh-100 p-4 p-md-5" style="overflow-y: auto;">
                <div class="main-card">
                    <div class="card-header bg-transparent py-3 px-4 d-flex justify-content-between align-items-center">
                        <h2 class="h5 mb-0 fw-bold text-muted">Work Logs</h2>
                        <div class="total-display-box">
                            <span>TOTAL:</span>
                            <?php 
                                $h = floor($grand_total_seconds / 3600);
                                $m = floor(($grand_total_seconds % 3600) / 60);
                                $s = $grand_total_seconds % 60;
                                echo sprintf("%02d:%02d:%02d", $h, $m, $s);
                            ?>
                        </div>
                    </div>
                    <div class="accordion accordion-flush" id="logsAccordion">
                        <?php
                        $sql = "SELECT * FROM work_logs WHERE $filter_query ORDER BY check_in DESC";
                        $logs_result = mysqli_query($conn, $sql);
                        $grouped_logs = [];
                        while($log = mysqli_fetch_assoc($logs_result)) {
                            $grouped_logs[$log['work_date']][] = $log;
                        }

                        if (empty($grouped_logs)) {
                            echo '<div class="text-center p-5 text-muted">No logs found for the selected period.</div>';
                        } else {
                            foreach($grouped_logs as $date => $logs) {
                                $dayName = date('l', strtotime($date));
                                $isWeekend = ($dayName == 'Saturday' || $dayName == 'Sunday');
                                $day_total_seconds = 0;
                                foreach($logs as $log) {
                                    if($log['status'] == 'completed') {
                                        $day_total_seconds += $log['duration_seconds'];
                                    }
                                }
                                if ($is_active && $active_session['work_date'] == $date) {
                                    $day_total_seconds += $running_session_seconds;
                                }

                                $h = floor($day_total_seconds / 3600);
                                $m = floor(($day_total_seconds % 3600) / 60);
                                $s = $day_total_seconds % 60;
                                $day_total_formatted = sprintf("%02d:%02d:%02d", $h, $m, $s);
                        ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="heading-<?php echo $date; ?>">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo $date; ?>" aria-expanded="false" aria-controls="collapse-<?php echo $date; ?>">
                                    <div class="d-flex justify-content-between w-100 align-items-center">
                                        <span>
                                            <span class="fw-bold"><?php echo date('d M, Y', strtotime($date)); ?></span>
                                            <span class="day-badge <?php echo $isWeekend ? 'weekend' : 'weekday'; ?>"><?php echo $dayName; ?></span>
                                        </span>
                                        <span class="fw-bold text-primary me-3"><?php echo $day_total_formatted; ?></span>
                                    </div>
                                </button>
                            </h2>
                            <div id="collapse-<?php echo $date; ?>" class="accordion-collapse collapse" aria-labelledby="heading-<?php echo $date; ?>" data-bs-parent="#logsAccordion">
                                <div class="accordion-body p-0">
                                    <table class="table table-borderless table-striped table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-4">Check In</th>
                                                <th>Check Out</th>
                                                <th class="text-end pe-4">Duration</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php
                                        foreach($logs as $log) {
                                            $duration = $log['duration_seconds'] > 0 ? gmdate("H:i:s", $log['duration_seconds']) : "---";
                                            $cout = $log['check_out'] ? date('h:i A', strtotime($log['check_out'])) : '<span class="badge bg-success">Active</span>';
                                            echo "<tr>
                                                <td class='ps-4'>".date('h:i A', strtotime($log['check_in']))."</td>
                                                <td>$cout</td>
                                                <td class='text-end pe-4 fw-bold text-secondary'>$duration</td>
                                            </tr>";
                                        }
                                        ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php } } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const isActive = <?php echo $is_active ? 'true' : 'false'; ?>;
    const startTime = <?php echo $start_time_js; ?>;
    const alreadyDoneSeconds = <?php echo $already_completed_seconds; ?>;

    function updateClock() {
        let total = alreadyDoneSeconds;
        if (isActive) {
            total += Math.floor((new Date().getTime() - startTime) / 1000);
        }
        const h = Math.floor(total / 3600);
        const m = Math.floor((total % 3600) / 60);
        const s = total % 60;
        document.getElementById('live-clock').innerText = 
            (h < 10 ? "0"+h : h) + ":" + (m < 10 ? "0"+m : m) + ":" + (s < 10 ? "0"+s : s);
    }
    setInterval(updateClock, 1000);
    updateClock();
</script>
</body>
</html>
