<?php
session_start();
include "db.php"; 

if(!isset($_SESSION['user'])){ header("Location: login.php"); exit; }
if(!isset($_GET['id']) || empty($_GET['id'])){ header("Location: orders.php"); exit; }

$order_id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();

if(!$order){
    $_SESSION['error'] = "Order not found.";
    header("Location: orders.php");
    exit;
}
$stmt->close();

if(isset($_POST['update'])){
    
    // Basic Info
    $order_date       = $_POST['order_date'];
    $order_no         = $_POST['order_no'];
    $customer_name    = trim($_POST['customer_name']);
    $contact_no       = trim($_POST['contact_no']);
    $order_status     = $_POST['order_status'];
    $delivery_partner = $_POST['delivery_partner'];
    
    // Products
    $product_items    = trim($_POST['product_items']);
    $quantity         = intval($_POST['quantity']);

    // Financials
    $items_cost         = floatval($_POST['cost_price']);
    $items_selling      = floatval($_POST['selling_price']);
    $marketing_cost     = floatval($_POST['marketing_cost']);
    $delivery_charge    = floatval($_POST['delivery_charge']);
    $delivery_cost      = floatval($_POST['delivery_cost']);
    
    $discount_input     = floatval($_POST['discount']);
    $discount_type      = $_POST['discount_type'];
    
    $payment_method     = $_POST['payment_method'];
    $payment_fee_type   = $_POST['payment_fee_type'];
    $payment_fee_amount = floatval($_POST['payment_fee_amount']);

    // 🧮 Math Updates
    $calculated_discount = 0;
    if ($discount_input > 0) {
        if ($discount_type === 'percentage') {
            $calculated_discount = ($items_selling * $discount_input) / 100;
        } else {
            $calculated_discount = $discount_input;
        }
    }

    $total_cost      = $items_cost + $marketing_cost + $delivery_cost;
    $total_sell      = $items_selling + $delivery_charge - $calculated_discount;

    $calculated_fee = 0;
    if ($payment_fee_amount > 0) {
        if ($payment_fee_type === 'percentage') {
            $calculated_fee = ($total_sell * $payment_fee_amount) / 100;
        } else {
            $calculated_fee = $payment_fee_amount;
        }
    }

    // 📦 SMART STOCK RESTORATION & DEDUCTION
    $old_status = $order['order_status'];
    $new_status = $order_status;
    
    $is_old_active = !in_array($old_status, ['Returned', 'Cancelled']);
    $is_new_active = !in_array($new_status, ['Returned', 'Cancelled']);

    $items_list = explode(',', $product_items);

    if ($is_old_active && !$is_new_active) {
        // Status went from Active -> Returned. RESTORE STOCK.
        foreach($items_list as $item) {
            if (preg_match('/^(.*?)\s+\(x(\d+)\)\s+-/', trim($item), $matches)) {
                $prod_name = trim($matches[1]);
                $prod_qty = intval($matches[2]);
                $stock_stmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE product_name = ?");
                if($stock_stmt){
                    $stock_stmt->bind_param("is", $prod_qty, $prod_name);
                    $stock_stmt->execute();
                    $stock_stmt->close();
                }
            }
        }
    } elseif (!$is_old_active && $is_new_active) {
        // Status went from Returned -> Active. DEDUCT STOCK AGAIN.
        foreach($items_list as $item) {
            if (preg_match('/^(.*?)\s+\(x(\d+)\)\s+-/', trim($item), $matches)) {
                $prod_name = trim($matches[1]);
                $prod_qty = intval($matches[2]);
                $stock_stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE product_name = ?");
                if($stock_stmt){
                    $stock_stmt->bind_param("is", $prod_qty, $prod_name);
                    $stock_stmt->execute();
                    $stock_stmt->close();
                }
            }
        }
    }

    // 💡 THE SMART RETURN MATH
    if ($order_status === 'Returned' || $order_status === 'Cancelled') {
        $total_sell = 0;
        $delivery_charge = 0;
        $discount_input = 0;
        $delivery_profit = 0 - $delivery_cost;
        $net_profit = 0 - $delivery_cost - $marketing_cost - $calculated_fee;
    } else {
        $delivery_profit = $delivery_charge - $delivery_cost;
        $net_profit = $total_sell - $total_cost - $calculated_fee;
    }

    // 🛡️ Update Database
    $update_stmt = $conn->prepare("
        UPDATE orders SET 
            order_date=?, order_no=?, customer_name=?, contact_no=?,
            product_items=?, quantity=?, cost_price=?, selling_price=?,
            marketing_cost=?, delivery_charge=?, delivery_cost=?, discount=?, discount_type=?,
            order_status=?, delivery_partner=?, payment_method=?, payment_fee_type=?, payment_fee_amount=?,
            total_cost=?, total_selling=?, delivery_profit=?, net_profit=?
        WHERE id=?
    ");

    if($update_stmt){
        $update_stmt->bind_param(
            "sssssiddddddsssssdddddi",
            $order_date, $order_no, $customer_name, $contact_no,
            $product_items, $quantity, $items_cost, $items_selling,
            $marketing_cost, $delivery_charge, $delivery_cost, $discount_input, $discount_type,
            $order_status, $delivery_partner, $payment_method, $payment_fee_type, $payment_fee_amount,
            $total_cost, $total_sell, $delivery_profit, $net_profit,
            $order_id
        );

        if($update_stmt->execute()){
            $_SESSION['success'] = "Order and inventory updated successfully!";
            header("Location: orders.php");
            exit;
        }
        $update_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Order - UKRBD PRO</title>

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
        .form-control, .form-select { padding: 12px 15px; border-radius: 8px; border: 1px solid #e4e6ef; background-color: #f9f9f9; }
        .form-control:focus, .form-select:focus { background-color: #ffffff; border-color: #009ef7; box-shadow: 0 0 0 0.25rem rgba(0, 158, 247, 0.1); }
        .input-group-text { background-color: #f1f1f4; border: 1px solid #e4e6ef; border-right: none; color: #a1a5b7; }
        .form-control.with-icon { border-left: none; }
        .section-title { font-size: 16px; font-weight: 700; color: #181c32; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 0.5px; }
    </style>
</head>
<body>

<div class="wrapper">
    
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        
        <div class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <a href="orders.php" class="btn btn-light btn-sm fw-semibold border">
                    <i class="fa-solid fa-arrow-left"></i> Back to Orders
                </a>
                <h4 class="m-0 text-dark fw-bold">Edit Order</h4>
            </div>
            <div class="user-profile">
                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>
        </div>

        <div class="container-fluid px-4 mb-5">

            <div class="card border-0 shadow-sm rounded-3" style="max-width: 900px;">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold text-dark"><i class="fa-solid fa-pen-to-square text-primary me-2"></i> Order Details</h5>
                </div>
                
                <div class="card-body p-4">
                    <form action="" method="POST">
                        
                        <div class="row g-4 mb-4">
                            <div class="col-md-3">
                                <label class="form-label">Order Date</label>
                                <input name="order_date" type="date" class="form-control" value="<?= htmlspecialchars($order['order_date']) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Order Number</label>
                                <input name="order_no" type="text" class="form-control" value="<?= htmlspecialchars($order['order_no']) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Order Status</label>
                                <select name="order_status" id="order_status" class="form-select text-dark">
                                    <option value="Pending" <?= ($order['order_status'] == 'Pending') ? 'selected' : '' ?>>⏳ Pending</option>
                                    <option value="Confirmed" <?= ($order['order_status'] == 'Confirmed') ? 'selected' : '' ?>>✅ Confirmed</option>
                                    <option value="Delivered" <?= ($order['order_status'] == 'Delivered') ? 'selected' : '' ?>>🚚 Delivered</option>
                                    <option value="Cancelled" <?= ($order['order_status'] == 'Cancelled') ? 'selected' : '' ?>>❌ Cancelled</option>
                                    <option value="Returned" <?= ($order['order_status'] == 'Returned') ? 'selected' : '' ?>>🔄 Returned</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Delivery Partner</label>
                                <select name="delivery_partner" class="form-select text-dark">
                                    <option value="">-- Select Courier --</option>
                                    <option value="RedX" <?= ($order['delivery_partner'] == 'RedX') ? 'selected' : '' ?>>RedX</option>
                                    <option value="Pathao" <?= ($order['delivery_partner'] == 'Pathao') ? 'selected' : '' ?>>Pathao</option>
                                    <option value="Steadfast" <?= ($order['delivery_partner'] == 'Steadfast') ? 'selected' : '' ?>>Steadfast</option>
                                    <option value="eCourier" <?= ($order['delivery_partner'] == 'eCourier') ? 'selected' : '' ?>>eCourier</option>
                                    <option value="Paperfly" <?= ($order['delivery_partner'] == 'Paperfly') ? 'selected' : '' ?>>Paperfly</option>
                                    <option value="Own Delivery" <?= ($order['delivery_partner'] == 'Own Delivery') ? 'selected' : '' ?>>Own Delivery</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Customer Name</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                                    <input name="customer_name" type="text" class="form-control with-icon" value="<?= htmlspecialchars($order['customer_name']) ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Number</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
                                    <input name="contact_no" type="text" class="form-control with-icon" value="<?= htmlspecialchars($order['contact_no']) ?>">
                                </div>
                            </div>
                        </div>

                        <hr class="text-muted my-4" style="opacity: 0.15;">

                        <h6 class="section-title">Products</h6>
                        <div class="row g-4 mb-4">
                            <div class="col-md-10">
                                <label class="form-label">Items List</label>
                                <input name="product_items" type="text" class="form-control" value="<?= htmlspecialchars($order['product_items']) ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label text-primary">Total Qty</label>
                                <input name="quantity" id="edit_qty" type="number" class="form-control text-center border-primary bg-primary bg-opacity-10 fw-bold" value="<?= htmlspecialchars($order['quantity']) ?>">
                            </div>
                            
                            <!-- STATIC COST SECTION -->
                            <div class="col-md-3">
                                <label class="form-label">Unit Cost (Static)</label>
                                <div class="form-control bg-light text-muted fw-semibold">৳ <span id="edit_unit_cost_display">0.00</span></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Total Cost Price</label>
                                <div class="input-group">
                                    <span class="input-group-text text-danger border-danger">৳</span>
                                    <!-- Saved to DB, but locked so you can't edit it directly -->
                                    <input type="text" readonly name="cost_price" id="edit_total_cost" class="form-control border-danger fw-bold bg-light" value="<?= htmlspecialchars($order['cost_price']) ?>">
                                </div>
                            </div>

                            <!-- DYNAMIC SELLING SECTION -->
                            <div class="col-md-3">
                                <label class="form-label">Unit Selling Price</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input type="number" step="0.01" id="edit_unit_sell" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Total Selling Price</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-success bg-opacity-10 text-success border-success">৳</span>
                                    <input type="number" step="0.01" name="selling_price" id="edit_total_sell" class="form-control border-success fw-bold text-success" value="<?= htmlspecialchars($order['selling_price']) ?>">
                                </div>
                            </div>
                        </div>

                        <hr class="text-muted my-4" style="opacity: 0.15;">

                        <h6 class="section-title text-success">Financials & Payment</h6>
                        <div class="row g-4 mb-4">
                            <div class="col-md-4">
                                <label class="form-label">Payment Method</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-credit-card"></i></span>
                                    <select name="payment_method" class="form-select with-icon">
                                        <option value="Cash on Delivery" <?= ($order['payment_method'] == 'Cash on Delivery') ? 'selected' : '' ?>>COD</option>
                                        <option value="bKash" <?= ($order['payment_method'] == 'bKash') ? 'selected' : '' ?>>bKash</option>
                                        <option value="Nagad" <?= ($order['payment_method'] == 'Nagad') ? 'selected' : '' ?>>Nagad</option>
                                        <option value="Bank Transfer" <?= ($order['payment_method'] == 'Bank Transfer') ? 'selected' : '' ?>>Bank Transfer</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-warning">Gateway/COD Fee</label>
                                <div class="input-group">
                                    <select name="payment_fee_type" id="paymentFeeType" class="form-select bg-warning bg-opacity-10 border-warning text-warning fw-bold" style="max-width: 80px;">
                                        <option value="percentage" <?= ($order['payment_fee_type'] == 'percentage') ? 'selected' : '' ?>>%</option>
                                        <option value="flat" <?= ($order['payment_fee_type'] == 'flat') ? 'selected' : '' ?>>৳</option>
                                    </select>
                                    <input name="payment_fee_amount" id="paymentFeeInput" type="number" step="0.01" class="form-control border-warning" value="<?= htmlspecialchars($order['payment_fee_amount']) ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label text-danger">Total Discount</label>
                                <div class="input-group">
                                    <select name="discount_type" class="form-select bg-danger bg-opacity-10 border-danger text-danger fw-bold" style="max-width: 80px;">
                                        <option value="flat" <?= (!isset($order['discount_type']) || $order['discount_type'] == 'flat') ? 'selected' : '' ?>>৳</option>
                                        <option value="percentage" <?= (isset($order['discount_type']) && $order['discount_type'] == 'percentage') ? 'selected' : '' ?>>%</option>
                                    </select>
                                    <input type="number" step="0.01" name="discount" id="edit_discount" class="form-control border-danger" value="<?= htmlspecialchars($order['discount']) ?>">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Marketing Cost</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input type="number" step="0.01" name="marketing_cost" class="form-control" value="<?= htmlspecialchars($order['marketing_cost']) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Delivery Charge</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input type="number" step="0.01" name="delivery_charge" id="edit_delivery_charge" class="form-control" value="<?= htmlspecialchars($order['delivery_charge']) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Delivery Cost</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input type="number" step="0.01" name="delivery_cost" class="form-control" value="<?= htmlspecialchars($order['delivery_cost']) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-5">
                            <a href="orders.php" class="btn btn-light px-4 py-2 fw-semibold border">Cancel</a>
                            <button type="submit" name="update" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-2"></i> Save Changes
                            </button>
                        </div>

                    </form>
                </div>
            </div>

        </div> 
    </div> 

</div> 

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    
    // --- 1. DYNAMIC MATH SCRIPT ---
    const qtyInput = document.getElementById('edit_qty');
    const unitCostDisplay = document.getElementById('edit_unit_cost_display');
    const totalCostInput = document.getElementById('edit_total_cost');
    const unitSellInput = document.getElementById('edit_unit_sell');
    const totalSellInput = document.getElementById('edit_total_sell');

    let initQty = parseFloat(qtyInput.value) || 1;
    let tc = parseFloat(totalCostInput.value) || 0;
    let ts = parseFloat(totalSellInput.value) || 0;
    
    let staticUnitCost = tc / initQty; 
    
    unitCostDisplay.innerText = staticUnitCost.toFixed(2);
    unitSellInput.value = (ts / initQty).toFixed(2);

    qtyInput.addEventListener('input', function() {
        let qty = parseFloat(this.value) || 0;
        let us = parseFloat(unitSellInput.value) || 0;

        totalCostInput.value = (staticUnitCost * qty).toFixed(2);
        totalSellInput.value = (us * qty).toFixed(2);
    });

    unitSellInput.addEventListener('input', function() {
        let qty = parseFloat(qtyInput.value) || 0;
        let us = parseFloat(this.value) || 0;
        totalSellInput.value = (us * qty).toFixed(2);
    });

    totalSellInput.addEventListener('input', function() {
        let qty = parseFloat(qtyInput.value) || 1;
        let ts = parseFloat(this.value) || 0;
        unitSellInput.value = (ts / qty).toFixed(2);
    });

    // --- 2. 1-CLICK RETURN SCRIPT ---
    const statusSelect = document.getElementById('order_status');
    const deliveryChargeInput = document.getElementById('edit_delivery_charge');
    const discountInput = document.getElementById('edit_discount');
    const feeTypeSelect = document.getElementById('paymentFeeType');
    const feeAmountInput = document.getElementById('paymentFeeInput');

    // Save original values in case they change it back to Delivered
    let origUnitSell = unitSellInput.value;
    let origTotalSell = totalSellInput.value;
    let origDelCharge = deliveryChargeInput.value;
    let origDiscount = discountInput.value;
    let origFeeType = feeTypeSelect.value;
    let origFeeAmount = feeAmountInput.value;

    statusSelect.addEventListener('change', function() {
        if (this.value === 'Returned' || this.value === 'Cancelled') {
            
            // Step 1: Calculate the Gateway Fee and lock it as Flat Taka so it isn't lost
            let oldTotalSell = parseFloat(origTotalSell) || 0;
            let oldDelCharge = parseFloat(origDelCharge) || 0;
            let oldDisc = parseFloat(origDiscount) || 0;
            let finalCustomerBill = oldTotalSell + oldDelCharge - oldDisc;

            if (feeTypeSelect.value === 'percentage') {
                let feePercent = parseFloat(feeAmountInput.value) || 0;
                let flatFee = (finalCustomerBill * feePercent) / 100;
                
                feeTypeSelect.value = 'flat';
                feeAmountInput.value = flatFee.toFixed(2);
            }

            // Step 2: Zero out the customer revenue fields visually on screen
            unitSellInput.value = "0.00";
            totalSellInput.value = "0.00";
            deliveryChargeInput.value = "0.00";
            discountInput.value = "0.00";

        } else {
            // Restore original values if status is changed back to Confirmed/Delivered
            unitSellInput.value = origUnitSell;
            totalSellInput.value = origTotalSell;
            deliveryChargeInput.value = origDelCharge;
            discountInput.value = origDiscount;
            feeTypeSelect.value = origFeeType;
            feeAmountInput.value = origFeeAmount;
        }
    });

});
</script>

</body>
</html>