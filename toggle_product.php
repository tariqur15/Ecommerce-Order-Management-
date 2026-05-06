<?php
session_start();
include "db.php";

if(isset($_GET['id'])){
    $id = intval($_GET['id']);

    // Find out the current status
    $stmt = $conn->prepare("SELECT status FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($row = $result->fetch_assoc()){
        // Flip the status
        $new_status = ($row['status'] == 'Published') ? 'Draft' : 'Published';
        
        // Update the database
        $update = $conn->prepare("UPDATE products SET status = ? WHERE id = ?");
        $update->bind_param("si", $new_status, $id);
        
        if($update->execute()){
            $_SESSION['success'] = "Product status changed to " . $new_status;
        }
        $update->close();
    }
    $stmt->close();
}
header("Location: list_products.php");
exit;
?>