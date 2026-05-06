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
    $del_stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
    $del_stmt->bind_param("i", $delete_id);
    if($del_stmt->execute()){
        $_SESSION['success'] = "Order permanently deleted.";
    } else {
        $_SESSION['error'] = "Failed to delete order.";
    }
    $del_stmt->close();
    header("Location: orders.php");
    exit;
}

// 🔍 FILTERING ENGINE LOGIC
$where_clauses = [];
$params = [];
$types = "";

// 1. Status Filter
$filter_status = $_GET['status'] ?? '';
if (!empty($filter_status)) {
    $where_clauses[] = "order_status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

// 2. Search Filter (Order No, Name, Phone)
$filter_search = $_GET['search'] ?? '';
if (!empty($filter_search)) {
    $search_term = "%" . $filter_search . "%";
    $where_clauses[] = "(order_no LIKE ? OR customer_name LIKE ? OR contact_no LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss"; // 3 strings
}

// 3. Date Range Filter
$filter_from = $_GET['date_from'] ?? '';
$filter_to = $_GET['date_to'] ?? '';

if (!empty($filter_from)) {
    $where_clauses[] = "order_date >= ?";
    $params[] = $filter_from;
    $types .= "s";
}
if (!empty($filter_to)) {
    $where_clauses[] = "order_date <= ?";
    $params[] = $filter_to;
    $types .= "s";
}

// Build final query dynamically
$query = "SELECT * FROM orders";
if (count($where_clauses) > 0) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}
$query .= " ORDER BY id DESC";

