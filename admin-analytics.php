<?php
session_start();
include 'config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: login.php');
    exit();
}

// Fetch data for analytics
// Total sales
$sales_sql = "SELECT SUM(total_amount) as total_sales FROM orders";
$sales_result = $conn->query($sales_sql);
$total_sales = 0;
if ($sales_result && $sales_result->num_rows > 0) {
    $total_sales = $sales_result->fetch_assoc()['total_sales'] ?? 0;
}

// Total orders
$orders_sql = "SELECT COUNT(*) as total_orders FROM orders";
$orders_result = $conn->query($orders_sql);
$total_orders = 0;
if ($orders_result && $orders_result->num_rows > 0) {
    $total_orders = $orders_result->fetch_assoc()['total_orders'] ?? 0;
}

// Total products
$products_sql = "SELECT COUNT(*) as total_products FROM products";
$products_result = $conn->query($products_sql);
$total_products = 0;
if ($products_result && $products_result->num_rows > 0) {
    $total_products = $products_result->fetch_assoc()['total_products'] ?? 0;
}

// Total users
$users_sql = "SELECT COUNT(*) as total_users FROM users";
$users_result = $conn->query($users_sql);
$total_users = 0;
if ($users_result && $users_result->num_rows > 0) {
    $total_users = $users_result->fetch_assoc()['total_users'] ?? 0;
}

// Recent orders
$recent_orders_sql = "SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 10";
$recent_orders_result = $conn->query($recent_orders_sql);

// Top selling products
$top_products_sql = "SELECT p.name, SUM(oi.quantity) as total_sold FROM order_items oi JOIN products p ON oi.product_id = p.id GROUP BY oi.product_id ORDER BY total_sold DESC LIMIT 10";
$top_products_result = $conn->query($top_products_sql);

// Sales data for chart (monthly sales for the last 6 months)
$monthly_sales = [];
$labels = [];

// Get current date and calculate 6 months back
$current_date = new DateTime();
for ($i = 5; $i >= 0; $i--) {
    $date = clone $current_date;
    $date->modify("-{$i} months");
    $month = $date->format('Y-m');
    $labels[] = $date->format('M');
    
    $sql = "SELECT SUM(total_amount) as monthly_total FROM orders WHERE DATE_FORMAT(created_at, '%Y-%m') = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $month);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $monthly_sales[] = $row['monthly_total'] ?? 0;
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('analytics'); ?> - VYSTRIX</title>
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
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fb;
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 250px;
            background: linear-gradient(180deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            transition: all 0.3s;
            z-index: 1000;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar .logo {
            display: flex;
            align-items: center;
        }
        
        .sidebar .logo-img {
            height: 40px;
            margin-right: 10px;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            margin: 5px 10px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .stat-card {
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .section-title {
            position: relative;
            margin-bottom: 2rem;
            font-weight: 700;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--primary);
            border-radius: 2px;
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .btn-primary {
            background-color: var(--primary);
            border: none;
            border-radius: 50px;
            padding: 10px 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }
        
        .btn-primary:hover::before {
            left: 100%;
        }
        
        .btn-primary:hover {
            background-color: var(--secondary);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(67, 97, 238, 0.3);
        }
        
        .chart-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            padding: 20px;
            margin-bottom: 25px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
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
                    <a class="nav-link" href="admin.php">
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
                    <a class="nav-link active" href="admin-analytics.php">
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
            </ul>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="section-title"><?php echo __('analytics'); ?></h2>
                    <p class="text-muted"><?php echo __('view_business_analytics'); ?></p>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="card stat-card border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted"><?php echo __('total_sales'); ?></h5>
                                    <h2 class="fw-bold"><?php echo formatRupiah($total_sales); ?></h2>
                                </div>
                                <div class="stat-icon bg-success text-white">
                                    <i class="fas fa-dollar-sign"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted"><?php echo __('total_orders'); ?></h5>
                                    <h2 class="fw-bold"><?php echo $total_orders; ?></h2>
                                </div>
                                <div class="stat-icon bg-primary text-white">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted"><?php echo __('total_products'); ?></h5>
                                    <h2 class="fw-bold"><?php echo $total_products; ?></h2>
                                </div>
                                <div class="stat-icon bg-info text-white">
                                    <i class="fas fa-box"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted"><?php echo __('total_users'); ?></h5>
                                    <h2 class="fw-bold"><?php echo $total_users; ?></h2>
                                </div>
                                <div class="stat-icon bg-warning text-white">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Charts -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="chart-container">
                        <h5 class="mb-4"><?php echo __('sales_chart'); ?></h5>
                        <canvas id="salesChart" height="100"></canvas>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="chart-container">
                        <h5 class="mb-4"><?php echo __('top_products'); ?></h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th><?php echo __('product'); ?></th>
                                        <th><?php echo __('sold'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($top_products_result->num_rows > 0): ?>
                                        <?php while($product = $top_products_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $product['name']; ?></td>
                                                <td><?php echo $product['total_sold']; ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="2" class="text-center"><?php echo __('no_data_available'); ?></td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <div class="row">
                <div class="col-12">
                    <div class="table-container">
                        <div class="p-4">
                            <h4 class="mb-4"><?php echo __('recent_orders'); ?></h4>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th><?php echo __('order_number'); ?></th>
                                            <th><?php echo __('customer'); ?></th>
                                            <th><?php echo __('date'); ?></th>
                                            <th><?php echo __('total_amount'); ?></th>
                                            <th><?php echo __('status'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($recent_orders_result->num_rows > 0): ?>
                                            <?php while($order = $recent_orders_result->fetch_assoc()): ?>
                                                <tr>
                                                    <td>#<?php echo $order['id']; ?></td>
                                                    <td><?php echo $order['username']; ?></td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                                    <td><?php echo formatRupiah($order['total_amount']); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            switch($order['status']) {
                                                                case 'pending': echo 'warning'; break;
                                                                case 'processing': echo 'primary'; break;
                                                                case 'shipped': echo 'info'; break;
                                                                case 'delivered': echo 'success'; break;
                                                                default: echo 'secondary';
                                                            }
                                                        ?>">
                                                            <?php echo ucfirst($order['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center"><?php echo __('no_orders_found'); ?></td>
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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Use actual data from PHP
        const ctx = document.getElementById('salesChart').getContext('2d');
        const salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: '<?php echo __('sales'); ?>',
                    data: <?php echo json_encode($monthly_sales); ?>,
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>