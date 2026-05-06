<?php
session_start();
include "db.php"; 

// 🔒 Login protection
if(!isset($_SESSION['user'])){
    header("Location:login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Order - UKRBD PRO</title>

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
        .section-title { font-size: 16px; font-weight: 700; color: #181c32; margin-bottom: 16px; text-transform: uppercase; letter-spacing: 0.5px; }

        .item-row { background-color: #ffffff; border: 1px solid #e4e6ef; border-radius: 10px; padding: 20px; position: relative; transition: all 0.3s ease; }
        .item-row:hover { box-shadow: 0 4px 10px rgba(0,0,0,0.04); border-color: #d1d5db; }
        .remove-btn { position: absolute; top: -12px; right: -12px; width: 28px; height: 28px; border-radius: 50%; padding: 0; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        
        .searchResult { max-height: 250px; overflow-y: auto; border-radius: 0 0 8px 8px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.15); z-index: 1000; top: 100%; display: none; margin-top: -5px; }
        .search-item { cursor: pointer; border-left: 3px solid transparent; transition: all 0.2s; }
        .search-item:hover { background-color: #f1faff; border-left-color: #009ef7; }
        
        #paymentFeeContainer { transition: opacity 0.3s ease; }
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
                <h4 class="m-0 text-dark fw-bold">Create New Order</h4>
            </div>
            <div class="user-profile">
                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>
        </div>

        <div class="container-fluid px-4 mb-5">

            <div class="card border-0 shadow-sm rounded-3" style="max-width: 1000px;">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold text-dark"><i class="fa-solid fa-cart-plus text-primary me-2"></i> Order Details</h5>
                </div>
                
                <div class="card-body p-4">
                    <form action="save_order.php" method="POST">
                        
                        <div class="row g-4 mb-4">
                            <div class="col-md-3">
                                <label class="form-label">Order Date <span class="text-danger">*</span></label>
                                <input name="order_date" type="date" class="form-control" required value="<?= date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Order Number</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-hashtag"></i></span>
                                    <input name="order_no" type="text" class="form-control with-icon" placeholder="e.g. ORD-1001">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Order Status</label>
                                <select name="order_status" class="form-select fw-semibold text-dark">
                                    <option value="Pending" selected>⏳ Pending</option>
                                    <option value="Confirmed">✅ Confirmed</option>
                                    <option value="Delivered">🚚 Delivered</option>
                                    <option value="Cancelled">❌ Cancelled</option>
                                    <option value="Returned">🔄 Returned</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Delivery Partner</label>
                                <select name="delivery_partner" class="form-select text-dark">
                                    <option value="">-- Select Courier --</option>
                                    <option value="RedX">RedX</option>
                                    <option value="Pathao">Pathao</option>
                                    <option value="Steadfast">Steadfast</option>
                                    <option value="eCourier">eCourier</option>
                                    <option value="Paperfly">Paperfly</option>
                                    <option value="Own Delivery">Own Delivery</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Customer Name</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                                    <input name="customer_name" type="text" class="form-control with-icon" placeholder="Full Name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Number</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
                                    <input name="contact_no" type="text" class="form-control with-icon" placeholder="Phone Number">
                                </div>
                            </div>
                        </div>

                        <hr class="text-muted my-4" style="opacity: 0.15;">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="section-title mb-0">Products in Order</h6>
                            <button type="button" class="btn btn-sm btn-primary fw-semibold" onclick="addItemRow()">
                                <i class="fa-solid fa-plus"></i> Add Item
                            </button>
                        </div>

                        <div id="itemsContainer">
                            <div class="item-row mb-4">
                                <button type="button" class="btn btn-danger remove-btn d-none" onclick="removeItemRow(this)">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                                
                                <div class="row g-3">
                                    <div class="col-md-4 position-relative">
                                        <label class="form-label">Search Product</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                            <input name="product_items[]" type="text" class="form-control product-input border-start-0 ps-0" placeholder="Type name or SKU..." autocomplete="off" onkeyup="searchProduct(this)" required>
                                        </div>
                                        <div class="searchResult list-group position-absolute w-100"></div>
                                    </div>
                                    
                                    <div class="col-md-2">
                                        <label class="form-label">Qty</label>
                                        <input name="quantity[]" type="number" class="form-control text-center qty-input" value="1" min="1" required oninput="updateRowMath(this, 'qty')">
                                    </div>
                                    
                                    <!-- STATIC COST SECTION -->
                                    <div class="col-md-2">
                                        <label class="form-label">Purchase Cost</label>
                                        <div class="p-2 bg-light border rounded text-center">
                                            <div class="text-muted fw-semibold" style="font-size:12px;">Unit: ৳ <span class="unit-cost-display">0.00</span></div>
                                            <div class="text-danger fw-bold mt-1" style="font-size:14px;">Total: ৳ <span class="row-total-cost">0.00</span></div>
                                        </div>
                                        <!-- Hidden input saves the UNIT cost securely to DB -->
                                        <input type="hidden" name="cost_price[]" class="cost-input" value="0">
                                    </div>
                                    
                                    <!-- DYNAMIC SELLING SECTION -->
                                    <div class="col-md-2">
                                        <label class="form-label">Unit Sell Price <span class="text-danger">*</span></label>
                                        <input name="selling_price[]" type="number" step="0.01" class="form-control unit-sell-input" placeholder="0.00" required oninput="updateRowMath(this, 'unit_sell')">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Total Sell Price</label>
                                        <!-- No name attribute needed here since DB auto-multiplies Unit Sell * Qty anyway -->
                                        <input type="number" step="0.01" class="form-control total-sell-input bg-success bg-opacity-10 border-success fw-bold text-success" placeholder="0.00" oninput="updateRowMath(this, 'total_sell')">
                                    </div>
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
                                    <select name="payment_method" id="paymentMethod" class="form-select with-icon" onchange="togglePaymentFee()">
                                        <option value="">-- Select Method --</option> 
                                        <option value="Cash on Delivery">Cash on Delivery (COD)</option>
                                        <option value="bKash">bKash</option>
                                        <option value="Nagad">Nagad</option>
                                        <option value="Rocket">Rocket</option>
                                        <option value="Bank Transfer">Bank Transfer</option>
                                        <option value="Credit Card">Credit / Debit Card</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4" id="paymentFeeContainer" style="display: none;">
                                <label class="form-label text-warning" id="feeLabelText">Processing/COD Fee</label>
                                <div class="input-group">
                                    <select name="payment_fee_type" id="paymentFeeType" class="form-select bg-warning bg-opacity-10 border-warning text-warning fw-bold" style="max-width: 100px;">
                                        <option value="percentage">%</option>
                                        <option value="flat">৳ Flat</option>
                                    </select>
                                    <input name="payment_fee_amount" id="paymentFeeInput" type="number" step="0.01" class="form-control border-warning" placeholder="e.g. 1.0">
                                </div>
                            </div>

                            <div class="col-md-4 d-none d-md-block" id="spacerCol"></div>

                            <div class="col-md-3">
                                <label class="form-label text-danger">Total Discount</label>
                                <div class="input-group">
                                    <select name="discount_type" class="form-select bg-danger bg-opacity-10 border-danger text-danger fw-bold" style="max-width: 80px;">
                                        <option value="flat">৳</option>
                                        <option value="percentage">%</option>
                                    </select>
                                    <input name="discount" type="number" step="0.01" class="form-control border-danger" placeholder="0.00">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Marketing Cost</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input name="marketing_cost" type="number" step="0.01" class="form-control" placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Delivery Charge</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input name="delivery_charge" type="number" step="0.01" class="form-control" placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Delivery Cost</label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input name="delivery_cost" type="number" step="0.01" class="form-control" placeholder="0.00">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-5">
                            <a href="orders.php" class="btn btn-light px-4 py-2 fw-semibold border">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-2"></i> Save Order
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
// --- TWO-WAY INLINE MATH LOGIC ---
function updateRowMath(element, trigger) {
    let row = element.closest('.item-row');
    
    let qty = parseFloat(row.querySelector('.qty-input').value) || 0;
    let unitCost = parseFloat(row.querySelector('.cost-input').value) || 0; // Fetches the hidden base cost

    let unitSellInput = row.querySelector('.unit-sell-input');
    let totalSellInput = row.querySelector('.total-sell-input');

    // 1. Always update Total Cost display based on quantity
    row.querySelector('.row-total-cost').innerText = (unitCost * qty).toFixed(2);

    // 2. Handle Selling Price Two-Way Binding
    if (trigger === 'qty' || trigger === 'unit_sell') {
        // If they change Qty or Unit Sell, update the Total Sell box
        let unitSell = parseFloat(unitSellInput.value) || 0;
        totalSellInput.value = (unitSell * qty).toFixed(2);
    } else if (trigger === 'total_sell') {
        // If they manually type a new Total Sell, update the Unit Sell box
        let totalSell = parseFloat(totalSellInput.value) || 0;
        if (qty > 0) {
            unitSellInput.value = (totalSell / qty).toFixed(2);
        }
    }
}

// --- AJAX LIVE SEARCH LOGIC ---
function searchProduct(inputElement) {
    let query = inputElement.value;
    let row = inputElement.closest('.item-row');
    let resultBox = row.querySelector(".searchResult");

    if (query.length < 1) {
        resultBox.innerHTML = "";
        resultBox.style.display = "none";
        return;
    }

    fetch("search_products.php?q=" + encodeURIComponent(query))
        .then(res => res.json())
        .then(data => {
            let html = "";
            if (data.length > 0) {
                data.forEach(item => {
                    let skuText = item.sku ? `SKU: ${item.sku}` : 'No SKU';
                    html += `
                    <a href="javascript:void(0)" class="list-group-item list-group-item-action search-item"
                       data-name="${item.product_name.replace(/"/g, '&quot;')}" 
                       data-cost="${item.cost_price}" 
                       data-selling="${item.selling_price}"
                       onclick="selectProduct(this)">
                       <div class="d-flex justify-content-between align-items-center">
                           <div>
                               <b class="text-dark">${item.product_name}</b><br>
                               <small class="text-muted"><i class="fa-solid fa-barcode me-1"></i> ${skuText}</small>
                           </div>
                           <div class="text-success fw-bold">৳${item.selling_price}</div>
                       </div>
                    </a>`;
                });
            } else {
                html = `<div class="list-group-item text-muted text-center py-3">No products found</div>`;
            }
            resultBox.innerHTML = html;
            resultBox.style.display = "block";
        })
        .catch(error => console.error('Error fetching data:', error));
}

function selectProduct(clickedLink) {
    let name = clickedLink.getAttribute('data-name');
    let cost = parseFloat(clickedLink.getAttribute('data-cost')) || 0;
    let selling = parseFloat(clickedLink.getAttribute('data-selling')) || 0;
    
    let row = clickedLink.closest('.item-row');
    
    let costInput = row.querySelector('.cost-input');
    let unitCostDisplay = row.querySelector('.unit-cost-display');
    let unitSellInput = row.querySelector('.unit-sell-input');

    // Fill the inputs and static displays
    row.querySelector('.product-input').value = name;
    
    costInput.value = cost; // Saves securely to hidden input
    unitCostDisplay.innerText = cost.toFixed(2); // Shows cleanly on screen
    unitSellInput.value = selling.toFixed(2);

    // Trigger math to update all totals
    updateRowMath(unitSellInput, 'unit_sell');

    // Hide search results
    let resultBox = row.querySelector(".searchResult");
    resultBox.innerHTML = "";
    resultBox.style.display = "none";
}

document.addEventListener('click', function(event) {
    if (!event.target.closest('.position-relative')) {
        let allResultBoxes = document.querySelectorAll('.searchResult');
        allResultBoxes.forEach(box => {
            box.style.display = 'none';
        });
    }
});

// --- DYNAMIC ROWS LOGIC ---
function addItemRow() {
    let container = document.getElementById('itemsContainer');
    let firstRow = container.querySelector('.item-row');
    let newRow = firstRow.cloneNode(true);
    
    let inputs = newRow.querySelectorAll('input');
    inputs.forEach(input => {
        if (input.type === "number" && input.name === "quantity[]") {
            input.value = "1"; 
        } else {
            input.value = ""; 
        }
    });

    // Reset static displays on new row
    newRow.querySelector('.unit-cost-display').innerText = "0.00";
    newRow.querySelector('.row-total-cost').innerText = "0.00";

    newRow.querySelector('.searchResult').innerHTML = "";
    newRow.querySelector('.searchResult').style.display = "none";
    newRow.querySelector('.remove-btn').classList.remove('d-none');

    container.appendChild(newRow);
}

function removeItemRow(btnElement) {
    let row = btnElement.closest('.item-row');
    row.remove();
}

// --- TOGGLE PAYMENT FEE VISIBILITY ---
function togglePaymentFee() {
    let method = document.getElementById("paymentMethod").value;
    let feeContainer = document.getElementById("paymentFeeContainer");
    let spacerCol = document.getElementById("spacerCol");
    let feeInput = document.getElementById("paymentFeeInput");
    let feeLabel = document.getElementById("feeLabelText");
    let feeType = document.getElementById("paymentFeeType");

    feeContainer.style.display = "none";
    spacerCol.style.display = "block";

    if (method === "Cash on Delivery") {
        feeContainer.style.display = "block";
        spacerCol.style.display = "none";
        feeLabel.innerHTML = '<i class="fa-solid fa-truck me-1"></i> Courier COD Charge';
        feeType.value = "percentage"; 
        feeInput.placeholder = "e.g. 1.0 (Percentage)";
    } else if (method === "bKash" || method === "Nagad" || method === "Rocket") {
        feeContainer.style.display = "block";
        spacerCol.style.display = "none";
        feeLabel.innerHTML = '<i class="fa-solid fa-mobile-screen me-1"></i> Gateway/Cashout Fee';
        feeType.value = "percentage"; 
        feeInput.placeholder = "e.g. 1.85 (Percentage)";
    } else if (method === "Credit Card") {
        feeContainer.style.display = "block";
        spacerCol.style.display = "none";
        feeLabel.innerHTML = '<i class="fa-solid fa-credit-card me-1"></i> Bank Gateway Fee';
        feeType.value = "percentage"; 
        feeInput.placeholder = "e.g. 2.5 (Percentage)";
    } 
}
document.addEventListener("DOMContentLoaded", togglePaymentFee);

</script>

</body>
</html>