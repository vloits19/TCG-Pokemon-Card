<?php
session_start();
include 'config.php';

// Check if product ID is provided and is valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$product_id = (int)$_GET['id'];

// Check if wishlist table exists
$table_exists = false;
$table_check_sql = "SHOW TABLES LIKE 'wishlist'";
$table_check_result = $conn->query($table_check_sql);
if ($table_check_result->num_rows > 0) {
    $table_exists = true;
}

// Add to wishlist functionality
if (isset($_GET['add']) && isset($_SESSION['user_id']) && $table_exists) {
    $user_id = $_SESSION['user_id'];
    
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
    
    // Redirect back to product page without add parameter
    header("Location: product.php?id=$product_id");
    exit();
}

// Fetch product details
$sql = "SELECT * FROM products WHERE id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        header('Location: index.php');
        exit();
    }
    
    $product = $result->fetch_assoc();
    $stmt->close();
} else {
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - VYSTRIX</title>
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
        
        .product-image {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .product-thumbnails {
            margin-top: 1rem;
        }
        
        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 10px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        
        .thumbnail:hover, .thumbnail.active {
            border-color: var(--primary);
            transform: scale(1.05);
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
        
        .btn-outline-primary:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(67, 97, 238, 0.2);
        }
        
        .product-meta {
            display: flex;
            gap: 15px;
            margin: 15px 0;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
            background: rgba(67, 97, 238, 0.1);
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.9rem;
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
        
        .quantity-selector {
            display: flex;
            align-items: center;
            border: 1px solid #ddd;
            border-radius: 50px;
            width: fit-content;
        }
        
        .quantity-btn {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
        }
        
        .quantity-input {
            width: 50px;
            height: 40px;
            border: none;
            text-align: center;
            background: transparent;
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
        }
        
        .navbar-brand img {
            height: 40px;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Product Detail -->
    <div class="container my-5">
        <div class="row g-5">
            <!-- Product Images -->
            <div class="col-lg-6">
                <div class="position-sticky" style="top: 20px;">
                    <img src="<?php echo $product['image']; ?>" class="img-fluid product-image w-100" alt="<?php echo htmlspecialchars($product['name']); ?>" id="mainImage">
                    
                    <div class="product-thumbnails d-flex gap-3 justify-content-center mt-4">
                        <img src="<?php echo $product['image']; ?>" class="thumbnail active" alt="<?php echo htmlspecialchars($product['name']); ?>" data-image="<?php echo $product['image']; ?>">
                        <img src="<?php echo $product['image']; ?>" class="thumbnail" alt="<?php echo htmlspecialchars($product['name']); ?>" data-image="<?php echo $product['image']; ?>">
                        <img src="<?php echo $product['image']; ?>" class="thumbnail" alt="<?php echo htmlspecialchars($product['name']); ?>" data-image="<?php echo $product['image']; ?>">
                    </div>
                    
                    <div class="d-flex gap-2 mt-4">
                        <button type="button" class="btn btn-outline-primary flex-grow-1 btn-animate" data-bs-toggle="modal" data-bs-target="#imageModal">
                            <i class="fas fa-expand me-2"></i><?php echo __('view_fullscreen'); ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Product Information -->
            <div class="col-lg-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><?php echo __('home'); ?></a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
                    </ol>
                </nav>
                
                <h1 class="fw-bold mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="product-meta">
                    <div class="meta-item">
                        <i class="fas fa-star text-warning"></i>
                        <span>4.8 (128 <?php echo __('reviews'); ?>)</span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-code-branch"></i>
                        <span><?php echo __('in_stock'); ?></span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-shield-alt"></i>
                        <span><?php echo __('warranty'); ?></span>
                    </div>
                </div>
                
                <div class="d-flex align-items-center mb-4">
                    <h2 class="fw-bold text-primary mb-0 me-3"><?php echo formatRupiah($product['price']); ?></h2>
                    <span class="badge bg-success fs-6">20% <?php echo __('off'); ?></span>
                </div>
                
                <p class="lead"><?php echo htmlspecialchars($product['description']); ?></p>
                
                <div class="border-top border-bottom py-4 my-4">
                    <div class="d-flex align-items-center mb-3">
                        <span class="me-3 fw-medium"><?php echo __('quantity'); ?>:</span>
                        <div class="quantity-selector">
                            <button class="quantity-btn" id="decrease">-</button>
                            <input type="text" class="quantity-input" id="quantity" value="1" readonly>
                            <button class="quantity-btn" id="increase">+</button>
                        </div>
                        <span class="ms-3 text-muted">(<?php echo $product['stock']; ?> <?php echo __('items_available'); ?>)</span>
                    </div>
                </div>
                
                <div class="d-grid gap-3 d-md-flex">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="cart.php?add=<?php echo $product['id']; ?>" class="btn btn-primary btn-lg flex-grow-1 btn-animate">
                            <i class="fas fa-shopping-cart me-2"></i><?php echo __('add_to_cart'); ?>
                        </a>
                        <a href="cart.php?add=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-lg flex-grow-1 btn-animate">
                            <i class="fas fa-bolt me-2"></i><?php echo __('buy_now'); ?>
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-primary btn-lg flex-grow-1 btn-animate">
                            <i class="fas fa-shopping-cart me-2"></i><?php echo __('add_to_cart'); ?>
                        </a>
                        <a href="register.php" class="btn btn-outline-primary btn-lg flex-grow-1 btn-animate">
                            <i class="fas fa-bolt me-2"></i><?php echo __('buy_now'); ?>
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="border-top pt-4 mt-4">
                    <div class="d-flex gap-3">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <?php if ($table_exists): ?>
                                <a href="wishlist.php?add=<?php echo $product['id']; ?>" class="btn btn-light btn-animate">
                                    <i class="fas fa-heart me-2"></i><?php echo __('add_to_wishlist'); ?>
                                </a>
                            <?php else: ?>
                                <a href="#" class="btn btn-light btn-animate disabled" onclick="alert('Wishlist feature is not available'); return false;">
                                    <i class="fas fa-heart me-2"></i><?php echo __('add_to_wishlist'); ?>
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-light btn-animate">
                                <i class="fas fa-heart me-2"></i><?php echo __('add_to_wishlist'); ?>
                            </a>
                        <?php endif; ?>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" target="_blank" class="btn btn-light btn-animate">
                            <i class="fas fa-share-alt me-2"></i><?php echo __('share'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Product Description -->
        <div class="row mt-5">
            <div class="col-12">
                <h3 class="section-title"><?php echo __('description'); ?></h3>
                <div class="bg-white p-4 rounded-3 shadow-sm">
                    <p><?php echo $product['description']; ?></p>
                    <p><?php echo __('product_description'); ?></p>
                    <ul>
                        <li><?php echo __('premium_materials'); ?></li>
                        <li><?php echo __('advanced_technology'); ?></li>
                        <li><?php echo __('durable_construction'); ?></li>
                        <li><?php echo __('sleek_design'); ?></li>
                        <li><?php echo __('easy_to_use'); ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Fullscreen Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalLabel"><?php echo $product['name']; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center d-flex align-items-center justify-content-center">
                    <img src="<?php echo $product['image']; ?>" class="img-fluid" alt="<?php echo $product['name']; ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <div class="container my-5">
        <h3 class="section-title"><?php echo __('related_products'); ?></h3>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
            <!-- We'll show the same products as related for demo purposes -->
            <?php
            $related_sql = "SELECT * FROM products WHERE id != ? ORDER BY RAND() LIMIT 4";
            $related_stmt = $conn->prepare($related_sql);
            $related_stmt->bind_param("i", $product_id);
            $related_stmt->execute();
            $related_result = $related_stmt->get_result();
            
            while($related_product = $related_result->fetch_assoc()):
            ?>
            <div class="col">
                <div class="card h-100 border-0 shadow-sm">
                    <img src="<?php echo $related_product['image']; ?>" class="card-img-top" style="height: 200px; object-fit: cover;" alt="<?php echo $related_product['name']; ?>">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo $related_product['name']; ?></h5>
                        <p class="card-text text-primary fw-bold"><?php echo formatRupiah($related_product['price']); ?></p>
                        <a href="product.php?id=<?php echo $related_product['id']; ?>" class="btn btn-outline-primary w-100 btn-animate"><?php echo __('view_details'); ?></a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Thumbnail image switching
        document.querySelectorAll('.thumbnail').forEach(thumb => {
            thumb.addEventListener('click', function() {
                document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                document.getElementById('mainImage').src = this.getAttribute('data-image');
            });
        });
        
        // Quantity selector
        document.getElementById('increase').addEventListener('click', function() {
            let quantityInput = document.getElementById('quantity');
            let quantity = parseInt(quantityInput.value);
            quantityInput.value = quantity + 1;
        });
        
        document.getElementById('decrease').addEventListener('click', function() {
            let quantityInput = document.getElementById('quantity');
            let quantity = parseInt(quantityInput.value);
            if (quantity > 1) {
                quantityInput.value = quantity - 1;
            }
        });
        
        // Prevent non-numeric input in quantity field
        document.getElementById('quantity').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value === '' || parseInt(this.value) < 1) {
                this.value = 1;
            }
        });
    </script>
</body>
</html>