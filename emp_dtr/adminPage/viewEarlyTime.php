<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../user/login.php");
    exit();
}
require_once '../classes/earlytimeoutrequest.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$requestManager = new EarlyTimeoutRequest();
$requests = $requestManager->getPendingRequests();

$message = null;
if (isset($_SESSION['request_message'])) {
    $message = $_SESSION['request_message'];
    unset($_SESSION['request_message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Early Time-out Requests</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background: #f4f7f6; 
            margin: 0; padding: 0; 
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
        .back { 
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
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 0 15px; 
        }
        .card { 
            background: white; 
            border: 2px solid #f40000; 
            border-radius: 10px; 
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); 
            margin-bottom: 30px; 
        }
        .card-header { 
            background-color: #f40000; 
            color: white; 
            font-size: 1.2rem; 
            font-weight: bold; 
            padding: 15px 20px; 
            border-top-left-radius: 8px; 
            border-top-right-radius: 8px; 
        }
        .card-body { 
            padding: 25px; 
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px; 
            font-size: 15px; 
        }
        thead { 
            background-color: #8b0000; 
            color: white; 
        }
        th, td { 
            padding: 12px 15px; 
            text-align: left; 
            border-bottom: 1px solid #ddd; 
        }
        tbody tr:nth-child(even) { 
            background-color: #f9f9f9; 
        }
        tbody tr:hover { 
            background-color: #fff5f5; 
        }
        .btn { 
            padding: 8px 12px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-weight: bold; 
            text-decoration: none; 
            display: inline-block; 
            transition: background-color 0.3s; 
        }
        .btn-success { 
            background-color: #28a745; 
            color: white; 
        }
        .btn-success:hover { 
            background-color: #1e7e34; 
        }
        .btn-danger { 
            background-color: #dc3545; 
            color: white; 
        }
        .btn-danger:hover { 
            background-color: #c82333; 
        }
        .alert { 
            padding: 15px; 
            margin-bottom: 20px; 
            border-radius: 5px; 
            font-weight: 500; 
        }
        .alert-info { 
            background-color: #d1ecf1; 
            color: #0c5460; 
            border: 1px solid #bee5eb; 
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">Employee Daily Time Record</p>
        <a class="back" href="adminMain.php">Back</a>
    </div>

    <h1>Pending Early Time-out Requests</h1>

    <div class="container">
        <div class="card">
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-info" id="success-alert"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Employee Name</th>
                            <th>Date</th>
                            <th>Session</th>
                            <th>Requested Time</th>
                            <th>Reason</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($requests)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No pending early time-out requests.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($request['emp_number']); ?></td>
                                    <td><?php echo htmlspecialchars($request['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($request['request_date']); ?></td>
                                    <td><?php echo htmlspecialchars($request['session_type']); ?></td>
                                    <td><?php echo htmlspecialchars($request['requested_time']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($request['reason'], 0, 50)) . (strlen($request['reason']) > 50 ? '...' : ''); ?></td>
                                    <td>
                                        <form method="POST" action="processEarlyTimeoutRequest.php" style="display:inline;" onsubmit="return confirm('Approve request? This will mark the employee as timed out.');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($request['request_id']); ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-success">✓ Approve</button>
                                        </form>
                                        <form method="POST" action="processEarlyTimeoutRequest.php" style="display:inline;" onsubmit="return confirm('Deny request? The employee must wait for their scheduled time-out.');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($request['request_id']); ?>">
                                            <input type="hidden" name="action" value="deny">
                                            <button type="submit" class="btn btn-danger">X Deny</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const successAlert = document.getElementById('success-alert');
            if (successAlert) {
                setTimeout(function() {
                    successAlert.style.display = 'none';
                }, 3000); 
            }
        });
    </script>
</body>
</html>