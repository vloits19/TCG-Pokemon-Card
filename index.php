<?php
include 'config.php';

// Fetch products from database
$sql = "SELECT * FROM products";
$result = $conn->query($sql);

// Initialize products array
$products = [];
if ($result) {
    while($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
} else {
    // Handle database error
    // In a real application, you might want to log this error
    $products = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VYSTRIX - Premium Shopping Experience</title>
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
        
        .hero-section {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 5rem 0;
            border-radius: 0 0 20px 20px;
            margin-bottom: 2rem;
        }
        
        .product-card {
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            height: 100%;
            transform: translateY(0);
            position: relative;
        }
        
        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.1) 0%, transparent 100%);
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: -1;
        }
        
        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .product-card:hover::before {
            opacity: 1;
        }
        
        .product-img {
            height: 200px;
            object-fit: cover;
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
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .btn-primary:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
        }
        
        .btn-outline-primary {
            border-radius: 50px;
            padding: 10px 25px;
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
        
        .btn-outline-primary:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(67, 97, 238, 0.2);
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
        
        /* Button hover animations */
        .btn-animate {
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .btn-animate::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }
        
        .btn-animate:hover::before {
            left: 100%;
        }
        
        .btn-animate:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .btn-animate:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
        }
        
        .feature-icon {
            width: 50px;
            height: 50px;
            background: rgba(67, 97, 238, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            color: var(--primary);
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
        }
        
        .navbar-brand img {
            height: 40px;
            margin-right: 10px;
        }
        
        .dropdown-menu {
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border: none;
        }
        
        /* Responsive improvements */
        @media (max-width: 768px) {
            .hero-section {
                padding: 3rem 0;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .product-img {
                height: 150px;
            }
        }
        
        @media (max-width: 576px) {
            .hero-section {
                padding: 2rem 0;
            }
            
            .product-img {
                height: 120px;
            }
            
            .btn {
                padding: 8px 16px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-3"><?php echo __('premium_pokemon_tcg_collection'); ?></h1>
                    <p class="lead mb-4"><?php echo __('discover_rare_cards'); ?></p>
                    <div class="d-flex gap-3">
                        <a href="#products" class="btn btn-light btn-lg px-4 py-2 btn-animate"><?php echo __('shop_now'); ?></a>
                    </div>
                </div>
                <div class="col-lg-6 d-none d-lg-block text-center">
                    <img src="assets/img/Thumbnail.jpg" alt="Pokémon TCG" class="img-fluid rounded-3">
                </div>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="container my-5">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="text-center p-4">
                    <div class="feature-icon mx-auto">
                        <i class="fas fa-truck fa-lg"></i>
                    </div>
                    <h5><?php echo __('fast_delivery'); ?></h5>
                    <p class="text-muted"><?php echo __('free_shipping_desc'); ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-center p-4">
                    <div class="feature-icon mx-auto">
                        <i class="fas fa-shield-alt fa-lg"></i>
                    </div>
                    <h5><?php echo __('secure_payment'); ?></h5>
                    <p class="text-muted"><?php echo __('secure_payment_desc'); ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-center p-4">
                    <div class="feature-icon mx-auto">
                        <i class="fas fa-headset fa-lg"></i>
                    </div>
                    <h5><?php echo __('support'); ?></h5>
                    <p class="text-muted"><?php echo __('support_desc'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Products Section -->
    <div class="container my-5" id="products">
        <h2 class="section-title"><?php echo __('featured_products'); ?></h2>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $row): ?>
                    <div class="col">
                        <div class="card product-card h-100">
                            <img src="<?php echo $row['image']; ?>" class="card-img-top product-img" alt="<?php echo htmlspecialchars($row['name']); ?>">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($row['name']); ?></h5>
                                <p class="card-text flex-grow-1"><?php echo htmlspecialchars(substr($row['description'], 0, 80)); ?>...</p>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold fs-5 text-primary"><?php echo formatRupiah($row['price']); ?></span>
                                        <span class="badge bg-success"><?php echo $row['stock']; ?> <?php echo __('in stock'); ?></span>
                                    </div>
                                    <div class="btn-group w-100 mt-3" role="group">
                                        <a href="product.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-animate"><?php echo __('view_details'); ?></a>
                                        <a href="cart.php?add=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-animate"><?php echo __('add_to_cart'); ?></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i><?php echo __('no products available'); ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Newsletter Section -->
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow rounded-3">
                    <div class="card-body p-5 text-center">
                        <?php
                        if (isset($_POST['subscribe'])) {
                            $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
                            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                // In a real application, you would save this to a database
                                echo '<div class="alert alert-success">Thank you for subscribing to our newsletter!</div>';
                            } else {
                                echo '<div class="alert alert-danger">Please enter a valid email address.</div>';
                            }
                        }
                        ?>
                        <h3 class="mb-3"><?php echo __('subscribe_to_newsletter'); ?></h3>
                        <p class="text-muted mb-4"><?php echo __('newsletter_desc'); ?></p>
                        <form method="POST">
                            <div class="input-group mb-3">
                                <input type="email" class="form-control form-control-lg" placeholder="Enter your email" name="email">
                                <button class="btn btn-primary btn-lg px-4" type="submit" name="subscribe">Subscribe</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>