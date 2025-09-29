<?php
session_start();
include 'config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if wishlist table exists
$table_exists = false;
$table_check_sql = "SHOW TABLES LIKE 'wishlist'";
$table_check_result = $conn->query($table_check_sql);
if ($table_check_result->num_rows > 0) {
    $table_exists = true;
}

// If wishlist table doesn't exist, attempt to create it
if (!$table_exists) {
    $create_table_sql = "
    CREATE TABLE wishlist (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_product (user_id, product_id)
    )";
    
    if ($conn->query($create_table_sql) === TRUE) {
        $table_exists = true;
    }
}

// Add or remove from wishlist
if (isset($_GET['add']) && $table_exists) {
    $user_id = $_SESSION['user_id'];
    $product_id = (int)$_GET['add'];
    
    // Check if product is already in wishlist
    $check_sql = "SELECT * FROM wishlist WHERE user_id = ? AND product_id = ?";
    if ($check_stmt = $conn->prepare($check_sql)) {
        $check_stmt->bind_param("ii", $user_id, $product_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows == 0) {
            // Insert into wishlist
            $insert_sql = "INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)";
            if ($insert_stmt = $conn->prepare($insert_sql)) {
                $insert_stmt->bind_param("ii", $user_id, $product_id);
                $insert_stmt->execute();
                $insert_stmt->close();
            }
        }
        $check_stmt->close();
    }
    
    // Redirect back without add parameter
    header("Location: wishlist.php");
    exit();
}

if (isset($_GET['remove']) && $table_exists) {
    $user_id = $_SESSION['user_id'];
    $product_id = (int)$_GET['remove'];
    
    $sql = "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $stmt->close();
    }
    
    // Redirect back without remove parameter
    header("Location: wishlist.php");
    exit();
}

// Fetch wishlist items if table exists
$wishlist_items = [];
if ($table_exists) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT w.*, p.name, p.price, p.image, p.stock FROM wishlist w JOIN products p ON w.product_id = p.id WHERE w.user_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $wishlist_items[] = $row;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('wishlist'); ?> - VYSTRIX</title>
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
        
        .wishlist-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .wishlist-item {
            border-bottom: 1px solid #eee;
            padding: 20px 0;
        }
        
        .wishlist-item:last-child {
            border-bottom: none;
        }
        
        .product-img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 10px;
        }
        
        .btn-primary {
            background-color: var(--primary);
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 500;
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
        
        .btn-outline-primary {
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-outline-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(67, 97, 238, 0.1), transparent);
            transition: 0.5s;
        }
        
        .btn-outline-primary:hover::before {
            left: 100%;
        }
        
        .btn-outline-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.2);
        }
        
        .section-title {
            position: relative;
            margin: 2rem 0 1.5rem;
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
        
        /* Responsive improvements */
        @media (max-width: 768px) {
            .product-img {
                width: 100px;
                height: 100px;
            }
        }
        
        @media (max-width: 576px) {
            .product-img {
                width: 80px;
                height: 80px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Wishlist Content -->
    <div class="container my-5">
        <h1 class="section-title"><?php echo __('wishlist'); ?></h1>
        
        <?php if (!$table_exists): ?>
            <div class="text-center py-5">
                <div class="mb-4">
                    <i class="fas fa-exclamation-triangle text-warning" style="font-size: 5rem;"></i>
                </div>
                <h3><?php echo __('wishlist_not_available'); ?></h3>
                <p class="text-muted mb-4"><?php echo __('wishlist_table_creation_failed'); ?></p>
                <p class="mb-4"><?php echo __('please_contact_administrator'); ?></p>
                <a href="index.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-shopping-bag me-2"></i><?php echo __('continue_shopping'); ?>
                </a>
            </div>
        <?php elseif (count($wishlist_items) > 0): ?>
            <div class="wishlist-container p-4">
                <?php foreach ($wishlist_items as $item): ?>
                    <div class="wishlist-item">
                        <div class="d-flex">
                            <img src="<?php echo $item['image']; ?>" class="product-img" alt="<?php echo htmlspecialchars($item['name']); ?>">
                            <div class="ms-4 flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h5>
                                        <p class="fw-bold text-primary fs-5 mb-0"><?php echo formatRupiah($item['price']); ?></p>
                                        <p class="text-muted mb-2"><?php echo $item['stock']; ?> <?php echo __('in_stock'); ?></p>
                                    </div>
                                    <div>
                                        <a href="?remove=<?php echo $item['product_id']; ?>" class="btn btn-link text-danger" onclick="return confirm('<?php echo __('are_you_sure_remove_wishlist'); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-2 mt-3">
                                    <a href="product.php?id=<?php echo $item['product_id']; ?>" class="btn btn-primary flex-grow-1"><?php echo __('view_details'); ?></a>
                                    <a href="cart.php?add=<?php echo $item['product_id']; ?>" class="btn btn-outline-primary flex-grow-1"><?php echo __('add_to_cart'); ?></a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <div class="mb-4">
                    <i class="fas fa-heart text-muted" style="font-size: 5rem;"></i>
                </div>
                <h3><?php echo __('Wishlistmu Masih Kosong Nih'); ?></h3>
                <p class="text-muted mb-4"><?php echo __('Tambahkan Product Ke Wishlistmu'); ?></p>
                <a href="index.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-shopping-bag me-2"></i><?php echo __('continue_shopping'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>