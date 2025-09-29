<?php
session_start();
include 'config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get order ID from URL parameter
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id <= 0) {
    header('Location: index.php');
    exit();
}

// Fetch order details
$user_id = $_SESSION['user_id'];
$sql = "SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: orders.php');
    exit();
}

$order = $result->fetch_assoc();

// Fetch order items
$items_sql = "SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_sql);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
$order_items = $items_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('order_confirmation'); ?> - VYSTRIX</title>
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
        
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .confirmation-container {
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
        
        .footer {
            background: #2c3e50;
            color: white;
            padding: 3rem 0;
            border-radius: 20px 20px 0 0;
            margin-top: 3rem;
        }
        
        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            font-size: 0.7rem;
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
        }
        
        .navbar-brand img {
            height: 40px;
            margin-right: 10px;
        }
        
        .breadcrumb {
            background: transparent;
            padding: 0;
        }
        
        .order-summary {
            background: #f8f9ff;
            border-radius: 10px;
            padding: 1.5rem;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Confirmation Content -->
    <div class="container my-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><?php echo __('home'); ?></a></li>
                <li class="breadcrumb-item"><a href="orders.php" class="text-decoration-none"><?php echo __('orders'); ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo __('Order Confirmation'); ?></li>
            </ol>
        </nav>
        
        <div class="text-center mb-5">
            <div class="mb-4">
                <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
            </div>
            <h2 class="section-title"><?php echo __('Pesanan Dikonfirmasi'); ?></h2>
            <p class="lead"><?php echo __('Terimakasih untuk pesananmu'); ?></p>
        </div>
        
        <div class="confirmation-container mb-4">
            <div class="p-4">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h4><?php echo __('order_details'); ?></h4>
                        <p class="mb-1"><strong><?php echo __('order_number'); ?>:</strong> #<?php echo $order['id']; ?></p>
                        <p class="mb-1"><strong><?php echo __('order_date'); ?>:</strong> <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></p>
                        <p class="mb-1"><strong><?php echo __('Status Pesanan'); ?>:</strong> 
                            <span class="status-badge bg-warning"><?php echo __('pending'); ?></span>
                        </p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <h4><?php echo __('Harga Pesanan'); ?></h4>
                        <div class="fs-3 text-primary fw-bold"><?php echo formatRupiah($order['total_amount']); ?></div>
                    </div>
                </div>
                
                <h5 class="mb-3"><?php echo __('order_items'); ?></h5>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><?php echo __('product'); ?></th>
                                <th><?php echo __('price'); ?></th>
                                <th><?php echo __('quantity'); ?></th>
                                <th class="text-end"><?php echo __('total'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="img-fluid rounded" style="width: 60px; height: 60px; object-fit: cover;">
                                            <div class="ms-3">
                                                <div><?php echo $item['name']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo formatRupiah($item['price']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td class="text-end"><?php echo formatRupiah($item['price'] * $item['quantity']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="text-center">
            <a href="orders.php" class="btn btn-primary btn-lg btn-animate me-2">
                <i class="fas fa-list me-2"></i><?php echo __('Lihat Pesanan'); ?>
            </a>
            <a href="track-order.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-primary btn-lg btn-animate">
                <i class="fas fa-truck me-2"></i><?php echo __('Lacak Pesanan'); ?>
            </a>
            <a href="index.php" class="btn btn-light btn-lg btn-animate ms-2">
                <i class="fas fa-shopping-bag me-2"></i><?php echo __('continue_shopping'); ?>
            </a>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>