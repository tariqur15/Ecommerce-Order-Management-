<?php
session_start();
include "db.php"; // Adjust path if necessary

if(isset($_GET['id']) && !empty($_GET['id'])){
    $order_id = intval($_GET['id']);

    // Securely delete the order using a Prepared Statement
    $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
    $stmt->bind_param("i", $order_id);
    
    if($stmt->execute()){
        $_SESSION['success'] = "Order #{$order_id} has been permanently deleted.";
    } else {
        $_SESSION['error'] = "Failed to delete the order.";
    }
    $stmt->close();
} else {
    $_SESSION['error'] = "Invalid Order ID.";
}

// Redirect back to the orders list
header("Location: orders.php");
exit;
?>