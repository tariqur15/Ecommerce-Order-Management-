<?php
session_start();
include "db.php"; // Adjust path if necessary

// 🔒 Login protection
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Directory - UKRBD PRO</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Base Reset & Google Fonts */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f4f7f6;
            overflow-x: hidden;
        }

        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
        }

        /* ---------------- Main Content Styling ---------------- */
        .main-content {
            width: calc(100% - 260px);
            margin-left: 260px;
            min-height: 100vh;
            transition: all 0.3s;
        }

        .top-navbar {
            background: #ffffff;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: #3f4254;
        }

        /* ---------------- Table & Card Styling ---------------- */
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }

        .table > :not(caption) > * > * {
            padding: 16px;
            border-bottom-color: #f1f1f4;
            vertical-align: middle;
        }

        .table th {
            font-weight: 600;
            color: #a1a5b7;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
            background-color: #fafafa;
        }

        .customer-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 18px;
        }

        .customer-name {
            font-weight: 600;
            color: #181c32;
            margin-bottom: 2px;
            font-size: 15px;
        }

        .customer-phone {
            font-size: 13px;
            color: #a1a5b7;
        }

        .btn-icon {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: all 0.2s;
        }
        
        .btn-icon:hover {
            background-color: #f1f1f4;
        }
    </style>
</head>
<body>

<div class="wrapper">
    
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        
        <div class="top-navbar">
            <h4 class="m-0 text-dark fw-bold">Customer Directory</h4>
            <div class="user-profile">
                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>
        </div>

        <div class="container-fluid px-4 mb-5">

            <div class="card">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark m-0"><i class="fa-solid fa-users text-primary me-2"></i> All Customers</h5>
                    <button class="btn btn-light fw-semibold btn-sm border px-3 py-2">
                        <i class="fa-solid fa-download me-1"></i> Export CSV
                    </button>
                </div>
                
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th style="padding-left: 24px;">Customer Info</th>
                                    <th>Total Orders</th>
                                    <th>Total Spent</th>
                                    <th>Last Order Date</th>
                                    <th class="text-end" style="padding-right: 24px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                /* * 🧠 THE SMART QUERY:
                                 * This scans the orders table, groups orders by phone number, 
                                 * counts how many orders they've made, and adds up their total spend.
                                 */
                                $sql = "
                                    SELECT 
                                        customer_name, 
                                        contact_no, 
                                        COUNT(id) AS total_orders, 
                                        SUM(total_selling) AS lifetime_value, 
                                        MAX(order_date) AS last_order_date 
                                    FROM orders 
                                    WHERE customer_name IS NOT NULL AND customer_name != '' 
                                    GROUP BY contact_no, customer_name 
                                    ORDER BY last_order_date DESC
                                ";
                                
                                $res = $conn->query($sql);
                                
                                if($res && $res->num_rows > 0):
                                    // Array of colors for dynamic avatars
                                    $colors = ['bg-primary', 'bg-success', 'bg-info', 'bg-warning', 'bg-danger'];
                                    $colorIndex = 0;

                                    while($row = $res->fetch_assoc()):
                                        // Get the first letter of their name for the avatar
                                        $initial = strtoupper(substr($row['customer_name'], 0, 1));
                                        
                                        // Assign a color
                                        $avatarClass = $colors[$colorIndex % count($colors)];
                                        $colorIndex++;
                                ?>
                                <tr>
                                    <td style="padding-left: 24px;">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="customer-avatar text-white <?= $avatarClass ?>">
                                                <?= $initial ?>
                                            </div>
                                            <div>
                                                <div class="customer-name"><?= htmlspecialchars($row['customer_name']) ?></div>
                                                <div class="customer-phone">
                                                    <i class="fa-solid fa-phone me-1"></i> <?= htmlspecialchars($row['contact_no']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td>
                                        <span class="badge bg-secondary bg-opacity-10 text-dark border px-2 py-1">
                                            <?= $row['total_orders'] ?> Order(s)
                                        </span>
                                    </td>
                                    
                                    <td>
                                        <div class="text-success fw-bold">৳ <?= number_format($row['lifetime_value'], 2) ?></div>
                                    </td>
                                    
                                    <td>
                                        <div class="text-muted">
                                            <?= date('d M Y', strtotime($row['last_order_date'])) ?>
                                        </div>
                                    </td>
                                    
                                    <td class="text-end" style="padding-right: 24px;">
                                        <a href="orders.php?search=<?= urlencode($row['contact_no']) ?>" class="btn-icon text-primary bg-primary bg-opacity-10" title="View Customer Orders">
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile; 
                                else:
                                ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="text-muted mb-2"><i class="fa-solid fa-users-slash fs-1"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">No customers yet</h6>
                                        <p class="text-muted fs-7 mb-3">Your customer list will build automatically as you add orders.</p>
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