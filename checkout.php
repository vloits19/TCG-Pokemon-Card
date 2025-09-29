<?php
session_start();
include 'config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if cart is empty
$user_id = $_SESSION['user_id'];
$sql = "SELECT c.*, p.name, p.price, p.image FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$cart_items = $result->fetch_all(MYSQLI_ASSOC);

if (count($cart_items) == 0) {
    header('Location: cart.php');
    exit();
}

// Calculate total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $shipping_address = isset($_POST['shipping_address']) ? trim($_POST['shipping_address']) : '';
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';
    
    // Validate input
    if (empty($shipping_address)) {
        $error = 'Alamat pengiriman wajib diisi.';
    } else {
        // Process order
        $conn->begin_transaction();
        
        try {
            // Insert order
            $order_sql = "INSERT INTO orders (user_id, total_amount) VALUES (?, ?)";
            $order_stmt = $conn->prepare($order_sql);
            $order_stmt->bind_param("id", $user_id, $total);
            $order_stmt->execute();
            $order_id = $conn->insert_id;
            
            // Insert order items
            foreach ($cart_items as $item) {
                $order_item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
                $order_item_stmt = $conn->prepare($order_item_sql);
                $order_item_stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                $order_item_stmt->execute();
            }
            
            // Clear cart
            $clear_cart_sql = "DELETE FROM cart WHERE user_id = ?";
            $clear_cart_stmt = $conn->prepare($clear_cart_sql);
            $clear_cart_stmt->bind_param("i", $user_id);
            $clear_cart_stmt->execute();
            
            // Update session cart count
            $_SESSION['cart_count'] = 0;
            
            // Commit transaction
            $conn->commit();
            
            // Redirect to order confirmation
            header("Location: order-confirmation.php?id=$order_id");
            exit();
        } catch (Exception $e) {
            // Rollback transaction
            $conn->rollback();
            $error = 'Terjadi kesalahan saat memproses pesanan. Silakan coba lagi.';
        }
    }
}

// Get user info for default values
$user_sql = "SELECT * FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();
$default_address = $user['address'] ?? '';
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('checkout'); ?> - VYSTRIX</title>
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
        
        .checkout-container {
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
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Checkout Content -->
    <div class="container my-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><?php echo __('home'); ?></a></li>
                <li class="breadcrumb-item"><a href="cart.php" class="text-decoration-none"><?php echo __('cart'); ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo __('checkout'); ?></li>
            </ol>
        </nav>
        
        <h2 class="section-title"><?php echo __('checkout'); ?></h2>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="checkout-container">
            <div class="p-4">
                <form method="POST">
                    <div class="row">
                        <div class="col-lg-8">
                            <h4 class="mb-4"><?php echo __('shipping_information'); ?></h4>
                            
                            <div class="mb-3">
                                <label for="shipping_address" class="form-label"><?php echo __('full_address'); ?></label>
                                <textarea class="form-control" id="shipping_address" name="shipping_address" rows="3" required><?php echo htmlspecialchars($default_address); ?></textarea>
                            </div>
                            
                            <h4 class="mt-5 mb-4"><?php echo __('payment_method'); ?></h4>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="payment_method" id="creditCard" value="credit_card" checked>
                                <label class="form-check-label" for="creditCard">
                                    <?php echo __('credit_debit_card'); ?>
                                </label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="payment_method" id="bankTransfer" value="bank_transfer">
                                <label class="form-check-label" for="bankTransfer">
                                    <?php echo __('bank_transfer'); ?>
                                </label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="payment_method" id="cashOnDelivery" value="cash_on_delivery">
                                <label class="form-check-label" for="cashOnDelivery">
                                    <?php echo __('cash_on_delivery'); ?>
                                </label>
                            </div>
                        </div>
                        
                        <div class="col-lg-4">
                            <div class="order-summary">
                                <h4 class="mb-4"><?php echo __('order_summary'); ?></h4>
                                
                                <?php foreach ($cart_items as $item): ?>
                                    <div class="d-flex mb-3">
                                        <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="img-fluid rounded" style="width: 60px; height: 60px; object-fit: cover;">
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-1"><?php echo $item['name']; ?></h6>
                                            <p class="mb-0 text-muted"><?php echo $item['quantity']; ?> x <?php echo formatRupiah($item['price']); ?></p>
                                        </div>
                                        <div class="text-end">
                                            <div class="fw-bold"><?php echo formatRupiah($item['price'] * $item['quantity']); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span><?php echo __('subtotal'); ?></span>
                                    <span><?php echo formatRupiah($total); ?></span>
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
                                    <span><?php echo formatRupiah($total); ?></span>
                                </div>
                                
                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary w-100 btn-lg btn-animate">
                                        <i class="fas fa-shopping-bag me-2"></i><?php echo __('place_order'); ?>
                                    </button>
                                    
                                    <a href="cart.php" class="btn btn-outline-primary w-100 mt-2 btn-animate">
                                        <i class="fas fa-arrow-left me-2"></i><?php echo __('back_to_cart'); ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>