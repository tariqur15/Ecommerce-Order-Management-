<?php
session_start();
include "db.php"; 

if(!isset($_SESSION['user'])){ header("Location: login.php"); exit; }
if(!isset($_GET['id']) || empty($_GET['id'])){ echo "Invalid Order ID"; exit; }

$order_id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();

if(!$order){ echo "Order not found"; exit; }
$stmt->close();

// 🧮 Math Calculations for the Printout
$calculated_fee = 0;
if ($order['payment_fee_amount'] > 0) {
    if ($order['payment_fee_type'] == 'percentage') {
        $calculated_fee = ($order['total_selling'] * $order['payment_fee_amount']) / 100;
    } else {
        $calculated_fee = $order['payment_fee_amount'];
    }
}

$calculated_discount = 0;
if ($order['discount'] > 0) {
    if ($order['discount_type'] == 'percentage') {
        $calculated_discount = ($order['selling_price'] * $order['discount']) / 100;
    } else {
        $calculated_discount = $order['discount'];
    }
}

$total_expenses = $order['total_cost'] + $calculated_fee;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= htmlspecialchars($order['order_no']) ?> - UKRBD.COM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f4f7f6; color: #181c32; }
        .invoice-container { max-width: 850px; margin: 40px auto; background: #fff; padding: 50px; border-radius: 8px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .invoice-header { border-bottom: 2px solid #f1f1f4; padding-bottom: 20px; margin-bottom: 30px; }
        .section-title { font-size: 14px; font-weight: 700; color: #a1a5b7; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; }
        
        .table th { background-color: #f9f9f9; font-weight: 600; color: #5e6278; border-bottom: 2px solid #e4e6ef; }
        .table td { vertical-align: middle; border-bottom-color: #f1f1f4; }
        
        .financial-box { background: #f9f9f9; padding: 20px; border-radius: 8px; border: 1px solid #e4e6ef; }
        .total-row { font-size: 18px; font-weight: 700; border-top: 2px solid #e4e6ef; padding-top: 15px; margin-top: 10px; }
        
        @media print {
            body { background: #fff; margin: 0; padding: 0; }
            .invoice-container { box-shadow: none; margin: 0; padding: 20px; max-width: 100%; border-radius: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="container">
    <div class="no-print text-center mt-4">
        <button onclick="window.print()" class="btn btn-primary"><i class="fa-solid fa-print"></i> Print Document</button>
        <a href="orders.php" class="btn btn-light border ms-2">Back to Orders</a>
    </div>

    <div class="invoice-container">
        <!-- Header -->
        <div class="invoice-header d-flex justify-content-between align-items-end">
            <div>
                <h2 class="fw-bold text-dark m-0">UKRBD.COM</h2>
                <div class="text-muted mt-1">Internal Financial Summary</div>
            </div>
            <div class="text-end">
                <h4 class="fw-bold m-0">INVOICE <?= htmlspecialchars($order['order_no']) ?></h4>
                <div class="text-muted">Date: <?= date('d M Y', strtotime($order['order_date'])) ?></div>
                <div class="badge bg-secondary mt-2"><?= htmlspecialchars($order['order_status']) ?></div>
            </div>
        </div>

        <!-- Info Row -->
        <div class="row mb-5">
            <div class="col-sm-6">
                <div class="section-title">Customer Details</div>
                <div class="fw-bold fs-5 text-dark"><?= htmlspecialchars($order['customer_name']) ?: 'Unknown' ?></div>
                <div class="text-muted">Phone: <?= htmlspecialchars($order['contact_no']) ?: 'N/A' ?></div>
            </div>
            <div class="col-sm-6 text-end">
                <div class="section-title">Logistics & Payment</div>
                <div class="text-dark fw-semibold">Courier: <?= htmlspecialchars($order['delivery_partner']) ?: 'N/A' ?></div>
                <div class="text-dark fw-semibold">Method: <?= htmlspecialchars($order['payment_method']) ?: 'N/A' ?></div>
            </div>
        </div>

        <!-- Items Table -->
        <div class="section-title">Order Items</div>
        <table class="table mb-5">
            <thead>
                <tr>
                    <th>Product Details</th>
                    <th class="text-center">Total Qty</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <ul class="mb-0 ps-3">
                            <?php 
                            $items = explode(',', $order['product_items']);
                            foreach($items as $item){
                                if(trim($item) != "") echo "<li class='text-dark fw-semibold'>" . htmlspecialchars(trim($item)) . "</li>";
                            }
                            ?>
                        </ul>
                    </td>
                    <td class="text-center fw-bold align-middle fs-5"><?= $order['quantity'] ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Financial Breakdown -->
        <div class="row g-4">
            <!-- Expenses Side -->
            <div class="col-md-6">
                <div class="financial-box h-100 border-danger border-opacity-25">
                    <div class="section-title text-danger">Operating Expenses</div>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Items Cost:</span>
                        <span class="fw-semibold">৳ <?= number_format($order['cost_price'], 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery Paid:</span>
                        <span class="fw-semibold">৳ <?= number_format($order['delivery_cost'], 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Marketing Allocation:</span>
                        <span class="fw-semibold">৳ <?= number_format($order['marketing_cost'], 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Payment Gateway Fee:</span>
                        <span class="fw-semibold">৳ <?= number_format($calculated_fee, 2) ?></span>
                    </div>
                    
                    <div class="d-flex justify-content-between total-row text-danger">
                        <span>Total Expenses:</span>
                        <span>৳ <?= number_format($total_expenses, 2) ?></span>
                    </div>
                </div>
            </div>

            <!-- Revenue Side -->
            <div class="col-md-6">
                <div class="financial-box h-100 border-success border-opacity-25">
                    <div class="section-title text-success">Revenue Breakdown</div>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Items Selling Price:</span>
                        <span class="fw-semibold">৳ <?= number_format($order['selling_price'], 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Delivery Charged:</span>
                        <span class="fw-semibold">৳ <?= number_format($order['delivery_charge'], 2) ?></span>
                    </div>
                    
                    <?php if($calculated_discount > 0): ?>
                    <div class="d-flex justify-content-between mb-2 text-danger">
                        <span>Discount Applied:</span>
                        <span>- ৳ <?= number_format($calculated_discount, 2) ?></span>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between total-row text-success">
                        <span>Gross Revenue:</span>
                        <span>৳ <?= number_format($order['total_selling'], 2) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Net Profit Bottom Bar -->
        <?php 
            $profitColor = ($order['net_profit'] >= 0) ? 'bg-primary' : 'bg-danger'; 
            $profitText = ($order['net_profit'] >= 0) ? 'NET PROFIT' : 'NET LOSS';
        ?>
        <div class="mt-4 p-4 rounded-3 text-white d-flex justify-content-between align-items-center <?= $profitColor ?>">
            <h5 class="m-0 fw-bold"><?= $profitText ?></h5>
            <h3 class="m-0 fw-bold">৳ <?= number_format($order['net_profit'], 2) ?></h3>
        </div>

    </div>
</div>

</body>
</html>