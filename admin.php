<?php
session_start();
include 'config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: login.php');
    exit();
}
$users_count = 0;
$products_count = 0;
$orders_count = 0;

// Count users
$user_sql = "SELECT COUNT(*) as count FROM users";
$user_result = $conn->query($user_sql);
if ($user_result->num_rows > 0) {
    $users_count = $user_result->fetch_assoc()['count'];
}

// Count products
$product_sql = "SELECT COUNT(*) as count FROM products";
$product_result = $conn->query($product_sql);
if ($product_result->num_rows > 0) {
    $products_count = $product_result->fetch_assoc()['count'];
}

// Count orders
$order_sql = "SELECT COUNT(*) as count FROM orders";
$order_result = $conn->query($order_sql);
if ($order_result->num_rows > 0) {
    $orders_count = $order_result->fetch_assoc()['count'];
}

// Fetch recent orders
$order_list_sql = "SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5";
$order_list_result = $conn->query($order_list_sql);

// Fetch products
$product_list_sql = "SELECT * FROM products ORDER BY created_at DESC LIMIT 5";
$product_list_result = $conn->query($product_list_sql);

// Fetch users
$user_list_sql = "SELECT * FROM users ORDER BY created_at DESC LIMIT 5";
$user_list_result = $conn->query($user_list_sql);

