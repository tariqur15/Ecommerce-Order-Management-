<?php
session_start();
include "db.php";

// 1. 🔒 Login protection
if(!isset($_SESSION['user'])){
    header("Location:login.php");
    exit;
}

// 2. 🛡️ Check if an ID was passed in the URL
if(!isset($_GET['id']) || empty($_GET['id'])){
    header("Location: list_products.php");
    exit;
}

$product_id = intval($_GET['id']);
$message = "";
$messageType = "";

// 3. 📦 Fetch Existing Product Data
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if(!$product){
    $_SESSION['error'] = "Product not found.";
    header("Location: list_products.php");
    exit;
}
$stmt->close();

// 4. 💾 Handle Form Submission (Update)
if(isset($_POST['update'])){
    // Sanitize inputs
    $name   = trim($_POST['product_name']);
    $sku    = trim($_POST['sku']);
    $cat    = trim($_POST['category']);
    $cp     = !empty($_POST['cost_price']) ? floatval($_POST['cost_price']) : 0.00;
    $sp     = !empty($_POST['selling_price']) ? floatval($_POST['selling_price']) : 0.00;
    $stock  = !empty($_POST['stock']) ? intval($_POST['stock']) : 0;
    $status = isset($_POST['status']) ? $_POST['status'] : 'Published';
    
    // Image Handling: Default to the existing image
    $image_filename = $product['image']; 
    $upload_success = true;

    // Check if user uploaded a NEW image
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
            $new_image_name = uniqid('prod_') . '.' . $ext;
            $upload_path = __DIR__ . '/../uploads/products/' . $new_image_name;

            if(move_uploaded_file($tmp_name, $upload_path)){
                // Delete the old image file to save server space
                if(!empty($product['image'])){
                    $old_path = __DIR__ . '/../uploads/products/' . $product['image'];
                    if(file_exists($old_path)){ unlink($old_path); }
                }
                // Set the variable to the new image name
                $image_filename = $new_image_name;
            } else {
                $message = "Failed to upload new image.";
                $messageType = "danger";
                $upload_success = false;
            }
        }
    }

    if($upload_success){
        if(empty($name) || empty($sp)) {
            $message = "Product Name and Selling Price are required.";
            $messageType = "danger";
        } else {
            // Update the Database (Including Status)
            $update_stmt = $conn->prepare("UPDATE products SET product_name=?, sku=?, category=?, image=?, cost_price=?, selling_price=?, stock=?, status=? WHERE id=?");
            
            if($update_stmt){
                // ssssddisi = 4 strings, 2 doubles, 1 integer, 1 string, 1 integer
                $update_stmt->bind_param("ssssddisi", $name, $sku, $cat, $image_filename, $cp, $sp, $stock, $status, $product_id);
                
                if($update_stmt->execute()){
                    $_SESSION['success'] = "Product updated successfully!";
                    header("Location: list_products.php");
                    exit;
                } else {
                    $message = "Database error. Could not update product.";
                    $messageType = "danger";
                }
                $update_stmt->close();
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
    <title>Edit Product - UKRBD PRO</title>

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
                <h4 class="m-0 text-dark fw-bold">Edit Product</h4>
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
                    <h5 class="fw-bold text-dark"><i class="fa-solid fa-pen-to-square text-primary me-2"></i> Update Product Details</h5>
                </div>
                
                <div class="card-body p-4">
                    <form method="POST" action="edit_product.php?id=<?= $product_id ?>" enctype="multipart/form-data">
                        
                        <div class="mb-4">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="product_name" class="form-control" value="<?= htmlspecialchars($product['product_name'] ?? '') ?>" required>
                        </div>

                        <div class="mb-4 p-3 bg-light rounded border">
                            <label class="form-label d-block">Product Image</label>
                            <div class="d-flex align-items-center gap-3">
                                <?php if(!empty($product['image'])): ?>
                                    <img src="../uploads/products/<?= htmlspecialchars($product['image']) ?>" alt="Current Image" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd;">
                                <?php else: ?>
                                    <div class="bg-secondary bg-opacity-10 rounded d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; border: 1px dashed #ccc;">
                                        <i class="fa-solid fa-image text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="flex-grow-1">
                                    <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                                    <div class="form-text"><i class="fa-solid fa-circle-info text-muted"></i> Leave this blank to keep your current image.</div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">SKU (Stock Keeping Unit)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-barcode"></i></span>
                                    <input type="text" name="sku" class="form-control with-icon" value="<?= htmlspecialchars($product['sku'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Category</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-tags"></i></span>
                                    <input type="text" name="category" class="form-control with-icon" value="<?= htmlspecialchars($product['category'] ?? '') ?>">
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
                                    <input type="number" step="0.01" name="cost_price" class="form-control with-icon" value="<?= htmlspecialchars($product['cost_price'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Selling Price <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-success bg-opacity-10 border-success text-success">৳</span>
                                    <input type="number" step="0.01" name="selling_price" class="form-control border-success" value="<?= htmlspecialchars($product['selling_price'] ?? '') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Stock Remaining</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-cubes"></i></span>
                                    <input type="number" name="stock" class="form-control with-icon" value="<?= htmlspecialchars($product['stock'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-eye"></i></span>
                                    <select name="status" class="form-select text-dark fw-semibold">
                                        <option value="Published" <?= (isset($product['status']) && $product['status'] == 'Published') ? 'selected' : '' ?>>🟢 Published</option>
                                        <option value="Draft" <?= (isset($product['status']) && $product['status'] == 'Draft') ? 'selected' : '' ?>>⚫ Draft</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-5">
                            <a href="list_products.php" class="btn btn-light px-4 py-2 fw-semibold border">Cancel</a>
                            <button type="submit" name="update" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-arrows-rotate me-2"></i> Update Product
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