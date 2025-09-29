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

// Fetch order details if ID is provided
$order = null;
$order_items = [];
if ($order_id > 0) {
    // Fetch order details (only for the current user)
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ? AND o.user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        
        // Fetch order items
        $sql_items = "SELECT oi.*, p.name as product_name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
        $stmt_items = $conn->prepare($sql_items);
        $stmt_items->bind_param("i", $order_id);
        $stmt_items->execute();
        $result_items = $stmt_items->get_result();
        $order_items = $result_items->fetch_all(MYSQLI_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('track_order'); ?> - VYSTRIX</title>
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
        
        .tracking-container {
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
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .timeline {
            position: relative;
            padding: 2rem 0;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            height: 100%;
            width: 4px;
            background: #e9ecef;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 2rem;
        }
        
        .timeline-item:last-child {
            margin-bottom: 0;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #adb5bd;
            z-index: 1;
        }
        
        .timeline-item.completed::before {
            background: var(--primary);
        }
        
        .timeline-content {
            width: calc(50% - 2rem);
            padding: 1rem;
        }
        
        .timeline-item:nth-child(odd) .timeline-content {
            margin-left: auto;
        }
        
        .timeline-item.completed .timeline-content {
            background: rgba(67, 97, 238, 0.1);
            border-radius: 10px;
        }
        
        .order-summary {
            background: #f8f9ff;
            border-radius: 10px;
            padding: 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Tracking Content -->
    <div class="container my-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><?php echo __('home'); ?></a></li>
                <li class="breadcrumb-item"><a href="orders.php" class="text-decoration-none"><?php echo __('orders'); ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo __('track_order'); ?></li>
            </ol>
        </nav>
        
        <h2 class="section-title"><?php echo __('track_order'); ?></h2>
        
        <?php if ($order_id > 0 && $order): ?>
            <div class="tracking-container mb-4">
                <div class="p-4">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h4><?php echo __('order_number'); ?> #<?php echo $order['id']; ?></h4>
                            <p class="text-muted mb-0"><?php echo __('Dipesan Pada'); ?> <?php echo date('d M Y', strtotime($order['created_at'])); ?></p>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <span class="status-badge bg-<?php 
                                switch($order['status']) {
                                    case 'pending': echo 'warning'; break;
                                    case 'processing': echo 'primary'; break;
                                    case 'shipped': echo 'info'; break;
                                    case 'delivered': echo 'success'; break;
                                    default: echo 'secondary';
                                }
                            ?>">
                                <?php 
                                switch($order['status']) {
                                    case 'pending': echo 'Menunggu'; break;
                                    case 'processing': echo 'Diproses'; break;
                                    case 'shipped': echo 'Dikirim'; break;
                                    case 'delivered': echo 'Terkirim'; break;
                                    default: echo ucfirst($order['status']);
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="timeline">
                        <?php
                        $statuses = ['pending', 'processing', 'shipped', 'delivered'];
                        $current_status = $order['status'];
                        $current_status_index = array_search($current_status, $statuses);
                        ?>
                        
                        <div class="timeline-item <?php echo $current_status_index >= 0 ? 'completed' : ''; ?>">
                            <div class="timeline-content">
                                <h5><?php echo __('order_placed'); ?></h5>
                                <p class="mb-0"><?php echo __('order_placed_desc'); ?></p>
                                <?php if ($current_status_index >= 0): ?>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo $current_status_index >= 1 ? 'completed' : ''; ?>">
                            <div class="timeline-content">
                                <h5><?php echo __('processing'); ?></h5>
                                <p class="mb-0"><?php echo __('processing_desc'); ?></p>
                                <?php if ($current_status_index >= 1): ?>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($order['created_at']) + 86400); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo $current_status_index >= 2 ? 'completed' : ''; ?>">
                            <div class="timeline-content">
                                <h5><?php echo __('shipped'); ?></h5>
                                <p class="mb-0"><?php echo __('shipped_desc'); ?></p>
                                <?php if ($current_status_index >= 2): ?>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($order['created_at']) + 172800); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo $current_status_index >= 3 ? 'completed' : ''; ?>">
                            <div class="timeline-content">
                                <h5><?php echo __('delivered'); ?></h5>
                                <p class="mb-0"><?php echo __('delivered_desc'); ?></p>
                                <?php if ($current_status_index >= 3): ?>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($order['created_at']) + 259200); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="tracking-container">
                        <div class="p-4">
                            <h4 class="mb-4"><?php echo __('order_items'); ?></h4>
                            <?php foreach ($order_items as $item): ?>
                                <div class="d-flex mb-3">
                                    <div class="flex-grow-1">
                                        <h5><?php echo $item['product_name']; ?></h5>
                                        <p class="mb-1"><?php echo __('quantity'); ?>: <?php echo $item['quantity']; ?></p>
                                    </div>
                                    <div class="text-end">
                                        <div class="fs-5"><?php echo formatRupiah($item['price'] * $item['quantity']); ?></div>
                                        <div class="text-muted">(<?php echo formatRupiah($item['price']); ?> <?php echo __('each'); ?>)</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="order-summary">
                        <h4 class="mb-4"><?php echo __('order_summary'); ?></h4>
                        <div class="d-flex justify-content-between mb-2">
                            <span><?php echo __('subtotal'); ?></span>
                            <span><?php echo formatRupiah($order['total_amount']); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span><?php echo __('shipping'); ?></span>
                            <span><?php echo formatRupiah(0); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span><?php echo __('tax'); ?></span>
                            <span><?php echo formatRupiah(0); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span><?php echo __('total'); ?></span>
                            <span><?php echo formatRupiah($order['total_amount']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($order_id > 0): ?>
            <div class="tracking-container">
                <div class="p-5 text-center">
                    <i class="fas fa-exclamation-triangle text-warning fa-3x mb-3"></i>
                    <h4><?php echo __('order_not_found'); ?></h4>
                    <p><?php echo __('order_not_found_desc'); ?></p>
                    <a href="orders.php" class="btn btn-primary"><?php echo __('view_my_orders'); ?></a>
                </div>
            </div>
        <?php else: ?>
            <div class="tracking-container">
                <div class="p-5 text-center">
                    <i class="fas fa-barcode text-primary fa-3x mb-3"></i>
                    <h4><?php echo __('track_your_order'); ?></h4>
                    <p><?php echo __('enter_order_id_to_track'); ?></p>
                    <form method="GET" class="d-flex justify-content-center">
                        <div class="input-group mb-3" style="max-width: 400px;">
                            <input type="number" class="form-control" name="id" placeholder="<?php echo __('enter_order_id'); ?>" required>
                            <button class="btn btn-primary" type="submit"><?php echo __('track'); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>