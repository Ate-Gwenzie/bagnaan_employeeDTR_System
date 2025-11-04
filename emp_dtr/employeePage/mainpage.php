<?php
session_start();
if (!isset($_SESSION['employee_id'])) {
    header("Location:../user/login.php");
    exit();
}
require_once '../classes/employee.php';
require_once '../classes/attendance.php';
require_once '../classes/earlytimeoutrequest.php';
require_once '../classes/leave.php'; 

date_default_timezone_set('Asia/Manila');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$employee = new Employee();
$attendance = new Attendance();
$earlyRequest = new EarlyTimeoutRequest(); 
$empData = $employee->fetchEmployee($_SESSION['employee_id']);
$lastAttendance = $attendance->getLastAttendance($_SESSION['employee_id']);
$errors = [];
$success = "";
$currentDate = date('Y-m-d');
$currentTime = date('H:i:s');

if (isset($_SESSION['dtr_status_message'])) {
    $success = $_SESSION['dtr_status_message'];
    unset($_SESSION['dtr_status_message']);
}
if (isset($_SESSION['leave_request_message'])) { 
    $success = $_SESSION['leave_request_message'];
    unset($_SESSION['leave_request_message']);
}

$am_schedule_valid = ($empData['timein_am'] !== '00:00:00' || $empData['timeout_am'] !== '00:00:00');
$pm_schedule_valid = ($empData['timein_pm'] !== '00:00:00' || $empData['timeout_pm'] !== '00:00:00');
$is_pm_shift_only = !$am_schedule_valid && $pm_schedule_valid;
$is_am_shift_only = $am_schedule_valid && !$pm_schedule_valid;