// Calculate total sales
$sales_sql = "SELECT SUM(total_amount) as total_sales FROM orders";
$sales_result = $conn->query($sales_sql);
$total_sales = 0;
if ($sales_result->num_rows > 0) {
    $total_sales = $sales_result->fetch_assoc()['total_sales'];
}
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('admin_dashboard'); ?> - VYSTRIX</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/logo/logo.png">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --light: #f8f9fa;
            --dark: #212529;
            --sidebar-width: 250px;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fb;
        }
        
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            height: 100vh;
            position: fixed;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        .topbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border: none;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            height: 100%;
            transform: translateY(0);
            position: relative;
            background: linear-gradient(135deg, white 0%, #f8f9ff 100%);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(67, 97, 238, 0.1), transparent);
            transition: 0.5s;
            z-index: 1;
        }
        
        .stat-card:hover::before {
            left: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .stat-card .card-body {
            position: relative;
            z-index: 2;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            transform: scale(1);
            position: relative;
            overflow: hidden;
        }
        
        .stat-icon::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.3) 0%, transparent 70%);
            transform: rotate(30deg);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .stat-card:hover .stat-icon::after {
            opacity: 1;
        }
        
        .stat-card:hover .stat-icon {
            transform: scale(1.15) rotate(5deg);
        }
        
        .stat-card .card-body {
            padding: 25px;
        }
        
        .stat-card h5 {
            font-size: 0.9rem;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .stat-card h2 {
            font-size: 1.8rem;
            margin-bottom: 15px;
        }
        
        .stat-card p {
            font-size: 0.85rem;
            margin-bottom: 0;
        }
        
        .trend-up {
            color: #28a745;
        }
        
        .trend-down {
            color: #dc3545;
        }
        
        /* Stats container styling */
        .stats-container {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .stats-container::-webkit-scrollbar {
            height: 8px;
        }
        
        .stats-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }
        
        .stats-container::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }
        
        .stats-container::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
        
        body.dark-theme .stats-container::-webkit-scrollbar-track {
            background: #2d3748;
        }
        
        body.dark-theme .stats-container::-webkit-scrollbar-thumb {
            background: #4a5568;
        }
        
        body.dark-theme .stats-container::-webkit-scrollbar-thumb:hover {
            background: #718096;
        }
        
        /* Dark theme */
        body.dark-theme {
            background-color: #121826;
            color: #e0e0e0;
        }
        
        body.dark-theme .sidebar {
            background: linear-gradient(180deg, #2c3e50 0%, #1a2530 100%);
        }
        
        body.dark-theme .topbar {
            background: #1e293b;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        body.dark-theme .stat-card {
            background: linear-gradient(135deg, #1e293b 0%, #1a2436 100%);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        body.dark-theme .stat-card:hover {
            box-shadow: 0 15px 30px rgba(0,0,0,0.3);
        }
        
        body.dark-theme .table-container {
            background: #1e293b;
        }
        
        body.dark-theme .table-container:hover {
            box-shadow: 0 12px 25px rgba(0,0,0,0.3);
        }
        
        body.dark-theme .btn-primary:hover {
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.4);
        }
        
        body.dark-theme .table td .btn:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        body.dark-theme .table-container::before {
            background: linear-gradient(90deg, var(--primary), #3a0ca3);
        }
        
        /* Entrance animations */
        .stat-card, .table-container, .section-title {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s forwards;
        }
        
        .stat-card:nth-child(1) {
            animation-delay: 0.1s;
        }
        
        .stat-card:nth-child(2) {
            animation-delay: 0.2s;
        }
        
        .stat-card:nth-child(3) {
            animation-delay: 0.3s;
        }
        
        .stat-card:nth-child(4) {
            animation-delay: 0.4s;
        }
        
        .table-container {
            animation-delay: 0.5s;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Pulse animation for stat icons */
        @keyframes pulse {
            0% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(67, 97, 238, 0.4);
            }
            70% {
                transform: scale(1.05);
                box-shadow: 0 0 0 10px rgba(67, 97, 238, 0);
            }
            100% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(67, 97, 238, 0);
            }
        }
        
        .stat-card:hover .stat-icon {
            animation: pulse 1.5s infinite;
        }
        
        /* Floating animation for dashboard */
        @keyframes float {
            0% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-5px);
            }
            100% {
                transform: translateY(0px);
            }
        }
        
        .floating {
            animation: float 3s ease-in-out infinite;
        }
        
        /* Stats container styling */
        .stats-container {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .stats-container::-webkit-scrollbar {
            height: 8px;
        }
        
        .stats-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }
        
        .stats-container::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }
        
        .stats-container::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
        
        .scroll-controls {
            padding: 8px 0;
        }
        
        .scroll-indicator {
            opacity: 0.7;
            transition: opacity 0.3s ease;
            padding: 5px 12px;
            border-radius: 20px;
            background: rgba(67, 97, 238, 0.1);
            display: inline-block;
        }
        
        .stats-wrapper:hover .scroll-indicator {
            opacity: 1;
            background: rgba(67, 97, 238, 0.15);
        }
        
        body.dark-theme .stats-container::-webkit-scrollbar-track {
            background: #2d3748;
        }
        
        body.dark-theme .stats-container::-webkit-scrollbar-thumb {
            background: #4a5568;
        }
        
        body.dark-theme .stats-container::-webkit-scrollbar-thumb:hover {
            background: #718096;
        }
        
        body.dark-theme .scroll-indicator {
            background: rgba(67, 97, 238, 0.2);
        }
        
        body.dark-theme .stats-wrapper:hover .scroll-indicator {
            background: rgba(67, 97, 238, 0.3);
        }
        
        body.dark-theme .table th {
            color: #cbd5e1;
        }
        
        body.dark-theme .table td {
            color: #e2e8f0;
        }
        
        body.dark-theme .nav-pills .nav-link {
            color: #94a3b8;
        }
        
        body.dark-theme .nav-pills .nav-link.active {
            color: #fff;
            background-color: #4361ee;
        }
        
        body.dark-theme .btn-light {
            background: #334155;
            color: #e2e8f0;
            border-color: #475569;
        }
        
        body.dark-theme .dropdown-menu {
            background: #1e293b;
            border: 1px solid #334155;
        }
        
        body.dark-theme .dropdown-item {
            color: #e2e8f0;
        }
        
        body.dark-theme .dropdown-item:hover {
            background: #334155;
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            transform: translateY(0);
            position: relative;
        }
        
        .table-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .table-container:hover::before {
            transform: scaleX(1);
        }
        
        .table-container:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.1);
        }
        
        .table th {
            font-weight: 600;
            color: var(--dark);
        }
        
        .btn-primary {
            background-color: var(--primary);
            border: none;
            border-radius: 50px;
            padding: 10px 25px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            transform: translateY(0);
            z-index: 1;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.6s;
            z-index: -1;
        }
        
        .btn-primary::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--secondary);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: -1;
            opacity: 0;
        }
        
        .btn-primary:hover::before {
            left: 100%;
        }
        
        .btn-primary:hover::after {
            opacity: 1;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(67, 97, 238, 0.3);
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .logo-img {
            height: 30px;
            margin-right: 10px;
        }
        
        /* Button styling */
        .table td .btn {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 5px;
            font-size: 0.85rem;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            transform: translateY(0);
            border: none;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        
        .table td .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transform: scale(0);
            transition: transform 0.3s ease;
            border-radius: 50%;
            z-index: -1;
        }
        
        .table td .btn:hover::before {
            transform: scale(2);
        }
        
        .table td .btn:last-child {
            margin-right: 0;
        }
        
        .table td .btn:hover {
            transform: translateY(-3px) scale(1.1);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .table td .btn:active {
            transform: translateY(-1px) scale(1.05);
        }
        
        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
            background: transparent;
        }
        
        .btn-outline-primary:hover {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-color: var(--primary);
            color: white;
        }
        
        .btn-outline-success {
            color: #28a745;
            border-color: #28a745;
            background: transparent;
        }
        
        .btn-outline-success:hover {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            border-color: #28a745;
            color: white;
        }
        
        .btn-outline-danger {
            color: #dc3545;
            border-color: #dc3545;
            background: transparent;
        }
        
        .btn-outline-danger:hover {
            background: linear-gradient(135deg, #dc3545, #bd2130);
            border-color: #dc3545;
            color: white;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
                text-align: center;
            }
            
            .sidebar .nav-link span {
                display: none;
            }
            
            .sidebar .nav-link i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            .sidebar .logo span {
                display: none;
            }
            
            .sidebar .logo i {
                margin-right: 0;
            }
            
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="p-4">
            <h3 class="logo text-white mb-4">
                <img src="assets/logo/logo.png" alt="VYSTRIX" class="logo-img"><span>VYSTRIX</span>
            </h3>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link active" href="admin.php">
                        <i class="fas fa-home"></i> <span><?php echo __('dashboard'); ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin-users.php">
                        <i class="fas fa-users"></i> <span><?php echo __('users'); ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin-products.php">
                        <i class="fas fa-box"></i> <span><?php echo __('products'); ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin-orders.php">
                        <i class="fas fa-shopping-cart"></i> <span><?php echo __('orders'); ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin-analytics.php">
                        <i class="fas fa-chart-line"></i> <span><?php echo __('analytics'); ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin-settings.php">
                        <i class="fas fa-cog"></i> <span><?php echo __('settings'); ?></span>
                    </a>
                </li>
                <li class="nav-item mt-5">
                    <a class="nav-link" href="index.php">
                        <i class="fas fa-arrow-left"></i> <span><?php echo __('back_to_shop'); ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> <span><?php echo __('logout'); ?></span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar d-flex justify-content-between align-items-center">
            <h2 class="mb-0"><?php echo __('admin_dashboard'); ?></h2>
            <div class="d-flex align-items-center">
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" type="button" id="adminDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user me-2"></i><?php echo __('admin'); ?>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i><?php echo __('profile'); ?></a></li>
                        <li><a class="dropdown-item" href="admin-settings.php"><i class="fas fa-cog me-2"></i><?php echo __('settings'); ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i><?php echo __('logout'); ?></a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-wrapper position-relative mb-4">
            <div class="stats-container overflow-auto mb-3" style="max-height: 180px;">
                <div class="d-flex flex-nowrap" style="min-width: 1100px;">
                    <div class="col-md-3 me-4" style="min-width: 250px; max-width: 250px;">
                        <div class="card stat-card border-0 h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="text-muted mb-1"><?php echo __('total_users'); ?></h5>
                                        <h2 class="fw-bold mb-2"><?php echo $users_count; ?></h2>
                                        <p class="trend-up mb-0 small"><i class="fas fa-arrow-up me-1"></i>12.5% <?php echo __('from_last_month'); ?></p>
                                    </div>
                                    <div class="stat-icon bg-primary text-white">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 me-4" style="min-width: 250px; max-width: 250px;">
                        <div class="card stat-card border-0 h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="text-muted mb-1"><?php echo __('total_products'); ?></h5>
                                        <h2 class="fw-bold mb-2"><?php echo $products_count; ?></h2>
                                        <p class="trend-up mb-0 small"><i class="fas fa-arrow-up me-1"></i>5.3% <?php echo __('from_last_month'); ?></p>
                                    </div>
                                    <div class="stat-icon bg-success text-white">
                                        <i class="fas fa-box"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 me-4" style="min-width: 250px; max-width: 250px;">
                        <div class="card stat-card border-0 h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="text-muted mb-1"><?php echo __('total_orders'); ?></h5>
                                        <h2 class="fw-bold mb-2"><?php echo $orders_count; ?></h2>
                                        <p class="trend-down mb-0 small"><i class="fas fa-arrow-down me-1"></i>2.1% <?php echo __('from_last_month'); ?></p>
                                    </div>
                                    <div class="stat-icon bg-info text-white">
                                        <i class="fas fa-shopping-cart"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3" style="min-width: 250px; max-width: 250px;">
                        <div class="card stat-card border-0 h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="text-muted mb-1"><?php echo __('total_sales'); ?></h5>
                                        <h2 class="fw-bold mb-2"><?php echo formatRupiah($total_sales); ?></h2>
                                        <p class="trend-up mb-0 small"><i class="fas fa-arrow-up me-1"></i>8.7% <?php echo __('from_last_month'); ?></p>
                                    </div>
                                    <div class="stat-icon bg-warning text-white">
                                        <i class="fas fa-dollar-sign"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Scrollbar positioned completely below all content -->
            <div class="scroll-controls d-flex justify-content-center">
            </div>
        </div>

        <!-- Tabs -->
        <div class="row">
            <div class="col-12">
                <ul class="nav nav-pills mb-4" id="adminTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="orders-tab" data-bs-toggle="pill" data-bs-target="#orders" type="button" role="tab">
                            <i class="fas fa-shopping-cart me-2"></i><?php echo __('recent_orders'); ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="products-tab" data-bs-toggle="pill" data-bs-target="#products" type="button" role="tab">
                            <i class="fas fa-box me-2"></i><?php echo __('products'); ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="users-tab" data-bs-toggle="pill" data-bs-target="#users" type="button" role="tab">
                            <i class="fas fa-users me-2"></i><?php echo __('users'); ?>
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="adminTabContent">
                    <!-- Orders Tab -->
                    <div class="tab-pane fade show active" id="orders" role="tabpanel">
                        <div class="table-container">
                            <div class="p-4">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="mb-0"><?php echo __('recent_orders'); ?></h4>
                                    <a href="admin-orders.php" class="btn btn-outline-primary">
                                        <?php echo __('manage_all_orders'); ?>
                                    </a>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th><?php echo __('id'); ?></th>
                                                <th><?php echo __('user'); ?></th>
                                                <th><?php echo __('total_amount'); ?></th>
                                                <th><?php echo __('status'); ?></th>
                                                <th><?php echo __('date'); ?></th>
                                                <th><?php echo __('actions'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($order_list_result->num_rows > 0): ?>
                                                <?php while($row = $order_list_result->fetch_assoc()): ?>
                                                    <tr>
                                                        <td>#<?php echo $row['id']; ?></td>
                                                        <td><?php echo $row['username']; ?></td>
                                                        <td><?php echo formatRupiah($row['total_amount']); ?></td>
                                                        <td>
                                                            <span class="status-badge bg-<?php 
                                                                switch($row['status']) {
                                                                    case 'pending': echo 'warning'; break;
                                                                    case 'processing': echo 'primary'; break;
                                                                    case 'shipped': echo 'info'; break;
                                                                    case 'delivered': echo 'success'; break;
                                                                    default: echo 'secondary';
                                                                }
                                                            ?>">
                                                                <?php echo ucfirst($row['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                                        <td>
                                                            <a href="admin-orders.php#order-<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary me-1">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="admin-orders.php?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-success">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="6" class="text-center">No orders found</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Products Tab -->
                    <div class="tab-pane fade" id="products" role="tabpanel">
                        <div class="table-container">
                            <div class="p-4">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="mb-0"><?php echo __('products'); ?></h4>
                                    <div class="d-flex gap-2">
                                        <a href="admin-products.php" class="btn btn-outline-primary">
                                            <?php echo __('manage_all_products'); ?>
                                        </a>
                                        <a href="admin-products.php?add" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i><?php echo __('add_new_product'); ?>
                                        </a>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th><?php echo __('id'); ?></th>
                                                <th><?php echo __('product'); ?></th>
                                                <th><?php echo __('price'); ?></th>
                                                <th><?php echo __('stock'); ?></th>
                                                <th><?php echo __('date_added'); ?></th>
                                                <th><?php echo __('actions'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($product_list_result->num_rows > 0): ?>
                                                <?php while($row = $product_list_result->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?php echo $row['id']; ?></td>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <img src="<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>" style="width: 40px; height: 40px; object-fit: cover;" class="me-2 rounded">
                                                                <span><?php echo $row['name']; ?></span>
                                                            </div>
                                                        </td>
                                                        <td><?php echo formatRupiah($row['price']); ?></td>
                                                        <td><?php echo $row['stock']; ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-outline-primary me-1">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-outline-danger">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </td>
                                                    <td>
                                                        <a href="admin-products.php?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary me-1">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="admin-products.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this product?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="6" class="text-center"><?php echo __('no_products_found'); ?></td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Users Tab -->
                    <div class="tab-pane fade" id="users" role="tabpanel">
                        <div class="table-container">
                            <div class="p-4">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="mb-0"><?php echo __('users'); ?></h4>
                                    <div class="d-flex gap-2">
                                        <a href="admin-users.php" class="btn btn-outline-primary">
                                            <?php echo __('manage_all_users'); ?>
                                        </a>
                                        <a href="admin-users.php?add" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i><?php echo __('add_new_user'); ?>
                                        </a>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th><?php echo __('id'); ?></th>
                                                <th><?php echo __('user'); ?></th>
                                                <th><?php echo __('email'); ?></th>
                                                <th><?php echo __('phone'); ?></th>
                                                <th><?php echo __('registered'); ?></th>
                                                <th><?php echo __('actions'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($user_list_result->num_rows > 0): ?>
                                                <?php while($row = $user_list_result->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?php echo $row['id']; ?></td>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                                                                    <i class="fas fa-user text-muted"></i>
                                                                </div>
                                                                <div>
                                                                    <div><?php echo $row['name']; ?></div>
                                                                    <div class="text-muted small">@<?php echo $row['username']; ?></div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td><?php echo $row['email']; ?></td>
                                                        <td><?php echo $row['phone']; ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-outline-primary me-1">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-outline-danger">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </td>
                                                    <td>
                                                        <a href="admin-users.php?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary me-1">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="admin-users.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this user?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="6" class="text-center"><?php echo __('no_users_found'); ?></td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Theme Toggle Script -->
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    </script>
</body>
</html>