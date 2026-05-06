<?php
session_start(); // Start session to handle success/error messages
include "db.php";

if(isset($_POST['save'])){

    // 1. Sanitize and cast inputs to the correct data types
    $name  = trim($_POST['product_name']);
    $sku   = trim($_POST['sku']);
    $cat   = trim($_POST['category']);
    
    // Convert prices to floats (decimals) and stock to an integer
    $cp    = !empty($_POST['cost_price']) ? floatval($_POST['cost_price']) : 0.00;
    $sp    = !empty($_POST['selling_price']) ? floatval($_POST['selling_price']) : 0.00;
    $stock = !empty($_POST['stock']) ? intval($_POST['stock']) : 0;

    // 2. Basic Validation (Don't let them submit an empty product)
    if(empty($name) || empty($sp)) {
        // You can use sessions to pass this error back to your form page
        $_SESSION['error'] = "Product Name and Selling Price are required.";
        header("Location: add_product.php"); // Change to your form's actual filename
        exit();
    }

    // 3. SECURITY FIX: Use Prepared Statements to stop SQL Injection
    $stmt = $conn->prepare("INSERT INTO products (product_name, sku, category, cost_price, selling_price, stock) VALUES (?, ?, ?, ?, ?, ?)");
    
    if($stmt) {
        // "sssddi" means: 3 Strings, 2 Doubles (decimals), 1 Integer
        $stmt->bind_param("sssddi", $name, $sku, $cat, $cp, $sp, $stock);
        
        if($stmt->execute()){
            // Success! Send them to the list page.
            $_SESSION['success'] = "Product created successfully!";
            header("Location: list_products.php");
            exit();
        } else {
            $_SESSION['error'] = "Failed to save product to database.";
            header("Location: add_product.php");
            exit();
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Database system error.";
        header("Location: add_product.php");
        exit();
    }
}
?>