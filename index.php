<?php
session_start();
include "db.php"; 

// 🔒 Login protection
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

// 🧮 1. INITIALIZE DASHBOARD VARIABLES
$total_orders = 0;
$total_sales = 0;
$total_income = 0;
$total_net_profit = 0;

$delivery_stats = []; 
$total_delivery_expense = 0;

$payment_stats = [];
$total_payment_expense = 0;

$status_counts = [
    'Pending' => 0,
    'Confirmed' => 0, 
    'Delivered' => 0, 
    'Cancelled' => 0, 
    'Returned' => 0
];

// 📦 2. FETCH AND CALCULATE ALL DATA
$res = $conn->query("SELECT * FROM orders");

if ($res && $res->num_rows > 0) {
    while($row = $res->fetch_assoc()) {
        $total_orders++;
        $total_sales += $row['total_selling'];
        $total_net_profit += $row['net_profit'];

        // Calculate exact Payment Fee
        $fee = 0;
        if ($row['payment_fee_amount'] > 0) {
            if ($row['payment_fee_type'] == 'percentage') {
                $fee = ($row['total_selling'] * $row['payment_fee_amount']) / 100;
            } else {
                $fee = $row['payment_fee_amount'];
            }
        }

        // Calculate "Total Income" (Sales minus Delivery Cost & Payment Fees)
        $income = $row['total_selling'] - $row['delivery_cost'] - $fee;
        $total_income += $income;

        // 🚚 Group Delivery Costs, Counts & Processed Amounts
        $dp = !empty($row['delivery_partner']) ? trim($row['delivery_partner']) : 'Unassigned';
        if (!isset($delivery_stats[$dp])) {
            $delivery_stats[$dp] = ['cost' => 0, 'count' => 0, 'processed_amount' => 0];
        }
        $delivery_stats[$dp]['cost'] += $row['delivery_cost'];
        $delivery_stats[$dp]['count']++;
        $delivery_stats[$dp]['processed_amount'] += $row['total_selling'];
        $total_delivery_expense += $row['delivery_cost'];

        // 💳 Group Payment Costs, Counts & Processed Amounts
        $pm = !empty($row['payment_method']) ? trim($row['payment_method']) : 'Unassigned';
        if (!isset($payment_stats[$pm])) {
            $payment_stats[$pm] = ['cost' => 0, 'count' => 0, 'processed_amount' => 0];
        }
        $payment_stats[$pm]['cost'] += $fee;
        $payment_stats[$pm]['count']++;
        $payment_stats[$pm]['processed_amount'] += $row['total_selling'];
        $total_payment_expense += $fee;

        // Group Statuses
        $st = $row['order_status'];
        if (isset($status_counts[$st])) {
            $status_counts[$st]++;
        }
    }
}

// 🎨 Helper Functions: Fetch Actual Logos from the 'logos' folder
function getDeliveryLogo($partner) {
    $partner = strtolower($partner);
    $logos = [
        'redx' => 'redx.png',
        'pathao' => 'pathao.png',
        'steadfast' => 'steadfast.png',
        'ecourier' => 'ecourier.png',
        'paperfly' => 'paperfly.png',
        'own' => 'own_delivery.png' 
    ];
    
    foreach($logos as $key => $filename) {
        if(strpos($partner, $key) !== false) {
            return '<img src="logos/' . $filename . '" class="partner-logo" alt="'.$partner.'" onerror="this.outerHTML=\'<div class=\\\'partner-icon bg-secondary text-white\\\'><i class=\\\'fa-solid fa-truck-fast\\\'></i></div>\'">';
        }
    }
    return '<div class="partner-icon bg-secondary text-white"><i class="fa-solid fa-box"></i></div>';
}

