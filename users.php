<?php
session_start();
include "db.php"; 

// 🔒 Login protection
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

// 🗑️ Handle Delete Request
if(isset($_GET['delete'])){
    $delete_id = intval($_GET['delete']);
    
    // Fetch the username of the account being deleted to prevent self-deletion
    $check_stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
    $check_stmt->bind_param("i", $delete_id);
    $check_stmt->execute();
    $res = $check_stmt->get_result();
    $user_to_delete = $res->fetch_assoc();
    $check_stmt->close();
    
    // Check if the username being deleted matches the currently logged-in user
    if($user_to_delete && isset($_SESSION['user']) && $user_to_delete['username'] === $_SESSION['user']){
        $_SESSION['error'] = "You cannot delete your own account while logged in.";
    } else {
        $del_stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $del_stmt->bind_param("i", $delete_id);
        if($del_stmt->execute()){
            $_SESSION['success'] = "User account permanently deleted.";
        } else {
            $_SESSION['error'] = "Failed to delete user.";
        }
        $del_stmt->close();
    }
    header("Location: users.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - UKRBD PRO</title>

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
        .table > :not(caption) > * > * { padding: 16px; border-bottom-color: #f1f1f4; vertical-align: middle; }
        .table th { font-weight: 600; color: #a1a5b7; text-transform: uppercase; font-size: 13px; letter-spacing: 0.5px; background-color: #fafafa; }

        .user-name { font-weight: 600; color: #181c32; margin-bottom: 2px; font-size: 15px; }
        .user-email { font-size: 13px; color: #7e8299; }
        
        .btn-icon { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; transition: all 0.2s; }
        .btn-icon:hover { background-color: #f1f1f4; }
    </style>
</head>
<body>

<div class="wrapper">
    
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        
        <div class="top-navbar">
            <h4 class="m-0 text-dark fw-bold">User Administration</h4>
            <div class="user-profile">
                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
            </div>
        </div>

        <div class="container-fluid px-4 mb-5">
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i> <?= $_SESSION['success']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php unset($_SESSION['success']); endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="fa-solid fa-circle-exclamation me-2"></i> <?= $_SESSION['error']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php unset($_SESSION['error']); endif; ?>

            <div class="card">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark m-0"><i class="fa-solid fa-users-gear text-primary me-2"></i> All System Users</h5>
                    <a href="add_user.php" class="btn btn-primary fw-semibold btn-sm px-3 py-2">
                        <i class="fa-solid fa-plus me-1"></i> Add New User
                    </a>
                </div>
                
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th style="padding-left: 24px;">User Profile</th>
                                    <th>Role / Access Level</th>
                                    <th>Status</th>
                                    <th>Added On</th>
                                    <th class="text-end" style="padding-right: 24px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $res = $conn->query("SELECT * FROM users ORDER BY id ASC");
                                
                                if($res && $res->num_rows > 0):
                                    while($row = $res->fetch_assoc()):
                                        
                                        // Role Badge
                                        $role = $row['role'];
                                        $roleClass = "bg-secondary";
                                        if($role == 'Admin') $roleClass = "bg-danger";
                                        if($role == 'Manager') $roleClass = "bg-primary";
                                        if($role == 'Staff') $roleClass = "bg-info";

                                        // Status Badge
                                        $status = $row['status'];
                                        $statusClass = ($status == 'Active') ? "text-success bg-success" : "text-warning bg-warning";
                                ?>
                                <tr>
                                    <td style="padding-left: 24px;">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="bg-light rounded-circle d-flex justify-content-center align-items-center text-primary fw-bold" style="width: 40px; height: 40px; font-size: 18px;">
                                                <?= strtoupper(substr($row['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="user-name"><?= htmlspecialchars($row['full_name']) ?></div>
                                                <div class="user-email"><i class="fa-solid fa-at text-muted me-1" style="font-size:10px;"></i><?= htmlspecialchars($row['username']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td>
                                        <span class="badge <?= $roleClass ?> bg-opacity-10 text-<?= str_replace('bg-', '', $roleClass) ?> border border-<?= str_replace('bg-', '', $roleClass) ?> border-opacity-25 px-2 py-1">
                                            <i class="fa-solid fa-shield-halved me-1"></i> <?= $role ?>
                                        </span>
                                    </td>
                                    
                                    <td>
                                        <span class="badge <?= $statusClass ?> bg-opacity-10 border border-opacity-25 px-2 py-1">
                                            <?= $status ?>
                                        </span>
                                    </td>
                                    
                                    <td>
                                        <div class="text-muted" style="font-size: 13px;">
                                            <i class="fa-regular fa-calendar-days me-1"></i> <?= date('d M Y', strtotime($row['created_at'])) ?>
                                        </div>
                                    </td>
                                    
                                    <td class="text-end" style="padding-right: 24px;">
                                        <a href="edit_user.php?id=<?= $row['id'] ?>" class="btn-icon text-primary" title="Edit User">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        
                                        <?php 
                                        // Fixed: Safely compare the logged in user with the row username
                                        $is_current_user = (isset($_SESSION['user']) && $row['username'] === $_SESSION['user']);
                                        if(!$is_current_user): 
                                        ?>
                                        <a href="users.php?delete=<?= $row['id'] ?>" class="btn-icon text-danger" title="Delete User" onclick="return confirm('Are you sure you want to permanently delete this user? They will immediately lose access to the system.');">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="text-muted mb-2"><i class="fa-solid fa-users fs-1"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">No users found</h6>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div> 
    </div> 

</div> 

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>