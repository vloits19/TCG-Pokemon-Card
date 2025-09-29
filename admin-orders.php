<?php
session_start();
include 'config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: login.php');
    exit();
}

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $status = $_POST['status'];
    
    $valid_statuses = ['pending', 'processing', 'shipped', 'delivered'];
    if (in_array($status, $valid_statuses)) {
        $sql = "UPDATE orders SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $order_id);
        if ($stmt->execute()) {
            $success_message = "Status pesanan berhasil diperbarui.";
        } else {
            $error_message = "Gagal memperbarui status pesanan.";
        }
    }
}

// Handle order deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_order'])) {
    $order_id = intval($_POST['order_id']);
    
    // Delete order items first
    $sql1 = "DELETE FROM order_items WHERE order_id = ?";
    $stmt1 = $conn->prepare($sql1);
    $stmt1->bind_param("i", $order_id);
    $stmt1->execute();
    
    // Delete order
    $sql2 = "DELETE FROM orders WHERE id = ?";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("i", $order_id);
    if ($stmt2->execute()) {
        $success_message = "Pesanan berhasil dihapus.";
    } else {
        $error_message = "Gagal menghapus pesanan.";
    }
}

// Fetch all orders with user details
$sql = "SELECT o.*, u.username, u.name as user_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC";
$result = $conn->query($sql);
$orders = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}

// Get order items for each order
foreach ($orders as &$order) {
    $items_sql = "SELECT oi.*, p.name as product_name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
    $items_stmt = $conn->prepare($items_sql);
    $items_stmt->bind_param("i", $order['id']);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    $order['items'] = [];
    while($item = $items_result->fetch_assoc()) {
        $order['items'][] = $item;
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('admin_orders'); ?> - VYSTRIX</title>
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
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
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
        
        /* Enhanced animations and effects */
        .stat-card {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border: none;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            height: 100%;
            transform: translateY(0);
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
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
        }
        
        .stat-card:hover .stat-icon {
            transform: scale(1.15) rotate(5deg);
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            transform: translateY(0);
        }
        
        .table-container:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.1);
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
                    <a class="nav-link active" href="admin-orders.php">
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
            </ul>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="section-title"><?php echo __('admin_orders'); ?></h2>
                    <p class="text-muted"><?php echo __('manage_all_orders'); ?></p>
                </div>
            </div>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Orders Table -->
            <div class="row">
                <div class="col-12">
                    <div class="table-container">
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h4 class="mb-0"><?php echo __('all_orders'); ?></h4>
                                <div class="d-flex">
                                    <div class="input-group me-2" style="width: 300px;">
                                        <input type="text" class="form-control" placeholder="<?php echo __('search_orders'); ?>">
                                        <button class="btn btn-outline-secondary" type="button">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th><?php echo __('order_number'); ?></th>
                                            <th><?php echo __('customer'); ?></th>
                                            <th><?php echo __('date'); ?></th>
                                            <th><?php echo __('total_amount'); ?></th>
                                            <th><?php echo __('status'); ?></th>
                                            <th><?php echo __('items'); ?></th>
                                            <th><?php echo __('actions'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($orders) > 0): ?>
                                            <?php foreach ($orders as $order): ?>
                                                <tr>
                                                    <td>#<?php echo $order['id']; ?></td>
                                                    <td>
                                                        <div><?php echo $order['user_name']; ?></div>
                                                        <div class="text-muted small">@<?php echo $order['username']; ?></div>
                                                    </td>
                                                    <td><?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></td>
                                                    <td><?php echo formatRupiah($order['total_amount']); ?></td>
                                                    <td>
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
                                                                case 'pending': echo __('pending'); break;
                                                                case 'processing': echo __('processing'); break;
                                                                case 'shipped': echo __('shipped'); break;
                                                                case 'delivered': echo __('delivered'); break;
                                                                default: echo ucfirst($order['status']);
                                                            }
                                                            ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo count($order['items']); ?> <?php echo __('items'); ?></td>
                                                    <td>
                                                        <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#viewOrderModal<?php echo $order['id']; ?>">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-success me-1" data-bs-toggle="modal" data-bs-target="#updateStatusModal<?php echo $order['id']; ?>">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteOrderModal<?php echo $order['id']; ?>">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center"><?php echo __('Pesanan Tidak Ditemukan'); ?></td>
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
    
    <!-- View Order Modals -->
    <?php foreach ($orders as $order): ?>
        <div class="modal fade" id="viewOrderModal<?php echo $order['id']; ?>" tabindex="-1" aria-labelledby="viewOrderModalLabel<?php echo $order['id']; ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="viewOrderModalLabel<?php echo $order['id']; ?>"><?php echo __('order_details'); ?> #<?php echo $order['id']; ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6><?php echo __('customer'); ?></h6>
                                <p class="mb-1"><?php echo $order['user_name']; ?></p>
                                <p class="mb-1 text-muted">@<?php echo $order['username']; ?></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <h6><?php echo __('order_info'); ?></h6>
                                <p class="mb-1"><?php echo __('order_number'); ?>: #<?php echo $order['id']; ?></p>
                                <p class="mb-1"><?php echo __('order_date'); ?>: <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></p>
                                <p class="mb-1"><?php echo __('status'); ?>: 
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
                                            case 'pending': echo __('pending'); break;
                                            case 'processing': echo __('processing'); break;
                                            case 'shipped': echo __('shipped'); break;
                                            case 'delivered': echo __('delivered'); break;
                                            default: echo ucfirst($order['status']);
                                        }
                                        ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                        
                        <h6><?php echo __('order_items'); ?></h6>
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
                                    <?php foreach ($order['items'] as $item): ?>
                                        <tr>
                                            <td><?php echo $item['product_name']; ?></td>
                                            <td><?php echo formatRupiah($item['price']); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td class="text-end"><?php echo formatRupiah($item['price'] * $item['quantity']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" class="text-end"><?php echo __('total'); ?></th>
                                        <th class="text-end"><?php echo formatRupiah($order['total_amount']); ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('close'); ?></button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Update Status Modal -->
        <div class="modal fade" id="updateStatusModal<?php echo $order['id']; ?>" tabindex="-1" aria-labelledby="updateStatusModalLabel<?php echo $order['id']; ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST">
                        <div class="modal-header">
                            <h5 class="modal-title" id="updateStatusModalLabel<?php echo $order['id']; ?>"><?php echo __('update_order_status'); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <input type="hidden" name="update_status" value="1">
                            
                            <div class="mb-3">
                                <label for="status<?php echo $order['id']; ?>" class="form-label"><?php echo __('select_status'); ?></label>
                                <select class="form-select" id="status<?php echo $order['id']; ?>" name="status" required>
                                    <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>><?php echo __('pending'); ?></option>
                                    <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>><?php echo __('processing'); ?></option>
                                    <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>><?php echo __('shipped'); ?></option>
                                    <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>><?php echo __('delivered'); ?></option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                            <button type="submit" class="btn btn-primary"><?php echo __('Update Status'); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Delete Order Modal -->
        <div class="modal fade" id="deleteOrderModal<?php echo $order['id']; ?>" tabindex="-1" aria-labelledby="deleteOrderModalLabel<?php echo $order['id']; ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteOrderModalLabel<?php echo $order['id']; ?>"><?php echo __('delete_order'); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <input type="hidden" name="delete_order" value="1">
                            
                            <p><?php echo __('confirm_delete_order'); ?> #<?php echo $order['id']; ?>?</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                            <button type="submit" class="btn btn-danger"><?php echo __('delete'); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>