$is_dtr_pending = $lastAttendance && $lastAttendance['date'] == $currentDate && ($lastAttendance['confirmation_status'] === 'Pending');
$is_dtr_confirmed = $lastAttendance && $lastAttendance['date'] == $currentDate && ($lastAttendance['confirmation_status'] === 'Confirmed');


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Invalid request.";
    } else {
        $action = $_POST['action'] ?? '';
        $timeInAm = $empData['timein_am'];
        $timeOutAm = $empData['timeout_am'];
        $timeInPm = $empData['timein_pm'];
        $timeOutPm = $empData['timeout_pm'];
        
        $isEarly = false;
        if ($action == 'time_out_am') {
             $scheduled_time_out_sec = strtotime($timeOutAm);
             $early_threshold_sec = $scheduled_time_out_sec - (30 * 60);
             if (strtotime($currentTime) < $early_threshold_sec) {
                 $isEarly = true;
             }
        } elseif ($action == 'time_out_pm') {
             $scheduled_time_out_sec = strtotime($timeOutPm);
             $early_threshold_sec = $scheduled_time_out_sec - (30 * 60);
             if (strtotime($currentTime) < $early_threshold_sec) { 
                 $isEarly = true;
             }
        }

        if ($isEarly) {
            $errors[] = "Early Time-out detected. Please use the modal to submit a request.";
        } else {
            try {
                if ($action == 'time_in_am') {
                    if ($lastAttendance && $lastAttendance['date'] == $currentDate && !empty($lastAttendance['time_in_am'])) {
                        $errors[] = "Already timed in for AM today.";
                    } else {
                        $isLate = strtotime($currentTime) > strtotime($timeInAm);
                        $attendance->addAttendance($_SESSION['employee_id'], $currentDate, $currentTime, null, null, null, 'Present');
                        $success = "Timed in for AM successfully, " . ($isLate ? "but late." : "on time.");
                    }
                } elseif ($action == 'time_out_am') {
                    if (!$lastAttendance || $lastAttendance['date'] != $currentDate || empty($lastAttendance['time_in_am'])) {
                        $errors[] = "Must time in AM first.";
                    } elseif (strtotime($currentTime) < strtotime($timeOutAm) - 30 * 60) {
                        $errors[] = "Too early to time out for AM. Please submit an early request or wait until closer to your scheduled time out.";
                    } else {
                        $isLate = strtotime($currentTime) > strtotime($timeOutAm);
                        $attendance->updateAttendance($_SESSION['employee_id'], $currentDate, null, $currentTime, null, null);
                        $success = "Timed out for AM successfully, " . ($isLate ? "but late." : "on time.");
                        
                        if ($is_am_shift_only) {
                            $attendance->updateAttendance($_SESSION['employee_id'], $currentDate, null, null, '00:00:00', '00:00:00');
                            $success = "Timed out for AM successfully. DTR submitted for Admin confirmation.";
                        }
                    }
                } elseif ($action == 'time_in_pm') {
                    $has_am_out = $lastAttendance && $lastAttendance['date'] == $currentDate && !empty($lastAttendance['time_out_am']);
                    $has_record_today = $lastAttendance && $lastAttendance['date'] == $currentDate;

                    if (!$is_pm_shift_only && !$has_am_out) {
                       
                        $errors[] = "Must complete AM session first.";
                    } elseif ($is_pm_shift_only && !$has_record_today) {
                        
                        $isLate = strtotime($currentTime) > strtotime($timeInPm);
                        $attendance->addAttendance($_SESSION['employee_id'], $currentDate, '00:00:00', '00:00:00', $currentTime, null, 'Present');
                        $success = "Timed in for PM successfully, " . ($isLate ? "but late." : "on time.");

                    } elseif (!empty($lastAttendance['time_in_pm'])) {
                        $errors[] = "Already timed in for PM today.";
                    } else {
                        $isLate = strtotime($currentTime) > strtotime($timeInPm);
                        $attendance->updateAttendance($_SESSION['employee_id'], $currentDate, null, null, $currentTime, null);
                        $success = "Timed in for PM successfully, " . ($isLate ? "but late." : "on time.");
                    }
                } elseif ($action == 'time_out_pm') {
                    if (!$lastAttendance || $lastAttendance['date'] != $currentDate || empty($lastAttendance['time_in_pm'])) {
                        $errors[] = "Must time in PM first.";
                    } elseif (strtotime($currentTime) < strtotime($timeOutPm) - 30 * 60) {
                        $errors[] = "Too early to time out for PM. Please submit an early request or wait until closer to your scheduled time out.";
                    } else {
                        $isLate = strtotime($currentTime) > strtotime($timeOutPm);
                        $attendance->updateAttendance($_SESSION['employee_id'], $currentDate, null, null, null, $currentTime);
                        $success = "Timed out for PM successfully. DTR submitted for Admin confirmation.";
                    }
                } else {
                    $errors[] = "Invalid action.";
                }
            } catch (Exception $e) {
                $errors[] = "Error processing attendance: " . $e->getMessage();
            }
        }
    }
    $lastAttendance = $attendance->getLastAttendance($_SESSION['employee_id']);
}

$AM_IN_MAX_TIME = '13:00:00'; $AM_OUT_MAX_TIME = '14:00:00'; $PM_MIN_TIME = '12:00:00';    
$current_time_sec = strtotime($currentTime);
$today = $lastAttendance && $lastAttendance['date'] == $currentDate;

$scheduled_am_out_sec = strtotime($empData['timeout_am']);
$scheduled_pm_out_sec = strtotime($empData['timeout_pm']);

$pending_am_request = $earlyRequest->getRequestByEmployeeDateSession($_SESSION['employee_id'], $currentDate, 'AM');
$pending_pm_request = $earlyRequest->getRequestByEmployeeDateSession($_SESSION['employee_id'], $currentDate, 'PM');

$am_in_disabled_seq = $today && !empty($lastAttendance['time_in_am']);
$am_out_disabled_seq = !$today || empty($lastAttendance['time_in_am']) || !empty($lastAttendance['time_out_am']);
$pm_in_disabled_seq = $is_pm_shift_only ? ($today && !empty($lastAttendance['time_in_pm'])) : (!$today || empty($lastAttendance['time_out_am']) || !empty($lastAttendance['time_in_pm']));
$pm_out_disabled_seq = !$today || empty($lastAttendance['time_in_pm']) || !empty($lastAttendance['time_out_pm']);

$am_in_disabled_time = $current_time_sec >= strtotime($AM_IN_MAX_TIME); 
$am_out_disabled_time = $current_time_sec >= strtotime($AM_OUT_MAX_TIME); 
$pm_disabled_time = $current_time_sec < strtotime($PM_MIN_TIME);

