<?php
// Determine the correct relative path to root directory
// Since this file resides in includes/, we can check the parent folder of the script calling it
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$prefix = './';
if ($current_dir === 'admin' || $current_dir === 'farmer') {
    $prefix = '../';
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " - " . APP_NAME : APP_NAME; ?></title>
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo $prefix; ?>images/favicon.ico">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables Integration CSS -->
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?php echo $prefix; ?>css/style.css" rel="stylesheet">
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?php echo $prefix; ?>index.php">
            <i class="fa-solid fa-seedling me-2 text-warning"></i><span>Agri</span>SeedHub System
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <!-- Guest Navigation -->
                <?php if (!isset($_SESSION['admin_id']) && !isset($_SESSION['farmer_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>index.php#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>index.php#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>index.php#services">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>index.php#categories">Seed Categories</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>index.php#contact">Contact</a>
                    </li>
                    <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                        <div class="dropdown">
                            <button class="btn btn-secondary-custom dropdown-toggle btn-sm" type="button" id="loginDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-right-to-bracket me-1"></i> Login
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow" aria-labelledby="loginDropdown">
                                <li><a class="dropdown-menu-item dropdown-item py-2" href="<?php echo $prefix; ?>farmer/login.php"><i class="fa-solid fa-user me-2 text-success"></i>Farmer Login</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-menu-item dropdown-item py-2" href="<?php echo $prefix; ?>admin/login.php"><i class="fa-solid fa-user-shield me-2 text-danger"></i>Admin Login</a></li>
                            </ul>
                        </div>
                    </li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a class="btn btn-outline-light btn-sm" href="<?php echo $prefix; ?>farmer/register.php">
                            <i class="fa-solid fa-user-plus me-1"></i> Register
                        </a>
                    </li>

                <!-- Farmer Navigation -->
                <?php elseif (isset($_SESSION['farmer_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>farmer/index.php"><i class="fa-solid fa-chart-line me-1"></i> Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>farmer/seeds.php"><i class="fa-solid fa-leaf me-1"></i> Seed Catalog</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="<?php echo $prefix; ?>farmer/cart.php">
                            <i class="fa-solid fa-cart-shopping me-1 text-warning"></i> Cart
                            <?php $nav_cart_count = get_cart_count(); ?>
                            <span class="badge bg-warning text-dark rounded-pill ms-1" id="nav-cart-badge" style="<?php echo $nav_cart_count > 0 ? '' : 'display:none;'; ?>"><?php echo $nav_cart_count; ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>farmer/history.php"><i class="fa-solid fa-history me-1"></i> Order History</a>
                    </li>
                    <li class="nav-item dropdown ms-lg-3">
                        <a class="nav-link dropdown-toggle text-warning" href="#" id="farmerDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-user-circle me-1"></i> Welcome, <?php echo htmlspecialchars($_SESSION['farmer_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow" aria-labelledby="farmerDropdown">
                            <li><a class="dropdown-item py-2" href="<?php echo $prefix; ?>farmer/profile.php"><i class="fa-solid fa-user-cog me-2 text-success"></i> My Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="<?php echo $prefix; ?>farmer/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
                        </ul>
                    </li>

                <!-- Admin Navigation -->
                <?php elseif (isset($_SESSION['admin_id'])): 
                    $header_low_stock_cnt = 0;
                    if (isset($pdo)) {
                        try {
                            $header_low_stock_cnt = $pdo->query("SELECT COUNT(*) FROM stock WHERE current_stock <= low_stock_threshold")->fetchColumn() ?? 0;
                        } catch (Exception $e) {}
                    }
                ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>admin/index.php"><i class="fa-solid fa-gauge me-1"></i> Admin Panel</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>admin/manage_farmers.php"><i class="fa-solid fa-users me-1"></i> Farmers</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>admin/manage_seeds.php"><i class="fa-solid fa-seedling me-1"></i> Seeds</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $prefix; ?>admin/manage_stock.php">
                            <i class="fa-solid fa-boxes-stacked me-1"></i> Stock
                            <?php if ($header_low_stock_cnt > 0): ?>
                                <span class="badge bg-danger rounded-pill ms-1"><i class="fa-solid fa-bell me-1"></i><?php echo $header_low_stock_cnt; ?> Low</span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="adminManageDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-tasks me-1"></i> Manage
                        </a>
                        <ul class="dropdown-menu border-0 shadow" aria-labelledby="adminManageDropdown">
                            <li><a class="dropdown-item py-2" href="<?php echo $prefix; ?>admin/manage_stock.php"><i class="fa-solid fa-boxes-stacked me-2 text-warning"></i> Stock Management <?php if ($header_low_stock_cnt > 0): ?><span class="badge bg-danger ms-1"><?php echo $header_low_stock_cnt; ?> Low</span><?php endif; ?></a></li>
                            <li><a class="dropdown-item py-2" href="<?php echo $prefix; ?>admin/manage_orders.php"><i class="fa-solid fa-shopping-cart me-2 text-info"></i> Orders</a></li>
                            <li><a class="dropdown-item py-2" href="<?php echo $prefix; ?>admin/reports.php"><i class="fa-solid fa-file-invoice-dollar me-2 text-success"></i> Reports</a></li>
                            <li><a class="dropdown-item py-2" href="<?php echo $prefix; ?>admin/settings.php"><i class="fa-solid fa-sliders me-2 text-warning"></i> Settings</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown ms-lg-3">
                        <a class="nav-link dropdown-toggle text-warning" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-user-shield me-1"></i> Admin (<?php echo htmlspecialchars($_SESSION['admin_username']); ?>)
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow" aria-labelledby="adminDropdown">
                            <li><a class="dropdown-item py-2 text-danger" href="<?php echo $prefix; ?>admin/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container my-4">
    <!-- Flash Messages -->
    <?php echo flash('success'); ?>
    <?php echo flash('error'); ?>
</div>
