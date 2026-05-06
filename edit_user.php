<?php
session_start();
include "db.php"; 

// 🔒 Login protection
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

// 🛡️ Ensure an ID was passed in the URL
if(!isset($_GET['id']) || empty($_GET['id'])){
    $_SESSION['error'] = "No user ID specified.";
    header("Location: users.php");
    exit;
}

$edit_id = intval($_GET['id']);

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $edit_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();

if(!$user_data){
    $_SESSION['error'] = "User not found.";
    header("Location: users.php");
    exit;
}
$stmt->close();

// 💾 HANDLE FORM SUBMISSION
if(isset($_POST['update_user'])){
    $full_name = trim($_POST['full_name']);
    $username  = trim($_POST['username']);
    $role      = $_POST['role'];
    $status    = $_POST['status'];
    $password  = $_POST['password']; // Might be empty

    if(empty($full_name) || empty($username)){
        $error = "Full Name and Username are required.";
    } else {
        // Check if the NEW username is already taken by a DIFFERENT user
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check_stmt->bind_param("si", $username, $edit_id);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if($check_stmt->num_rows > 0){
            $error = "That username is already taken by another account.";
        } else {
            // Update Logic
            if(!empty($password)){
                // They typed a new password, so we hash it and update everything
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET full_name=?, username=?, password=?, role=?, status=? WHERE id=?");
                $update_stmt->bind_param("sssssi", $full_name, $username, $hashed_password, $role, $status, $edit_id);
            } else {
                // Password box was empty, so we keep the old password and update the rest
                $update_stmt = $conn->prepare("UPDATE users SET full_name=?, username=?, role=?, status=? WHERE id=?");
                $update_stmt->bind_param("ssssi", $full_name, $username, $role, $status, $edit_id);
            }

            if($update_stmt->execute()){
                $_SESSION['success'] = "User account updated successfully!";
                header("Location: users.php");
                exit;
            } else {
                $error = "Failed to update user. System error.";
            }
            $update_stmt->close();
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
    <title>Edit User - UKRBD PRO</title>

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
    </style>
</head>
<body>

<div class="wrapper">
    
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        
        <div class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <a href="users.php" class="btn btn-light btn-sm fw-semibold border">
                    <i class="fa-solid fa-arrow-left"></i> Back to Users
                </a>
                <h4 class="m-0 text-dark fw-bold">Edit User</h4>
            </div>
            <div class="user-profile">
                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                    <i class="fa-solid fa-user-pen"></i>
                </div>
            </div>
        </div>

        <div class="container-fluid px-4 mb-5">
            
            <!-- Alert Messages for this page -->
            <?php if(isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert" style="max-width: 800px;">
                    <i class="fa-solid fa-circle-exclamation me-2"></i> <?= $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Warning if editing self -->
            <?php if(isset($_SESSION['user']) && $user_data['username'] === $_SESSION['user']): ?>
                <div class="alert alert-warning border-0 shadow-sm mb-4" role="alert" style="max-width: 800px;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> <strong>Note:</strong> You are editing your own account. If you change your username or password, you may need to log in again.
                </div>
            <?php endif; ?>

            <div class="card" style="max-width: 800px;">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold text-dark"><i class="fa-solid fa-user-pen text-primary me-2"></i> Update Account Details</h5>
                </div>
                
                <div class="card-body p-4">
                    <form action="" method="POST">
                        
                        <div class="row g-4 mb-4">
                            <!-- Full Name -->
                            <div class="col-md-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-regular fa-id-card"></i></span>
                                    <input name="full_name" type="text" class="form-control with-icon" value="<?= htmlspecialchars($user_data['full_name']) ?>" required>
                                </div>
                            </div>
                            
                            <!-- Username / Email -->
                            <div class="col-md-6">
                                <label class="form-label">Username / Login ID <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-at"></i></span>
                                    <input name="username" type="text" class="form-control with-icon" value="<?= htmlspecialchars($user_data['username']) ?>" required>
                                </div>
                            </div>

                            <!-- Role -->
                            <div class="col-md-6">
                                <label class="form-label">System Role</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-shield-halved"></i></span>
                                    <select name="role" class="form-select with-icon text-dark fw-semibold">
                                        <option value="Admin" <?= ($user_data['role'] == 'Admin') ? 'selected' : '' ?>>Super Admin (Full Access)</option>
                                        <option value="Manager" <?= ($user_data['role'] == 'Manager') ? 'selected' : '' ?>>Manager (Can Add/Edit Orders)</option>
                                        <option value="Staff" <?= ($user_data['role'] == 'Staff') ? 'selected' : '' ?>>Staff (View Only)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="col-md-6">
                                <label class="form-label">Account Status</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-toggle-on"></i></span>
                                    <select name="status" class="form-select with-icon fw-bold <?= ($user_data['status'] == 'Active') ? 'text-success' : 'text-danger' ?>">
                                        <option value="Active" class="text-success" <?= ($user_data['status'] == 'Active') ? 'selected' : '' ?>>Active</option>
                                        <option value="Suspended" class="text-danger" <?= ($user_data['status'] == 'Suspended') ? 'selected' : '' ?>>Suspended</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Divider for Password Reset -->
                            <div class="col-12 mt-5">
                                <hr class="text-muted m-0" style="opacity: 0.15;">
                            </div>

                            <!-- Password -->
                            <div class="col-md-6 mt-4">
                                <label class="form-label text-danger">Reset Password</label>
                                <div class="input-group">
                                    <span class="input-group-text border-danger bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-lock"></i></span>
                                    <input name="password" type="password" id="passwordField" class="form-control border-danger border-end-0 with-icon" placeholder="Leave blank to keep current">
                                    <span class="input-group-text bg-white border-danger border-start-0" style="cursor: pointer;" onclick="togglePassword()">
                                        <i class="fa-regular fa-eye text-danger" id="eyeIcon"></i>
                                    </span>
                                </div>
                                <div class="form-text text-muted" style="font-size: 11px;">Only type here if you want to change their password.</div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <a href="users.php" class="btn btn-light px-4 py-2 fw-semibold border">Cancel</a>
                            <button type="submit" name="update_user" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-2"></i> Save Changes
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