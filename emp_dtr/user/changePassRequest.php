<?php
session_start();
require_once '../classes/database.php';
require_once '../classes/employee.php';
require_once '../classes/password.php';

$errors = [];
$success = "";
$email = $_POST['email'] ?? '';
$reason = $_POST['reason'] ?? '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim(htmlspecialchars($_POST['email'] ?? ''));
    $reason = trim(htmlspecialchars($_POST['reason'] ?? ''));
    $new_password = trim(htmlspecialchars($_POST['new_password'] ?? ''));
    $confirm_password = trim(htmlspecialchars($_POST['confirm_password'] ?? ''));
    $csrf_token = $_POST['csrf_token'] ?? '';

    if ($csrf_token !== $_SESSION['csrf_token']) {
        $errors[] = "Invalid request token.";
    } elseif (empty($email) || empty($reason) || empty($new_password) || empty($confirm_password)) {
        $errors[] = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } elseif (strlen($new_password) < 6) {
        $errors[] = "New password must be at least 6 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $errors[] = "New passwords do not match.";
    } else {
        $employee = new Employee();
        $conn = $employee->getConnection();

        $stmt = $conn->prepare("SELECT empid, employee_id FROM employee WHERE email_emp = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $empData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$empData) {
            $errors[] = "No employee found with that email address.";
        } else {
            $requestManager = new PasswordRequest();
            
            $stmt_check = $conn->prepare("SELECT * FROM password_reset_requests WHERE employee_id = :empid AND status = 'Pending'");
            $stmt_check->bindParam(':empid', $empData['empid']);
            $stmt_check->execute();
            
            if ($stmt_check->rowCount() > 0) {
                $errors[] = "You already have a pending password reset request. Please wait for an administrator to respond.";
            } else {
                try {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $requestManager->createRequest($empData['empid'], $email, $reason, $new_hash);
                    $_SESSION['request_status_message'] = "Password change request submitted successfully! Your new password will be applied once the administrator confirms your request.";
                    header("Location: login.php");
                    exit();
                } catch (Exception $e) {
                    $errors[] = "Error submitting request: " . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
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
        .back, .exit { 
            text-decoration: none; 
            color: white; 
            font-weight: bold; 
            font-size: 1rem; 
            padding: 5px 10px; 
            border-radius: 5px; 
            transition: background-color 0.3s; 
        }
        .back:hover, .exit:hover { 
            background-color: #f40000; 
        }
        h1 { 
            text-align: center; 
            margin: 30px 0 20px; 
            color: #8b0000; 
            font-weight: 300; 
        }
        .request-card { 
            max-width: 500px; 
            margin: 50px auto; 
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
            border-top-left-radius: 9px; 
            border-top-right-radius: 9px;
        }
        .card-body { 
            padding: 25px; 
        }
        .form-control { 
            border-radius: 5px; 
            padding: 10px; 
        }
        .btn-primary { 
            background-color: #ffc107; 
            color: black; 
            padding: 10px 30px; 
            border-radius: 50px; 
            font-size: 1.1rem; 
            display: block; 
            width: 50%; 
            margin: 20px auto 0; 
        }
        .btn-primary:hover { 
            background-color: #e0a800; 
            color: white; transform: scale(1.02); 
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
    </style>
</head>
<body>
    <div class="header">
        <p class="title">Employee Daily Time Record</p>
        <a class="back" href="login.php">Back to Login</a>
    </div> 
    <h1>Forgot Password Request</h1>
    <div class="request-card">
        <div class="card">
            <div class="card-header">Request Password Change</div>
            <div class="card-body">
                <p>Enter your registered email and your desired new password. An administrator will review and confirm this change.</p>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul><?php foreach ($errors as $error) echo "<li>$error</li>"; ?></ul>
                    </div>
                <?php endif; ?>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="mb-3">
                        <label for="email" class="form-label">Your Registered Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="reason" class="form-label">Reason for Request</label>
                        <textarea class="form-control" id="reason" name="reason" rows="2" required><?php echo htmlspecialchars($reason); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">Desired New Password (Min 6 chars)</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Desired Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>