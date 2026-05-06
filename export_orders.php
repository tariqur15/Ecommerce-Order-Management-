<?php
session_start();
include "db.php"; 

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

// Set headers to force download as CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=UKRBD_Orders_' . date('Y-m-d') . '.csv');

// Open memory stream
$output = fopen('php://output', 'w');

// EXACT HEADERS FROM UKRBD_Google_Sheet_Template.xlsx
fputcsv($output, array(
    'Date', 
    'Order No', 
    'Customer Name', 
    'Contact No', 
    'Product Items', 
    'Quantity', 
    'Product Cost Price', 
    'Product Selling Price', 
    'Marketing Cost', 
    'Delivery Charge', 
    'Delivery Cost', 
    'Discount', 
    'Order Status', 
    'Total Cost', 
    'Total Selling', 
    'Net Profit'
));

// Fetch all orders
$query = "SELECT * FROM orders ORDER BY id DESC";
$result = $conn->query($query);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        
        // 1. Format Date to match template (DD.MM.YYYY)
        $formatted_date = date('d.m.Y', strtotime($row['order_date']));
        
        // 2. Prevent division by zero for Unit Prices
        $qty = ($row['quantity'] > 0) ? intval($row['quantity']) : 1;
        
        // 3. Handle Returned/Cancelled zeroing for the spreadsheet export
        if ($row['order_status'] === 'Returned' || $row['order_status'] === 'Cancelled') {
            $unit_cost = 0; // Item returned to stock, so cost is 0 for cashflow
            $unit_sell = 0;
            $calc_discount = 0;
            $total_cost = $row['marketing_cost'] + $row['delivery_cost']; // Operating loss only
            $total_sell = 0;
            $delivery_charge = 0;
        } else {
            $unit_cost = $row['cost_price'] / $qty;
            $unit_sell = $row['selling_price'] / $qty;
            
            // Calculate specific discount amount for column L
            $calc_discount = 0;
            if ($row['discount'] > 0) {
                if ($row['discount_type'] == 'percentage') {
                    $calc_discount = ($row['selling_price'] * $row['discount']) / 100;
                } else {
                    $calc_discount = $row['discount'];
                }
            }
            
            // Calculate Template Totals
            $total_cost = $row['cost_price'] + $row['marketing_cost'] + $row['delivery_cost'];
            $total_sell = $row['selling_price'] - $calc_discount;
            $delivery_charge = $row['delivery_charge'];
        }

        // Clean up product strings to prevent CSV layout breaks
        $products = str_replace(array("\r", "\n"), ' ', $row['product_items']);

        // Output EXACTLY matching the 16 columns of the template
        fputcsv($output, array(
            $formatted_date,
            $row['order_no'],
            $row['customer_name'],
            $row['contact_no'],
            $products,
            $qty,
            number_format($unit_cost, 2, '.', ''),
            number_format($unit_sell, 2, '.', ''),
            number_format($row['marketing_cost'], 2, '.', ''),
            number_format($delivery_charge, 2, '.', ''),
            number_format($row['delivery_cost'], 2, '.', ''),
            number_format($calc_discount, 2, '.', ''),
            $row['order_status'],
            number_format($total_cost, 2, '.', ''),
            number_format($total_sell, 2, '.', ''),
            number_format($row['net_profit'], 2, '.', '') // Real DB profit includes Gateway Fees
        ));
    }
}
fclose($output);
exit;
?>