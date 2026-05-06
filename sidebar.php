<?php 
// Get the current file name to highlight the active menu item
$currentPage = basename($_SERVER['PHP_SELF']); 
?>

<style>
    /* =========================================
       SIDEBAR STYLING
       ========================================= */
    .sidebar {
        min-width: 260px;
        max-width: 260px;
        background: #1e1e2d; 
        color: #b5b5c3;
        min-height: 100vh;
        max-height: 100vh; /* Prevents sidebar from growing past screen */
        transition: all 0.3s ease-in-out;
        position: fixed;
        z-index: 100;
        top: 0;
        left: 0;
        display: flex;
        flex-direction: column;
        box-shadow: 4px 0 10px rgba(0, 0, 0, 0.1);
    }

    .sidebar .sidebar-header {
        padding: 24px 20px;
        background: #1a1a27;
        text-align: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        flex-shrink: 0; /* Keeps header from shrinking */
    }

    .sidebar .sidebar-header h4 {
        color: #ffffff;
        font-weight: 800;
        margin: 0;
        letter-spacing: 1px;
        font-size: 22px;
    }

    .sidebar .sidebar-header span {
        color: #009ef7;
    }

    /* THE FIX: Makes the menu section scrollable if it gets too long */
    .sidebar ul.components {
        padding: 20px 0;
        flex-grow: 1;
        margin: 0;
        overflow-y: auto; 
    }

    /* Custom dark scrollbar for the sidebar */
    .sidebar ul.components::-webkit-scrollbar {
        width: 6px;
    }
    .sidebar ul.components::-webkit-scrollbar-track {
        background: transparent;
    }
    .sidebar ul.components::-webkit-scrollbar-thumb {
        background: #323248; 
        border-radius: 10px;
    }
    .sidebar ul.components::-webkit-scrollbar-thumb:hover {
        background: #4a4a6a; 
    }

    .sidebar ul li {
        padding: 4px 16px;
    }

    .sidebar ul li a {
        padding: 12px 15px;
        font-size: 15px;
        font-weight: 500;
        display: flex;
        align-items: center;
        color: #a1a5b7;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.2s ease;
    }

    .sidebar ul li a i {
        width: 25px;
        font-size: 18px;
        margin-right: 12px;
        text-align: center;
        color: #6d6d80;
        transition: all 0.2s ease;
    }

    .sidebar ul li a:hover, 
    .sidebar ul li.active a {
        color: #ffffff;
        background: #2b2b40;
    }

    .sidebar ul li a:hover i, 
    .sidebar ul li.active a i {
        color: #009ef7;
    }

    .sidebar-footer {
        padding: 20px;
        border-top: 1px solid rgba(255, 255, 255, 0.05);
        background: #1e1e2d;
        flex-shrink: 0; /* Keeps footer glued to bottom */
    }

    .sidebar-footer .btn-outline-danger {
        border-color: rgba(241, 65, 108, 0.3);
        color: #f1416c;
        font-weight: 600;
    }

    .sidebar-footer .btn-outline-danger:hover {
        background-color: #f1416c;
        color: #ffffff;
        border-color: #f1416c;
    }
    
    .nav-divider {
        font-size: 11px;
        text-transform: uppercase;
        color: #565674;
        font-weight: 700;
        letter-spacing: 1px;
        margin: 15px 0 5px 20px;
    }
</style>

<nav class="sidebar">
    <div class="sidebar-header">
        <h4>UKRBD <span>.COM</span></h4>
    </div>

    <ul class="list-unstyled components">
        <!-- Main -->
        <li class="<?= ($currentPage == 'index.php') ? 'active' : ''; ?>">
            <a href="index.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
        </li>

        <div class="nav-divider">Orders</div>
        <li class="<?= ($currentPage == 'orders.php') ? 'active' : ''; ?>">
            <a href="orders.php"><i class="fa-solid fa-cart-shopping"></i> Manage Orders</a>
        </li>
        <li class="<?= ($currentPage == 'add_order.php') ? 'active' : ''; ?>">
            <a href="add_order.php"><i class="fa-solid fa-plus-circle"></i> Add Order</a>
        </li>

        <div class="nav-divider">Products</div>
        <li class="<?= ($currentPage == 'list_products.php') ? 'active' : ''; ?>">
            <a href="list_products.php"><i class="fa-solid fa-box-open"></i> Product List</a>
        </li>
        <li class="<?= ($currentPage == 'add_product.php') ? 'active' : ''; ?>">
            <a href="add_product.php"><i class="fa-solid fa-square-plus"></i> Add Product</a>
        </li>

        <div class="nav-divider">People</div>
        <li class="<?= ($currentPage == 'customers.php') ? 'active' : ''; ?>">
            <a href="customers.php"><i class="fa-solid fa-address-book"></i> Customers</a>
        </li>
        <li class="<?= ($currentPage == 'users.php') ? 'active' : ''; ?>">
            <a href="users.php"><i class="fa-solid fa-users-gear"></i> Manage Users</a>
        </li>
        <li class="<?= ($currentPage == 'add_user.php') ? 'active' : ''; ?>">
            <a href="add_user.php"><i class="fa-solid fa-user-plus"></i> Add User</a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <a href="logout.php" class="btn btn-outline-danger w-100">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    </div>
</nav>