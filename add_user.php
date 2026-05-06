<?php
session_start();
include "db.php"; 

// 🔒 Login protection
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

// 💾 HANDLE FORM SUBMISSION
if(isset($_POST['create_user'])){
    $full_name = trim($_POST['full_name']);
    $username  = trim($_POST['username']);
    $password  = $_POST['password'];
    $role      = $_POST['role'];
    $status    = $_POST['status'];

    // Basic validation
    if(empty($full_name) || empty($username) || empty($password)){
        $_SESSION['error'] = "All fields are required.";
    } else {
        // Check if username already exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_stmt->bind_param("s", $username);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if($check_stmt->num_rows > 0){
            $_SESSION['error'] = "Username already exists. Please choose another.";
        } else {
            // 🔐 Securely hash the password before saving
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $insert_stmt = $conn->prepare("INSERT INTO users (full_name, username, password, role, status) VALUES (?, ?, ?, ?, ?)");
            if($insert_stmt){
                $insert_stmt->bind_param("sssss", $full_name, $username, $hashed_password, $role, $status);
                if($insert_stmt->execute()){
                    $_SESSION['success'] = "New user account created successfully!";
                    // Redirect to clear form resubmission
                    header("Location: add_user.php");
                    exit;
                } else {
                    $_SESSION['error'] = "Failed to create user. System error.";
                }
                $insert_stmt->close();
            }
        }
        $check_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create User - UKRBD PRO</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        .wrapper { display: flex; width: 100%; align-items: stretch; }
        .main-content { width: calc(100% - 260px); margin-left: 260px; min-height: 100vh; transition: all 0.3s; }
        
        .top-navbar { background: #ffffff; padding: 15px 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .user-profile { display: flex; align-items: center; gap: 10px; font-weight: 600; color: #3f4254; }

        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .form-label { font-weight: 600; color: #3f4254; font-size: 14px; margin-bottom: 6px; }
        .form-control, .form-select { padding: 12px 15px; border-radius: 8px; border: 1px solid #e4e6ef; background-color: #f9f9f9; transition: all 0.2s ease; }
        .form-control:focus, .form-select:focus { background-color: #ffffff; border-color: #009ef7; box-shadow: 0 0 0 0.25rem rgba(0, 158, 247, 0.1); }
        .input-group-text { background-color: #f1f1f4; border: 1px solid #e4e6ef; border-right: none; color: #a1a5b7; }
        .form-control.with-icon { border-left: none; }
        .section-title { font-size: 16px; font-weight: 700; color: #181c32; margin-bottom: 20px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f1f1f4; padding-bottom: 10px;}
    </style>
</head>
<body>

<div class="wrapper">
    
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        
        <div class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <h4 class="m-0 text-dark fw-bold">User Management</h4>
            </div>
            <div class="user-profile">
                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
            </div>
        </div>

        <div class="container-fluid px-4 mb-5">
            
            <!-- Alert Messages -->
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert" style="max-width: 800px;">
                    <i class="fa-solid fa-circle-check me-2"></i> <?= $_SESSION['success']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php unset($_SESSION['success']); endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert" style="max-width: 800px;">
                    <i class="fa-solid fa-circle-exclamation me-2"></i> <?= $_SESSION['error']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php unset($_SESSION['error']); endif; ?>

            <div class="card" style="max-width: 800px;">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold text-dark"><i class="fa-solid fa-user-plus text-primary me-2"></i> Create New Staff Account</h5>
                    <p class="text-muted" style="font-size: 13px;">Add a new user to grant them access to the dashboard.</p>
                </div>
                
                <div class="card-body p-4">
                    <form action="add_user.php" method="POST">
                        
                        <div class="row g-4 mb-4">
                            <!-- Full Name -->
                            <div class="col-md-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-regular fa-id-card"></i></span>
                                    <input name="full_name" type="text" class="form-control with-icon" placeholder="e.g. John Doe" required>
                                </div>
                            </div>
                            
                            <!-- Username / Email -->
                            <div class="col-md-6">
                                <label class="form-label">Username / Login ID <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-at"></i></span>
                                    <input name="username" type="text" class="form-control with-icon" placeholder="admin@example.com" required>
                                </div>
                            </div>

                            <!-- Password -->
                            <div class="col-md-6">
                                <label class="form-label">Temporary Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                                    <input name="password" type="password" id="passwordField" class="form-control with-icon border-end-0" placeholder="••••••••" required>
                                    <span class="input-group-text bg-white border-start-0" style="cursor: pointer;" onclick="togglePassword()">
                                        <i class="fa-regular fa-eye text-primary" id="eyeIcon"></i>
                                    </span>
                                </div>
                                <div class="form-text text-muted" style="font-size: 11px;">They will use this password to log in.</div>
                            </div>
                            
                            <div class="col-md-6 d-none d-md-block"></div> <!-- Spacer -->

                            <!-- Role -->
                            <div class="col-md-6">
                                <label class="form-label">System Role</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-shield-halved"></i></span>
                                    <select name="role" class="form-select with-icon text-dark fw-semibold">
                                        <option value="Admin">Super Admin (Full Access)</option>
                                        <option value="Manager" selected>Manager (Can Add/Edit Orders)</option>
                                        <option value="Staff">Staff (View Only)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="col-md-6">
                                <label class="form-label">Account Status</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-toggle-on"></i></span>
                                    <select name="status" class="form-select with-icon text-success fw-bold">
                                        <option value="Active" selected>Active</option>
                                        <option value="Suspended" class="text-danger">Suspended</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                            <button type="submit" name="create_user" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-user-check me-2"></i> Create Account
                            </button>
                        </div>

                    </form>
                </div>
            </div>

        </div> 
    </div> 

</div> 

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Simple script to toggle password visibility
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