// Execute secure query
$stmt = $conn->prepare($query);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - UKRBD PRO</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        .wrapper { display: flex; width: 100%; align-items: stretch; }
        .main-content { width: calc(100% - 260px); margin-left: 260px; min-height: 100vh; transition: all 0.3s; }
        .top-navbar { background: #ffffff; padding: 15px 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .table > :not(caption) > * > * { padding: 16px; border-bottom-color: #f1f1f4; vertical-align: middle; }
        .table th { font-weight: 600; color: #a1a5b7; text-transform: uppercase; font-size: 13px; letter-spacing: 0.5px; background-color: #fafafa; }

        .btn-icon { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; transition: all 0.2s; }
        .btn-icon:hover { background-color: #f1f1f4; }
        
        .filter-box { background-color: #ffffff; border-radius: 10px; border: 1px solid #e4e6ef; padding: 20px; margin-bottom: 25px; }
        .form-control, .form-select { border-radius: 6px; border: 1px solid #e4e6ef; font-size: 14px; }
        .form-control:focus, .form-select:focus { border-color: #009ef7; box-shadow: 0 0 0 0.25rem rgba(0, 158, 247, 0.1); }
    </style>
</head>
<body>

<div class="wrapper">
    
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        
        <!-- Top Navbar -->
        <div class="top-navbar">
            <h4 class="m-0 text-dark fw-bold">Order Management</h4>
            <div class="user-profile d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <div class="fw-bold text-dark" style="font-size: 14px; margin-bottom: -2px;">
                        <?= isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : 'Administrator' ?>
                    </div>
                    <div class="text-muted" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <?= isset($_SESSION['role']) ? htmlspecialchars($_SESSION['role']) : 'Staff' ?>
                    </div>
                </div>
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold fs-5 shadow-sm" style="width:42px; height:42px;">
                    <?php 
                        if(isset($_SESSION['full_name'])) { echo strtoupper(substr($_SESSION['full_name'], 0, 1)); } 
                        else { echo '<i class="fa-solid fa-user"></i>'; }
                    ?>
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

            <!-- 🔍 FILTER BOX -->
            <div class="filter-box shadow-sm">
                <form action="orders.php" method="GET" class="row g-3 align-items-end">
                    
                    <div class="col-md-3">
                        <label class="form-label fw-semibold text-muted mb-1" style="font-size: 13px;">Search Order</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Order ID, Name, Phone..." value="<?= htmlspecialchars($filter_search) ?>">
                        </div>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold text-muted mb-1" style="font-size: 13px;">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="Pending" <?= ($filter_status == 'Pending') ? 'selected' : '' ?>>Pending</option>
                            <option value="Confirmed" <?= ($filter_status == 'Confirmed') ? 'selected' : '' ?>>Confirmed</option>
                            <option value="Delivered" <?= ($filter_status == 'Delivered') ? 'selected' : '' ?>>Delivered</option>
                            <option value="Returned" <?= ($filter_status == 'Returned') ? 'selected' : '' ?>>Returned</option>
                            <option value="Cancelled" <?= ($filter_status == 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-semibold text-muted mb-1" style="font-size: 13px;">Date From</label>
                        <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($filter_from) ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label fw-semibold text-muted mb-1" style="font-size: 13px;">Date To</label>
                        <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($filter_to) ?>">
                    </div>

                    <div class="col-md-3">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-dark w-100 fw-semibold"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                            <?php if(!empty($_GET)): ?>
                                <a href="orders.php" class="btn btn-light border fw-semibold"><i class="fa-solid fa-rotate-right"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>

            <!-- 📋 ORDERS TABLE -->
            <div class="card">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark m-0">
                        <i class="fa-solid fa-list-check text-primary me-2"></i> All Orders 
                        <span class="badge bg-light text-dark border ms-2 rounded-pill"><?= $result->num_rows ?></span>
                    </h5>
                    <div class="d-flex gap-2">
                        <a href="export_orders.php" class="btn btn-success fw-semibold btn-sm px-3 py-2">
                            <i class="fa-solid fa-file-csv me-1"></i> Export CSV
                        </a>
                        <a href="add_order.php" class="btn btn-primary fw-semibold btn-sm px-3 py-2">
                            <i class="fa-solid fa-plus me-1"></i> Create Order
                        </a>
                    </div>
                </div>
                
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th style="padding-left: 24px;">Order Info</th>
                                    <th>Customer</th>
                                    <th>Status</th>
                                    <th>Revenue</th>
                                    <th>Profit/Loss</th>
                                    <th class="text-end" style="padding-right: 24px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if($result && $result->num_rows > 0):
                                    while($row = $result->fetch_assoc()):
                                        
                                        // Status Styling
                                        $status = $row['order_status'];
                                        $s_class = "secondary";
                                        if($status == 'Pending') $s_class = "warning";
                                        if($status == 'Confirmed') $s_class = "primary";
                                        if($status == 'Delivered') $s_class = "success";
                                        if($status == 'Returned' || $status == 'Cancelled') $s_class = "danger";

                                        // Profit Styling
                                        $profit = floatval($row['net_profit']);
                                        $p_class = ($profit >= 0) ? "text-success" : "text-danger";
                                ?>
                                <tr>
                                    <td style="padding-left: 24px;">
                                        <div class="fw-bold text-dark">#<?= htmlspecialchars($row['order_no']) ?></div>
                                        <div class="text-muted" style="font-size: 12px;"><i class="fa-regular fa-calendar me-1"></i> <?= date('d M Y', strtotime($row['order_date'])) ?></div>
                                    </td>
                                    
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($row['customer_name']) ?: 'Unknown' ?></div>
                                        <div class="text-muted" style="font-size: 12px;"><i class="fa-solid fa-phone me-1"></i> <?= htmlspecialchars($row['contact_no']) ?: 'N/A' ?></div>
                                    </td>
                                    
                                    <td>
                                        <span class="badge bg-<?= $s_class ?> bg-opacity-10 text-<?= $s_class ?> border border-<?= $s_class ?> border-opacity-25 px-2 py-1">
                                            <?= $status ?>
                                        </span>
                                    </td>
                                    
                                    <td>
                                        <div class="fw-bold text-dark">৳ <?= number_format($row['total_selling'], 2) ?></div>
                                    </td>

                                    <td>
                                        <div class="fw-bold <?= $p_class ?>">৳ <?= number_format($profit, 2) ?></div>
                                    </td>
                                    
                                    <td class="text-end" style="padding-right: 24px;">
                                        <a href="print_invoice.php?id=<?= $row['id'] ?>" target="_blank" class="btn-icon text-success" title="Print Invoice">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                        <a href="edit_order.php?id=<?= $row['id'] ?>" class="btn-icon text-primary" title="Edit Order">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'Admin'): ?>
                                        <a href="orders.php?delete=<?= $row['id'] ?>" class="btn-icon text-danger" title="Delete Order" onclick="return confirm('Delete this order permanently?');">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="text-muted mb-2"><i class="fa-solid fa-box-open fs-1"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">No orders found</h6>
                                        <p class="text-muted mb-0" style="font-size: 14px;">Try adjusting your search filters.</p>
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