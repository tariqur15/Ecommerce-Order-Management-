<?php
session_start();
include "db.php"; 

// If user is already logged in, send them straight to the dashboard
if(isset($_SESSION['user'])){
    header("Location: index.php");
    exit;
}

// 🛡️ EMERGENCY LOCKOUT PREVENTION
// If the users table is completely empty, auto-create a default Admin account
$check_empty = $conn->query("SELECT id FROM users LIMIT 1");
if($check_empty && $check_empty->num_rows == 0){
    $default_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO users (full_name, username, password, role, status) VALUES ('Master Admin', 'admin', '$default_hash', 'Admin', 'Active')");
    $emergency_msg = "Database was empty. A default account was created:<br><b>User:</b> admin<br><b>Pass:</b> admin123";
}

// 💾 HANDLE LOGIN SUBMISSION
if(isset($_POST['login'])){
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if(empty($username) || empty($password)){
        $error = "Please enter both username and password.";
    } else {
        // Query the database for this username
        $stmt = $conn->prepare("SELECT id, full_name, username, password, role, status FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0){
            $user_data = $result->fetch_assoc();

            // Check if the account is suspended
            if($user_data['status'] !== 'Active'){
                $error = "This account has been suspended. Please contact management.";
            } else {
                // Verify the hashed password
                if(password_verify($password, $user_data['password'])){
                    
                    // Success! Set session variables
                    $_SESSION['user_id']   = $user_data['id'];
                    $_SESSION['user']      = $user_data['username'];
                    $_SESSION['role']      = $user_data['role'];
                    $_SESSION['full_name'] = $user_data['full_name'];

                    // Send them to the dashboard
                    header("Location: index.php");
                    exit;
                    
                } else {
                    $error = "Invalid password. Please try again.";
                }
            }
        } else {
            $error = "Invalid username. Account does not exist.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - UKRBD.COM</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f4f7f6; height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; }
        
        .login-card { max-width: 420px; width: 100%; border: none; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); padding: 40px; background: #fff; margin: 20px; }
        
        .form-control { padding: 12px 15px; border-radius: 8px; border: 1px solid #e4e6ef; background-color: #f9f9f9; transition: all 0.2s ease; }
        .form-control:focus { background-color: #ffffff; border-color: #009ef7; box-shadow: 0 0 0 0.25rem rgba(0, 158, 247, 0.1); }
        .input-group-text { background-color: #f1f1f4; border: 1px solid #e4e6ef; border-right: none; color: #a1a5b7; }
        .form-control.with-icon { border-left: none; }
        
        .brand-logo { width: 65px; height: 65px; background: #009ef7; color: white; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 30px; margin: 0 auto 20px auto; box-shadow: 0 5px 15px rgba(0, 158, 247, 0.3); }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="text-center mb-4">
            <div class="brand-logo"><i class="fa-solid fa-cube"></i></div>
            <h4 class="fw-bold text-dark m-0">UKRBD.COM</h4>
            <p class="text-muted" style="font-size: 14px;">Sign in to your dashboard</p>
        </div>

        <?php if(isset($emergency_msg)): ?>
            <div class="alert alert-info border-0 shadow-sm py-2 px-3 mb-4" style="font-size: 14px;">
                <i class="fa-solid fa-circle-info me-1"></i> <?= $emergency_msg ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm py-2 px-3 mb-4" style="font-size: 14px;">
                <i class="fa-solid fa-circle-exclamation me-1"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label fw-semibold text-dark" style="font-size: 14px;">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                    <input type="text" name="username" class="form-control with-icon" placeholder="e.g. admin" required autofocus>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label fw-semibold text-dark" style="font-size: 14px;">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password" id="passwordField" class="form-control with-icon border-end-0" placeholder="••••••••" required>
                    <span class="input-group-text bg-white border-start-0" style="cursor: pointer;" onclick="togglePassword()">
                        <i class="fa-regular fa-eye text-primary" id="eyeIcon"></i>
                    </span>
                </div>
            </div>
            
            <button type="submit" name="login" class="btn btn-primary w-100 fw-bold py-2 fs-6">
                <i class="fa-solid fa-right-to-bracket me-2"></i> Log In
            </button>
        </form>
    </div>

    <script>
    // Script to toggle password visibility
    function togglePassword() {
        const passwordField = document.getElementById("passwordField");
        const eyeIcon = document.getElementById("eyeIcon");
        
        if (passwordField.type === "password") {
            passwordField.type = "text";
            eyeIcon.classList.remove("fa-eye");
            eyeIcon.classList.add("fa-eye-slash");
        } else {
            passwordField.type = "password";
            eyeIcon.classList.remove("fa-eye-slash");
            eyeIcon.classList.add("fa-eye");
        }
    }
    </script>
    
</body>
</html>