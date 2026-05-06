<?php
session_start();
include "db.php";

if(isset($_GET['id'])){
    $id = intval($_GET['id']);

    // Optional but recommended: Fetch the image name to delete the file from your server too
    $img_query = $conn->prepare("SELECT image FROM products WHERE id = ?");
    $img_query->bind_param("i", $id);
    $img_query->execute();
    $result = $img_query->get_result();
    if($row = $result->fetch_assoc()){
        if(!empty($row['image'])){
            $filepath = __DIR__ . '/uploads/products/' . $row['image'];
            if(file_exists($filepath)){ unlink($filepath); } // Deletes the physical image
        }
    }
    $img_query->close();

    // Delete the product from the database
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()){
        $_SESSION['success'] = "Product deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete product.";
    }
    $stmt->close();
}
header("Location: list_products.php");
exit;
?>