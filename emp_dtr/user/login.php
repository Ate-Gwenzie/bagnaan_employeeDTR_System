<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
}
require_once '../classes/database.php';
require_once '../classes/admin.php';
require_once '../classes/employee.php';

$errors = [];
$email = $_POST["email"] ?? "";
$password = $_POST["password"] ?? "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim(htmlspecialchars($_POST["email"] ?? ""));
    $password = trim(htmlspecialchars($_POST["password"] ?? ""));

    if (empty($email) || empty($password)) {
        $errors[] = "Email and password are required.";
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT * FROM admin WHERE email_ad = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($password, $admin['pass_ad'])) {
            $_SESSION['admin_id'] = $admin['adid'];
            $_SESSION['admin_name'] = $admin['fname_ad'] . ' ' . $admin['lname_ad'];
            header("Location: ../adminPage/adminMain.php");
            exit();
        }

        $stmt = $conn->prepare("SELECT * FROM employee WHERE email_emp = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($employee && password_verify($password, $employee['pass_emp'])) {
            $_SESSION['employee_id'] = $employee['empid'];
            $_SESSION['employee_name'] = $employee['fname_emp'] . ' ' . $employee['lname_emp'];
            header("Location: ../employeePage/mainpage.php");
            exit();
        }

        $errors[] = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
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

        .logout:hover, .back:hover, .exit:hover {
            background-color: #f40000; 
        }

        h1 {
            text-align: center;
            margin: 30px 0 20px;
            color: #8b0000;
            font-weight: 300;
        }

        .login-card {
            max-width: 400px;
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

        .btn-warning {
            background-color: #ffc107;
            color: black;
            padding: 10px 30px;
            border-radius: 50px;
            font-size: 1.1rem;
            display: block;
            width: 100%; 
            margin: 20px auto 10px;
        }

        .btn-warning:hover {
            background-color: #e0a800;
            color: white;
            transform: scale(1.02);
        }

        .forgot-link {
            display: block;
            text-align: center;
            color: #8b0000;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s;
        }
        .forgot-link:hover {
            color: #f40000;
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
        }.forgotPass{
            text-decoration: none;
            color:black;
        }
    </style>
</head>
<body>
<div class="header">
    <p class="title">Employee Daily Time Record</p>
    <a class="exit" href="logout.php">Exit</a>
</div> 
 <h1>Login</h1>
<div class="login-card">
    <div class="card">
        <div class="card-header">Login Details</div>
        <div class="card-body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['request_status_message'])): ?>
                <div class="alert alert-info" id="success-alert">
                    <?php echo htmlspecialchars($_SESSION['request_status_message']); ?>
                </div>
                <?php unset($_SESSION['request_status_message']); ?>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-warning">Login</button>
            </form>
            <a class="forgotPass" href="changePassRequest.php" class="forgot-link">Forgot Password?</a>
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