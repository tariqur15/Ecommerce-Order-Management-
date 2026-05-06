<?php
session_start();
include "db.php"; 

// 🔒 Login protection
if(!isset($_SESSION['user'])){
    header("Location:login.php");
    exit;
}

$message = "";
$messageType = ""; 

if(isset($_POST['save'])){
    // Sanitize and gather inputs
    $product_name  = trim($_POST['product_name']);
    $sku           = trim($_POST['sku']);
    $category      = trim($_POST['category']);
    $cost_price    = !empty($_POST['cost_price']) ? floatval($_POST['cost_price']) : 0.00;
    $selling_price = !empty($_POST['selling_price']) ? floatval($_POST['selling_price']) : 0.00;
    $stock         = !empty($_POST['stock']) ? intval($_POST['stock']) : 0;
    $status        = isset($_POST['status']) ? $_POST['status'] : 'Published';
    
    $image_filename = null; 
    $upload_success = true;

    // --- 📸 IMAGE UPLOAD LOGIC ---
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
        $file_name = $_FILES['image']['name'];
        $file_size = $_FILES['image']['size'];
        $tmp_name  = $_FILES['image']['tmp_name'];
        
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if(!in_array($ext, $allowed_extensions)){
            $message = "Invalid image format. Only JPG, PNG, and WEBP are allowed.";
            $messageType = "danger";
            $upload_success = false;
        } elseif ($file_size > 2097152) { 
            $message = "Image size must be less than 2MB.";
            $messageType = "danger";
            $upload_success = false;
        } else {
            $image_filename = uniqid('prod_') . '.' . $ext;
            // Using __DIR__ to ensure the path is always correct
            $upload_path = 'uploads/products/' . $image_filename;

            if(!move_uploaded_file($tmp_name, $upload_path)){
                $message = "Failed to upload image. Check folder permissions.";
                $messageType = "danger";
                $upload_success = false;
            }
        }
    }

    if($upload_success){
        if(empty($product_name) || empty($selling_price)) {
            $message = "Product Name and Selling Price are required.";
            $messageType = "danger";
        } else {
            // Prepared Statement (Includes Status and Image)
            $stmt = $conn->prepare("INSERT INTO products (product_name, sku, category, image, cost_price, selling_price, stock, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            if($stmt) {
                // 'ssssddis' = 4 strings, 2 doubles, 1 integer, 1 string
                $stmt->bind_param("ssssddis", $product_name, $sku, $category, $image_filename, $cost_price, $selling_price, $stock, $status);
                
                if($stmt->execute()){
                    $message = "Product saved successfully!";
                    $messageType = "success";
                } else {
                    $message = "Database error. Could not save product.";
                    $messageType = "danger";
                }
                $stmt->close();
            } else {
                $message = "System error. Please try again later.";
                $messageType = "danger";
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
    <title>Add Product - UKRBD PRO</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        .wrapper { display: flex; width: 100%; align-items: stretch; }
        .main-content { width: calc(100% - 260px); margin-left: 260px; min-height: 100vh; transition: all 0.3s; }
        .top-navbar { background: #ffffff; padding: 15px 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .user-profile { display: flex; align-items: center; gap: 10px; font-weight: 600; color: #3f4254; }

        .form-label { font-weight: 600; color: #3f4254; font-size: 14px; margin-bottom: 6px; }
        .form-control, .form-select { padding: 12px 15px; border-radius: 8px; border: 1px solid #e4e6ef; background-color: #f9f9f9; transition: all 0.2s ease; }
        .form-control:focus, .form-select:focus { background-color: #ffffff; border-color: #009ef7; box-shadow: 0 0 0 0.25rem rgba(0, 158, 247, 0.1); }
        .input-group-text { background-color: #f1f1f4; border: 1px solid #e4e6ef; border-right: none; color: #a1a5b7; }
        .form-control.with-icon { border-left: none; }
        
        input[type="file"]::file-selector-button {
            background-color: #f1f1f4; border: none; border-right: 1px solid #e4e6ef; padding: 12px 16px; margin-right: 16px; color: #3f4254; font-weight: 500; cursor: pointer; transition: all 0.2s;
        }
        input[type="file"]::file-selector-button:hover { background-color: #e4e6ef; }
    </style>
</head>
<body>

<div class="wrapper">
    
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        
        <div class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <a href="list_products.php" class="btn btn-light btn-sm fw-semibold border">
                    <i class="fa-solid fa-arrow-left"></i> Back
                </a>
                <h4 class="m-0 text-dark fw-bold">Add New Product</h4>
            </div>
            <div class="user-profile">
                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>
        </div>

        <div class="container-fluid px-4 mb-5">
            
            <?php if(!empty($message)): ?>
                <div class="alert alert-<?= $messageType ?> alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm rounded-3" style="max-width: 800px;">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold text-dark"><i class="fa-solid fa-box text-primary me-2"></i> Product Details</h5>
                </div>
                
                <div class="card-body p-4">
                    <form method="POST" action="" enctype="multipart/form-data">
                        
                        <div class="mb-4">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="product_name" class="form-control" placeholder="e.g. Wireless Mouse" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Feature Image</label>
                            <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                            <div class="form-text mt-2"><i class="fa-solid fa-circle-info text-muted"></i> Accepted formats: JPG, PNG, WEBP. Max size: 2MB.</div>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">SKU (Stock Keeping Unit)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-barcode"></i></span>
                                    <input type="text" name="sku" class="form-control with-icon" placeholder="e.g. WM-001">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Category</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-tags"></i></span>
                                    <input type="text" name="category" class="form-control with-icon" placeholder="e.g. Electronics">
                                </div>
                            </div>
                        </div>

                        <hr class="text-muted my-4" style="opacity: 0.15;">

                        <h6 class="fw-bold mb-3 text-dark">Pricing, Inventory & Status</h6>
                        <div class="row g-4 mb-4">
                            <div class="col-md-3">
                                <label class="form-label">Cost Price</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input type="number" step="0.01" name="cost_price" class="form-control with-icon" placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Selling Price <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-success bg-opacity-10 border-success text-success">৳</span>
                                    <input type="number" step="0.01" name="selling_price" class="form-control border-success" placeholder="0.00" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Initial Stock</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-cubes"></i></span>
                                    <input type="number" name="stock" class="form-control with-icon" placeholder="0">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-eye"></i></span>
                                    <select name="status" class="form-select text-dark fw-semibold">
                                        <option value="Published" selected>🟢 Published</option>
                                        <option value="Draft">⚫ Draft</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-5">
                            <a href="list_products.php" class="btn btn-light px-4 py-2 fw-semibold border">Cancel</a>
                            <button type="submit" name="save" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-2"></i> Save Product
                            </button>
                        </div>

                    </form>
                </div>
            </div>

        </div> 
    </div> 

</div> 

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>