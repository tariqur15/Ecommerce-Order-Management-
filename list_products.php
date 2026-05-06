<?php
session_start();
include "db.php"; 

// 🔒 Login protection
if(!isset($_SESSION['user'])){
    header("Location:login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Inventory - UKRBD PRO</title>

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
            margin-left: 260px; /* Makes room for the fixed sidebar */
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

        .product-img {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 8px;
            background-color: #f1f1f4;
            border: 1px solid #e4e6ef;
        }

        .product-name {
            font-weight: 600;
            color: #181c32;
            margin-bottom: 2px;
            font-size: 15px;
        }

        .product-category {
            font-size: 12px;
            color: #a1a5b7;
        }

        /* Action Buttons */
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
            <h4 class="m-0 text-dark fw-bold">Inventory Management</h4>
            <div class="user-profile">
                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>
        </div>

        <div class="container-fluid px-4 mb-5">
            
            <?php 
            // Display success message from session if it exists (e.g. redirected from add_product.php)
            if(isset($_SESSION['success'])): 
            ?>
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i> <?= $_SESSION['success']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php 
                unset($_SESSION['success']); // clear it so it doesn't show again
            endif; 
            ?>

            <div class="card">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark m-0"><i class="fa-solid fa-boxes-stacked text-primary me-2"></i> All Products</h5>
                    <a href="add_product.php" class="btn btn-primary fw-semibold btn-sm px-3 py-2">
                        <i class="fa-solid fa-plus me-1"></i> Add New Product
                    </a>
                </div>
                
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th style="padding-left: 24px; width: 80px;">Image</th>
                                    <th>Product Details</th>
                                    <th>Pricing</th>
                                    <th>Stock Status</th>
                                    <th class="text-end" style="padding-right: 24px;">Actions</th>
                                </tr>
                            </thead>
                                        <tbody>
                <?php
                $res = $conn->query("SELECT * FROM products ORDER BY id DESC");
                
                if($res && $res->num_rows > 0):
                    while($row = $res->fetch_assoc()):
                        
                        $imagePath = !empty($row['image']) ? 'uploads/products/' . htmlspecialchars($row['image']) : 'https://placehold.co/100x100?text=No+Img';
                        
                        // Stock Badge Logic
                        $stock = intval($row['stock']);
                        if($stock > 10) {
                            $stockBadge = "<span class='badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1'>In Stock ($stock)</span>";
                        } elseif ($stock > 0) {
                            $stockBadge = "<span class='badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1'>Low Stock ($stock)</span>";
                        } else {
                            $stockBadge = "<span class='badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1'>Out of Stock</span>";
                        }

                        // ⚡ NEW: Status Badge Logic
                        $status = isset($row['status']) ? $row['status'] : 'Published';
                        if($status == 'Published'){
                            $statusBadge = "<span class='badge bg-primary bg-opacity-10 text-primary px-2 py-1'><i class='fa-solid fa-globe me-1'></i> Published</span>";
                            $toggleIcon = "fa-eye-slash"; // Icon suggests "Click to hide"
                            $toggleColor = "text-secondary";
                        } else {
                            $statusBadge = "<span class='badge bg-secondary bg-opacity-10 text-secondary px-2 py-1'><i class='fa-solid fa-file-lines me-1'></i> Draft</span>";
                            $toggleIcon = "fa-eye"; // Icon suggests "Click to show"
                            $toggleColor = "text-success";
                        }
                ?>
                <tr>
                    <td style="padding-left: 24px;">
                        <img src="<?= $imagePath ?>" alt="Product" class="product-img">
                    </td>
                    
                    <td>
                        <div class="product-name"><?= htmlspecialchars($row['product_name']) ?></div>
                        <div class="product-category">
                            <i class="fa-solid fa-barcode me-1"></i> <?= htmlspecialchars($row['sku']) ?: 'N/A' ?> &bull; 
                            <i class="fa-solid fa-tag me-1"></i> <?= htmlspecialchars($row['category']) ?: 'Uncategorized' ?>
                        </div>
                        <div class="mt-1"><?= $statusBadge ?></div>
                    </td>
                    
                    <td>
                        <div class="text-dark fw-bold">৳ <?= number_format($row['selling_price'], 2) ?></div>
                        <div class="text-muted" style="font-size: 12px;">Cost: ৳ <?= number_format($row['cost_price'], 2) ?></div>
                    </td>
                    
                    <td>
                        <?= $stockBadge ?>
                    </td>
                    
                    <td class="text-end" style="padding-right: 24px;">
                        
                        <a href="toggle_product.php?id=<?= $row['id'] ?>" class="btn-icon <?= $toggleColor ?>" title="Change Status">
                            <i class="fa-solid <?= $toggleIcon ?>"></i>
                        </a>

                        <a href="edit_product.php?id=<?= $row['id'] ?>" class="btn-icon text-primary" title="Edit Product">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>

                        <a href="delete_product.php?id=<?= $row['id'] ?>" class="btn-icon text-danger" title="Delete Product" onclick="return confirm('Are you sure you want to delete this product? This cannot be undone.');">
                            <i class="fa-solid fa-trash-can"></i>
                        </a>

                    </td>
                </tr>
                <?php 
                    endwhile; 
                else:
                ?>
                <tr>
                    <td colspan="5" class="text-center py-5">
                        <div class="text-muted mb-2"><i class="fa-solid fa-box-open fs-1"></i></div>
                        <h6 class="fw-bold text-dark mb-1">No products found</h6>
                        <p class="text-muted fs-7 mb-3">Your inventory is currently empty.</p>
                        <a href="add_product.php" class="btn btn-sm btn-primary">Add Your First Product</a>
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