<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../user/login.php");
    exit();
}
require_once '../classes/admin.php';
require_once '../classes/employee.php';
require_once '../classes/earlytimeoutrequest.php';
require_once '../classes/attendance.php';
require_once '../classes/password.php'; 
require_once '../classes/leave.php'; 

$admin = new Admin();
$employee = new Employee();
$requestManager = new EarlyTimeoutRequest();
$attendanceManager = new Attendance();
$passwordRequestManager = new PasswordRequest(); 
$leaveManager = new Leave();

$adminCount = $admin->countAdmins();
$employeeCount = $employee->countEmployees();
$pendingRequestCount = count($requestManager->getPendingRequests());
$pendingDTRCount = count($attendanceManager->getPendingDTRs());
$pendingPasswordCount = count($passwordRequestManager->getPendingRequests());
$pendingLeaveCount = count($leaveManager->getPendingRequests());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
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
        
        h2 {
            text-align: center;
            margin: 0 0 30px; 
            color: #333;
            font-weight: 600; 
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 10px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .card-header {
            background-color: #8b0000; 
            color: white;
            font-size: 1.2rem;
            font-weight: bold;
            padding: 15px 25px;
            border-bottom: none;
            border-top-left-radius: 9px;
            border-top-right-radius: 9px;
        }

        .card-body {
            padding: 25px;
        }

        .form-control, .form-select {
            border-radius: 5px;
            border: 1px solid #ccc;
            padding: 10px;
            height: auto;
            transition: border-color 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #ffc107;
            box-shadow: 0 0 5px rgba(255, 193, 7, 0.5);
        }

        .form-label {
            font-weight: 600;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 15px;
        }

        thead {
            background-color: #8b0000;
            color: white;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tbody tr:hover {
            background-color: #fff5f5; 
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s, transform 0.2s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary, .btn-warning, .edit, .add-employee, .add-admin, .filter, .btn-action-primary {
            background-color: #ffc107;
            color: black;
        }

        .btn-primary:hover, .btn-warning:hover, .edit:hover, .add-employee:hover, .add-admin:hover, .filter:hover, .btn-action-primary:hover {
            background-color: #e0a800;
            color: white;
            transform: scale(1.00); 
        }
        
        .btn-action-primary {
            display: block;
            width: 100%;
            text-align: center;
            font-size: 1rem;
        }
        
        .btn-danger, .delete {
            background-color: #dc3545; 
            color: white;
        }

        .btn-danger:hover, .delete:hover {
            background-color: #c82333;
            transform: scale(1.02);
        }
        .btn-final-action {
            background-color: #8b0000; 
            color: white;
            font-size: 1.2rem;
            padding: 15px;
            border-radius: 50px;
            display: block;
            width: 100%;
            margin-top: 30px;
        }

        .btn-final-action:hover {
            background-color: #f40000; 
            color: white;
            transform: scale(1.02);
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
        .error {
            color: #dc3545;
            font-size: 0.875em;
            margin-top: 5px;
        }
        .view-action-group {
            display: flex;
            gap: 10px;
        }

        .counts-card {
            margin-bottom: 25px;
            padding: 20px; 
            background-color: white; 
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); 
            border-left: 5px solid #ffc107; 
            transition: transform 0.2s;
        }
        
        .counts-card:hover {
             transform: translateY(-2px);
        }

        .counts-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .counts-card h3 {
            margin: 0;
            color: #8b0000;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .counts-card .count-number, .counts-card .badge-pill {
            font-weight: bold;
            color: #333;
            font-size: 2.2rem; 
            line-height: 1;
        }
        .counts-card .badge-pill {
            padding: .5em .7em;
            font-size: 1rem; 
            border-radius: 50px;
        }
        .counts-card .badge-danger {
            background-color: #dc3545; 
            color: white;
        }
        .counts-card .badge-primary {
            background-color: #ffc107; 
            color: black;
        }
    </style>
</head>
<body>
<div class="header">
    <p class="title">Employee Daily Time Record</p>
    <a class="logout" href="../user/logout.php">LogOut</a>
</div>
    <div class="container">
        <h1>Admin Dashboard</h1>
        
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?>!</h2>

        <div class="counts-card">
            <div class="counts-content">
                <h3>Total Admins</h3>
                <p class="count-number"><?php echo $adminCount; ?></p>
            </div>
            <a href="viewAdmin.php" class="btn btn-action-primary">View Admins</a>
        </div>

        <div class="counts-card">
            <div class="counts-content">
                <h3>Total Employees</h3>
                <p class="count-number"><?php echo $employeeCount; ?></p>
            </div>
            <a href="viewEmployee.php" class="btn btn-action-primary">View Employees</a>
        </div>
        
        <div class="counts-card">
            <div class="counts-content">
                <h3>DTR Confirmations</h3>
                <span class="badge badge-pill <?php echo $pendingDTRCount > 0 ? 'badge-danger' : 'badge-primary'; ?>"><?php echo $pendingDTRCount; ?> Pending</span>
            </div>
            <a href="viewPendingPage.php" class="btn btn-action-primary">Review DTRs</a>
        </div>
        
        <div class="counts-card">
            <div class="counts-content">
                <h3>Early Time-out Requests</h3>
                <span class="badge badge-pill <?php echo $pendingRequestCount > 0 ? 'badge-danger' : 'badge-primary'; ?>"><?php echo $pendingRequestCount; ?> Pending</span>
            </div>
            <a href="viewEarlyTime.php" class="btn btn-action-primary">Review Early Requests</a>
        </div>

        <div class="counts-card">
            <div class="counts-content">
                <h3>Leave Requests</h3>
                <span class="badge badge-pill <?php echo $pendingLeaveCount > 0 ? 'badge-danger' : 'badge-primary'; ?>"><?php echo $pendingLeaveCount; ?> Pending</span>
            </div>
            <a href="viewLeaveRequests.php" class="btn btn-action-primary">Review Leave Requests</a>
        </div>
        
        <div class="counts-card">
            <div class="counts-content">
                <h3>Password Reset Requests</h3>
                <span class="badge badge-pill <?php echo $pendingPasswordCount > 0 ? 'badge-danger' : 'badge-primary'; ?>"><?php echo $pendingPasswordCount; ?> Pending</span>
            </div>
            <a href="viewPasswordRequest.php" class="btn btn-action-primary">Review Password Requests</a>
        </div>

        <a href="viewEmployeeDaily.php" class="btn btn-final-action">View All Employee DTR</a>
    </div>
</body>
</html>