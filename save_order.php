<?php
session_start();
include "db.php"; 

if(isset($_POST['save']) || $_SERVER['REQUEST_METHOD'] == 'POST'){

    // 1. Basic Info
    $order_date       = $_POST['order_date'];
    $order_no         = $_POST['order_no'];
    $customer_name    = trim($_POST['customer_name']);
    $contact_no       = trim($_POST['contact_no']);
    $order_status     = $_POST['order_status'];
    $delivery_partner = isset($_POST['delivery_partner']) ? $_POST['delivery_partner'] : '';
    
    // 2. Financial Arrays & Fees
    $payment_method     = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';
    $payment_fee_type   = isset($_POST['payment_fee_type']) ? $_POST['payment_fee_type'] : 'flat';
    $payment_fee_amount = !empty($_POST['payment_fee_amount']) ? floatval($_POST['payment_fee_amount']) : 0.00;

    $marketing_cost     = !empty($_POST['marketing_cost']) ? floatval($_POST['marketing_cost']) : 0.00;
    $delivery_charge    = !empty($_POST['delivery_charge']) ? floatval($_POST['delivery_charge']) : 0.00;
    $delivery_cost      = !empty($_POST['delivery_cost']) ? floatval($_POST['delivery_cost']) : 0.00;
    
    $discount_input     = !empty($_POST['discount']) ? floatval($_POST['discount']) : 0.00;
    $discount_type      = isset($_POST['discount_type']) ? $_POST['discount_type'] : 'flat';

    // 3. Process Products & 📦 DEDUCT STOCK
    $product_names_str = "";
    $total_qty         = 0;
    $total_items_cost  = 0;
    $total_items_sell  = 0;

    if (isset($_POST['product_items']) && is_array($_POST['product_items'])) {
        $items_array = [];
        for ($i = 0; $i < count($_POST['product_items']); $i++) {
            $name = trim($_POST['product_items'][$i]);
            if (!empty($name)) {
                $qty = !empty($_POST['quantity'][$i]) ? intval($_POST['quantity'][$i]) : 1;
                $cp  = !empty($_POST['cost_price'][$i]) ? floatval($_POST['cost_price'][$i]) : 0.00;
                $sp  = !empty($_POST['selling_price'][$i]) ? floatval($_POST['selling_price'][$i]) : 0.00;

                // Format for dashboard visibility
                $items_array[] = $name . " (x" . $qty . ") - ৳ " . $cp; 
                $total_qty += $qty;
                $total_items_cost += ($cp * $qty);
                $total_items_sell += ($sp * $qty);

                // 📦 STOCK AUTOMATION: Deduct stock if order is NOT returned/cancelled
                if ($order_status !== 'Returned' && $order_status !== 'Cancelled') {
                    // Note: Ensure your column name is `stock`. Change if necessary.
                    $stock_stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE product_name = ?");
                    if($stock_stmt){
                        $stock_stmt->bind_param("is", $qty, $name);
                        $stock_stmt->execute();
                        $stock_stmt->close();
                    }
                }
            }
        }
        $product_names_str = implode(", ", $items_array);
    }

    // 🧮 4. THE SMART RETURN MATH
    $calculated_discount = 0;
    if ($discount_input > 0) {
        if ($discount_type === 'percentage') {
            $calculated_discount = ($total_items_sell * $discount_input) / 100;
        } else {
            $calculated_discount = $discount_input;
        }
    }

    $total_cost      = $total_items_cost + $marketing_cost + $delivery_cost;
    $total_sell      = $total_items_sell + $delivery_charge - $calculated_discount;
    
    $calculated_fee_value = 0;
    if ($payment_fee_amount > 0) {
        if ($payment_fee_type === 'percentage') {
            $calculated_fee_value = ($total_sell * $payment_fee_amount) / 100;
        } else {
            $calculated_fee_value = $payment_fee_amount;
        }
    }

    // 💡 OVERRIDE FOR RETURNS/CANCELLED (Loss math only)
    if ($order_status === 'Returned' || $order_status === 'Cancelled') {
        $total_sell = 0;           
        $delivery_charge = 0;      
        $discount_input = 0;       
        $delivery_profit = 0 - $delivery_cost; 
        $net_profit = 0 - $delivery_cost - $marketing_cost - $calculated_fee_value;
    } else {
        $delivery_profit = $delivery_charge - $delivery_cost;
        $net_profit = $total_sell - $total_cost - $calculated_fee_value;
    }

    // 5. Database Insert
    $stmt = $conn->prepare("
        INSERT INTO orders (
            order_date, order_no, customer_name, contact_no,
            product_items, quantity, cost_price, selling_price,
            marketing_cost, delivery_charge, delivery_cost, discount, discount_type,
            order_status, delivery_partner, payment_method, payment_fee_type, payment_fee_amount,
            total_cost, total_selling, delivery_profit, net_profit
        ) VALUES (
            ?, ?, ?, ?, 
            ?, ?, ?, ?, 
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?
        )
    ");

    if ($stmt) {
        $stmt->bind_param(
            "sssssiddddddsssssddddd",
            $order_date, $order_no, $customer_name, $contact_no,
            $product_names_str, $total_qty, $total_items_cost, $total_items_sell,
            $marketing_cost, $delivery_charge, $delivery_cost, $discount_input, $discount_type,
            $order_status, $delivery_partner, $payment_method, $payment_fee_type, $payment_fee_amount,
            $total_cost, $total_sell, $delivery_profit, $net_profit
        );

        if ($stmt->execute()) {
            $_SESSION['success'] = "Order saved and inventory updated successfully!";
            header("Location: orders.php"); 
            exit();
        } else {
            $_SESSION['error'] = "Database insertion failed.";
        }
        $stmt->close();
    }

    header("Location: add_order.php");
    exit();
}
?>