$early_am_out = $today && !empty($lastAttendance['time_in_am']) && empty($lastAttendance['time_out_am']) && ($current_time_sec < ($scheduled_am_out_sec - (30 * 60)));
$early_pm_out = $today && !empty($lastAttendance['time_out_am']) && !empty($lastAttendance['time_in_pm']) && empty($lastAttendance['time_out_pm']) && ($current_time_sec < ($scheduled_pm_out_sec - (30 * 60)));

$disable_all_dtr_complete = $is_dtr_pending || $is_dtr_confirmed;
$disable_time_in_am = $am_in_disabled_seq || $am_in_disabled_time || $disable_all_dtr_complete || $is_pm_shift_only;
$disable_time_out_am = $am_out_disabled_seq || $am_out_disabled_time || $pending_am_request || $disable_all_dtr_complete || $is_pm_shift_only;
$disable_time_in_pm = $pm_in_disabled_seq || $pm_disabled_time || $disable_all_dtr_complete || $is_am_shift_only;
$disable_time_out_pm = $pm_out_disabled_seq || $pm_disabled_time || $pending_pm_request || $disable_all_dtr_complete || $is_am_shift_only;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Main Page</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f7f6;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .header {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background-color: #8b0000; 
            color: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .header .title {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logout, .back, .exit {
            text-decoration: none;
            color: white;
            font-weight: bold;
            font-size: 1rem;
            padding: 5px 10px;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        h1 {
            text-align: center;
            margin: 30px 0 20px;
            color: #8b0000; 
            font-weight: 300;
        }

        .current-time { 
            font-size: 20px; 
            color: #000000ff; 
            text-align: center; 
            margin-bottom: 15px; 
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .dashboard-section {
            background: white;
            border: 2px solid #f40000; 
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
            padding: 25px;
        }

        .section-header {
            color: #8b0000;
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 15px;
            padding-bottom: 5px;
            border-bottom: 1px solid #eee;
        }
        
        .welcome-title {
            color: #333;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 30px;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .btn {
            font-weight: bold;
            transition: background-color 0.3s, transform 0.2s;
            text-decoration: none;
            padding: 15px 10px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            text-align: center;
        }
        
        .btn-danger { 
            background-color: #dc3545; 
            color: white; 
        }

        .btn-danger:hover { 
            background-color: #c82333; 
            transform: scale(1.02); 
        }

        .btn-danger:disabled { 
            background-color: #6c757d; 
            color: #ccc; 
            cursor: not-allowed; 
        }

        .btn-request, .btn-history { 
            background-color: #ffc107; 
            color: black; 
        }

        .btn-request:hover, .btn-history:hover { 
            background-color: #e0a800; 
            color: white; transform: scale(1.02); 
        }
        
        .btn-history {
            display: block;
            width: 100%;
            margin-top: 20px;
            padding: 12px;
            font-size: 1.1rem;
        }
        
        .alert { 
            padding: 15px; 
            margin-bottom: 20px; 
            border-radius: 5px; 
            font-weight: 500; 
        }

        .alert-danger { 
            background-color: #f8d7da; 
            color: #721c24; 
            border: 1px solid #f5c6cb; 
        }

        .alert-success { 
            background-color: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb; 
        }

        .alert-warning { 
            background-color: #fff3cd; 
            color: #856404; 
            border: 1px solid #ffeeba; 
        }

        .schedule-detail, .record-detail {
            font-size: 1.1rem;
            margin-bottom: 10px;
        }

        .schedule-detail strong, .record-detail strong {
            color: #8b0000;
        }
        
        .btn-profile-action {
            background-color: #8b0000;
            color: white;
            display: block;
            width: 100%;
            margin-top: 10px;
            padding: 10px;
            font-size: 1rem;
            border-radius: 8px;
            text-align: center;
        }
        .btn-profile-action:hover {
            background-color: #f40000;
        }

    </style>
</head>
<body>
    <div class="header">
        <p class="title">Employee Daily Time Record</p>
        <a class="logout "href="../user/logout.php">LogOut</a>
    </div>

    <h1>Employee Main Page</h1>
    <div class="current-time">Current Time: <span id="live-time"><?php echo htmlspecialchars($currentTime); ?></span></div>

    <div class="container">
        <div class="dashboard-section">
            <h2 class="welcome-title">Welcome, Employee No. <?php echo htmlspecialchars($empData['employee_id'] ?? 'N/A'); ?>!</h2>
            <p class="schedule-detail">Position: <strong><?php echo htmlspecialchars($empData['position'] ?? 'N/A'); ?></strong></p>
            
            <a href="requestLeave.php" class="btn-profile-action" style="text-decoration: none">Request Leave</a> 
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul><?php foreach ($errors as $error) echo "<li>$error</li>"; ?></ul>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success" id="success-alert"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if ($is_dtr_confirmed): ?>
                <div class="alert alert-success">DTR for **<?php echo htmlspecialchars($currentDate); ?>** completed successfully!</div>
            <?php endif; ?>

            <?php if ($is_dtr_pending): ?>
                <div class="alert alert-warning">Your DTR for **<?php echo htmlspecialchars($currentDate); ?>** is **Pending Admin Confirmation**. No further actions allowed today.</div>
            <?php endif; ?>
            
            <?php if ($pending_am_request): ?>
                <div class="alert alert-warning">Your early time-out request for **AM** is currently **Pending** admin review.</div>
            <?php endif; ?>
            <?php if ($pending_pm_request): ?>
                <div class="alert alert-warning">Your early time-out request for **PM** is currently **Pending** admin review.</div>
            <?php endif; ?>

            <h3 class="section-header mt-4">Daily Actions</h3>
            <form method="POST" action="" id="time-actions-form" class="action-grid">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                
                <button type="submit" name="action" value="time_in_am" class="btn btn-danger" <?php echo $disable_time_in_am ? 'disabled' : ''; ?>>Time In AM</button>
                
                <?php if ($early_am_out && !$pending_am_request && !$am_out_disabled_seq): ?>
                    <button type="button" class="btn btn-request" onclick="openEarlyRequestModal('AM')" <?php echo $disable_time_out_am ? 'disabled' : ''; ?>>Request Early Out AM</button>
                <?php else: ?>
                    <button type="submit" name="action" value="time_out_am" class="btn btn-danger" <?php echo $disable_time_out_am ? 'disabled' : ''; ?>>Time Out AM</button>
                <?php endif; ?>

                <button type="submit" name="action" value="time_in_pm" class="btn btn-danger" <?php echo $disable_time_in_pm ? 'disabled' : ''; ?>>Time In PM</button>
                
                <?php if ($early_pm_out && !$pending_pm_request && !$pm_out_disabled_seq): ?>
                    <button type="button" class="btn btn-request" onclick="openEarlyRequestModal('PM')" <?php echo $disable_time_out_pm ? 'disabled' : ''; ?>>Request Early Out PM</button>
                <?php else: ?>
                    <button type="submit" name="action" value="time_out_pm" class="btn btn-danger" <?php echo $disable_time_out_pm ? 'disabled' : ''; ?>>Time Out PM</button>
                <?php endif; ?>
            </form>

            <a href="viewHistory.php" class="btn btn-history">View Attendance History</a>
        </div>
        
        <div class="dashboard-section row">
            <div class="col-md-6">
                <h3 class="section-header">Your Daily Schedule</h3>
                <div class="schedule-detail"><strong>Morning In:</strong> <?php echo htmlspecialchars($empData['timein_am'] ?? 'N/A'); ?></div>
                <div class="schedule-detail"><strong>Morning Out:</strong> <?php echo htmlspecialchars($empData['timeout_am'] ?? 'N/A'); ?></div>
                <div class="schedule-detail"><strong>Afternoon In:</strong> <?php echo htmlspecialchars($empData['timein_pm'] ?? 'N/A'); ?></div>
                <div class="schedule-detail"><strong>Afternoon Out:</strong> <?php echo htmlspecialchars($empData['timeout_pm'] ?? 'N/A'); ?></div> 
            </div>

            <div class="col-md-6 mt-4 mt-md-0">
                <h3 class="section-header">Today's Record</h3>
                <?php if ($lastAttendance && $lastAttendance['date'] == $currentDate): ?>
                    <div class="record-detail">Date: <strong><?php echo htmlspecialchars(date('l, F j, Y')); ?></strong></div>
                    <div class="record-detail">Time In AM: <strong><?php echo htmlspecialchars($lastAttendance['time_in_am'] ?? 'Not yet'); ?></strong></div>
                    <div class="record-detail">Time Out AM: <strong><?php echo htmlspecialchars($lastAttendance['time_out_am'] ?? 'Not yet'); ?></strong></div>
                    <div class="record-detail">Time In PM: <strong><?php echo htmlspecialchars($lastAttendance['time_in_pm'] ?? 'Not yet'); ?></strong></div>
                    <div class="record-detail">Time Out PM: <strong><?php echo htmlspecialchars($lastAttendance['time_out_pm'] ?? 'Not yet'); ?></strong></div>
                    <div class="record-detail">Status: <strong><?php echo htmlspecialchars($lastAttendance['status'] ?? 'N/A'); ?></strong></div>
                    <div class="record-detail">DTR Status: <strong><?php echo htmlspecialchars($lastAttendance['confirmation_status'] ?? 'Draft'); ?></strong></div>
                <?php else: ?>
                    <p class="text-center text-muted">No attendance recorded today.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
    
    <div class="modal fade" id="earlyRequestModal" tabindex="-1" aria-labelledby="earlyRequestModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="earlyRequestModalLabel">Early Time-out Request (<span id="session-type"></span>)</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p>You are attempting to clock out early. Please provide a reason for your early departure.</p>
            <form id="earlyRequestForm">
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
              <input type="hidden" name="date" value="<?php echo $currentDate; ?>">
              <input type="hidden" name="session" id="modal-session-type">
              <input type="hidden" name="requested_time" id="modal-requested-time" value="<?php echo htmlspecialchars($currentTime); ?>">
              <div class="mb-3">
                <label for="reason-text" class="form-label">Reason:</label>
                <textarea class="form-control" id="reason-text" name="reason" rows="3" required></textarea>
              </div>
              <div id="request-message" class="alert mt-3" style="display:none;"></div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="button" class="btn btn-request" id="submitRequestBtn">Submit Request</button>
          </div>
        </div>
      </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { hour12: false });
            document.getElementById('live-time').textContent = timeString;
            document.getElementById('modal-requested-time').value = timeString; 
        }
        setInterval(updateTime, 1000);

        document.addEventListener('DOMContentLoaded', function() {
            const successAlert = document.getElementById('success-alert');
            if (successAlert) {
                setTimeout(function() {
                    successAlert.style.display = 'none';
                }, 3000); 
            }
            
            const modalElement = document.getElementById('earlyRequestModal');
            const modal = new bootstrap.Modal(modalElement);
            
            window.openEarlyRequestModal = function(sessionType) {
                document.getElementById('session-type').textContent = sessionType;
                document.getElementById('modal-session-type').value = sessionType;
                document.getElementById('reason-text').value = '';
                document.getElementById('request-message').style.display = 'none';
                modal.show();
            };
            
            document.getElementById('submitRequestBtn').addEventListener('click', function() {
                const form = document.getElementById('earlyRequestForm');
                const formData = new FormData(form);
                const messageDiv = document.getElementById('request-message');
                
                if (!formData.get('reason')) {
                    messageDiv.className = 'alert mt-3 alert-danger';
                    messageDiv.textContent = 'Please provide a reason.';
                    return;
                }

                this.disabled = true;
                this.textContent = 'Submitting...';
                
                fetch('request_handler.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        messageDiv.className = 'alert mt-3 alert-success';
                        setTimeout(() => { window.location.reload(); }, 1500); 
                    } else {
                        messageDiv.className = 'alert mt-3 alert-danger';
                    }
                    messageDiv.textContent = data.message;
                    messageDiv.style.display = 'block';
                })
                .catch(error => {
                    messageDiv.className = 'alert mt-3 alert-danger';
                    messageDiv.textContent = 'An error occurred. Please try again.';
                    messageDiv.style.display = 'block';
                })
                .finally(() => {
                    document.getElementById('submitRequestBtn').disabled = false;
                    document.getElementById('submitRequestBtn').textContent = 'Submit Request';
                });
            });
        });
    </script>
</body>
</html>