function getPaymentLogo($method) {
    $method = strtolower($method);
    $logos = [
        'bkash' => 'bkash.png',
        'nagad' => 'nagad.png',
        'rocket' => 'rocket.png', 
        'bank' => 'bank.png',     
        'cash' => 'cod.png',
        'cod' => 'cod.png',
        'credit' => 'card.png',   
        'card' => 'card.png'
    ];

    foreach($logos as $key => $filename) {
        if(strpos($method, $key) !== false) {
            return '<img src="logos/' . $filename . '" class="partner-logo" alt="'.$method.'" onerror="this.outerHTML=\'<div class=\\\'partner-icon bg-dark text-white\\\'><i class=\\\'fa-solid fa-money-check-dollar\\\'></i></div>\'">';
        }
    }
    
    return '<div class="partner-icon bg-secondary text-white"><i class="fa-solid fa-credit-card"></i></div>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - UKRBD PRO</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        .wrapper { display: flex; width: 100%; align-items: stretch; }
        .main-content { width: calc(100% - 260px); margin-left: 260px; min-height: 100vh; transition: all 0.3s; }
        .top-navbar { background: #ffffff; padding: 15px 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        /* Dashboard Card Styles */
        .dash-card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); transition: transform 0.2s; }
        .dash-card:hover { transform: translateY(-3px); }
        .icon-box { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
        
        /* Image Logo & Icon Styles */
        .partner-logo { width: 50px; height: 50px; object-fit: contain; border-radius: 8px; border: 1px solid #f1f1f4; padding: 4px; background: #ffffff; flex-shrink: 0; }
        .partner-icon { width: 50px; height: 50px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; flex-shrink: 0; }
        
        .list-group-item { border-color: #f1f1f4; padding: 16px 20px; transition: background 0.2s; }
        .list-group-item:hover { background-color: #f9f9f9; }
        
        .section-title { font-size: 16px; font-weight: 700; color: #181c32; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 20px; }
        .fs-7 { font-size: 0.85rem; }
    </style>
</head>
<body>

<div class="wrapper">
    
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        
        <div class="top-navbar">
            <h4 class="m-0 text-dark fw-bold">Analytics Dashboard</h4>
            <div class="d-flex align-items-center gap-10 font-weight-bold text-dark">
                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>
        </div>

        <div class="container-fluid px-4 mb-5">
            
            <!-- 📊 ROW 1: THE BIG 4 METRICS -->
            <div class="row g-4 mb-5">
                
                <div class="col-xl-3 col-sm-6">
                    <div class="card dash-card h-100 p-4">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted fw-semibold mb-2">Total Orders</div>
                                <h3 class="fw-bold text-dark m-0"><?= number_format($total_orders) ?></h3>
                            </div>
                            <div class="icon-box bg-primary bg-opacity-10 text-primary">
                                <i class="fa-solid fa-box-open"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card dash-card h-100 p-4">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted fw-semibold mb-2">Gross Sales (Revenue)</div>
                                <h3 class="fw-bold text-dark m-0">৳ <?= number_format($total_sales, 2) ?></h3>
                            </div>
                            <div class="icon-box bg-info bg-opacity-10 text-info">
                                <i class="fa-solid fa-chart-line"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card dash-card h-100 p-4" title="Sales minus Delivery Costs & Payment Fees">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted fw-semibold mb-2">Total Income</div>
                                <h3 class="fw-bold text-dark m-0">৳ <?= number_format($total_income, 2) ?></h3>
                            </div>
                            <div class="icon-box bg-success bg-opacity-10 text-success">
                                <i class="fa-solid fa-wallet"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="card dash-card h-100 p-4">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted fw-semibold mb-2">Net Profit</div>
                                <?php $profitClass = ($total_net_profit >= 0) ? 'text-success' : 'text-danger'; ?>
                                <h3 class="fw-bold <?= $profitClass ?> m-0">৳ <?= number_format($total_net_profit, 2) ?></h3>
                            </div>
                            <div class="icon-box bg-warning bg-opacity-10 text-warning">
                                <i class="fa-solid fa-piggy-bank"></i>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- 💸 ROW 2: EXPENSE BREAKDOWNS WITH IMAGES & TRANSACTION TOTALS -->
            <h5 class="section-title"><i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i> Expense Breakdown</h5>
            <div class="row g-4 mb-5">
                
                <!-- Delivery Costs -->
                <div class="col-md-6">
                    <div class="card dash-card h-100">
                        <div class="card-header bg-white border-bottom-0 pt-4 pb-2 px-4">
                            <h6 class="fw-bold text-dark m-0">Delivery Partner Costs</h6>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <?php foreach($delivery_stats as $partner => $data): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center gap-3">
                                            <?= getDeliveryLogo($partner) ?>
                                            <div>
                                                <div class="fw-bold text-dark mb-0"><?= htmlspecialchars($partner) ?></div>
                                                <div class="text-muted fs-7">
                                                    Orders: <span class="fw-bold text-primary"><?= number_format($data['count']) ?></span> 
                                                    <span class="text-danger">(<?= number_format($data['processed_amount']) ?>)</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="text-muted fs-7 mb-1">Delivery Cost</div>
                                            <div class="text-danger fw-bold fs-5">৳ <?= number_format($data['cost'], 2) ?></div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                                <?php if(empty($delivery_stats)): ?>
                                    <li class="list-group-item text-muted justify-content-center py-4">No delivery data found.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <div class="card-footer bg-light border-top p-3 px-4 d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark text-uppercase fs-7">Total Delivery Cost</span>
                            <span class="fw-bold text-danger fs-5">৳ <?= number_format($total_delivery_expense, 2) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Payment Costs -->
                <div class="col-md-6">
                    <div class="card dash-card h-100">
                        <div class="card-header bg-white border-bottom-0 pt-4 pb-2 px-4">
                            <h6 class="fw-bold text-dark m-0">Payment Gateway Fees</h6>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <?php foreach($payment_stats as $method => $data): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center gap-3">
                                            <?= getPaymentLogo($method) ?>
                                            <div>
                                                <div class="fw-bold text-dark mb-0"><?= htmlspecialchars($method) ?></div>
                                                <div class="text-muted fs-7">
                                                    Transactions: <span class="fw-bold text-primary"><?= number_format($data['count']) ?></span> 
                                                    <span class="text-danger">(<?= number_format($data['processed_amount']) ?>)</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="text-muted fs-7 mb-1">Fees Deducted</div>
                                            <div class="text-danger fw-bold fs-5">৳ <?= number_format($data['cost'], 2) ?></div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                                <?php if(empty($payment_stats)): ?>
                                    <li class="list-group-item text-muted justify-content-center py-4">No payment data found.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <div class="card-footer bg-light border-top p-3 px-4 d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark text-uppercase fs-7">Total Gateway Fees</span>
                            <span class="fw-bold text-danger fs-5">৳ <?= number_format($total_payment_expense, 2) ?></span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- 📋 ROW 3: ORDER STATUS BREAKDOWN -->
            <h5 class="section-title"><i class="fa-solid fa-chart-pie text-primary me-2"></i> Order Status Breakdown</h5>
            <div class="row g-4 mb-5">
                
                <div class="col-md-3 col-6">
                    <div class="card dash-card text-center p-4 border-top border-4 border-warning">
                        <div class="text-muted fw-semibold mb-2">Pending Orders</div>
                        <h2 class="fw-bold text-dark m-0"><?= number_format($status_counts['Pending']) ?></h2>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="card dash-card text-center p-4 border-top border-4 border-primary">
                        <div class="text-muted fw-semibold mb-2">Awaiting Processing</div>
                        <h2 class="fw-bold text-dark m-0"><?= number_format($status_counts['Confirmed']) ?></h2>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="card dash-card text-center p-4 border-top border-4 border-success">
                        <div class="text-muted fw-semibold mb-2">Successfully Fulfilled</div>
                        <h2 class="fw-bold text-dark m-0"><?= number_format($status_counts['Delivered']) ?></h2>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="card dash-card text-center p-4 border-top border-4 border-danger">
                        <div class="text-muted fw-semibold mb-2">Failed / Returned</div>
                        <?php $failed_total = $status_counts['Cancelled'] + $status_counts['Returned']; ?>
                        <h2 class="fw-bold text-dark m-0"><?= number_format($failed_total) ?></h2>
                    </div>
                </div>

            </div>

        </div> 
    </div> 

</div> 

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>