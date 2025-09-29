<?php
session_start();
include 'config.php';

// Redirect to register if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: register.php');
    exit();
}

// Handle adding product to cart
if (isset($_GET['add'])) {
    // Validate product ID
    if (!is_numeric($_GET['add'])) {
        header('Location: cart.php');
        exit();
    }
    
    $product_id = (int)$_GET['add'];
    $user_id = $_SESSION['user_id'];
    
    // Check if product is already in cart
    $check_sql = "SELECT * FROM cart WHERE user_id = ? AND product_id = ?";
    if ($check_stmt = $conn->prepare($check_sql)) {
        $check_stmt->bind_param("ii", $user_id, $product_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update quantity
            $update_sql = "UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?";
            if ($update_stmt = $conn->prepare($update_sql)) {
                $update_stmt->bind_param("ii", $user_id, $product_id);
                $update_stmt->execute();
                $update_stmt->close();
            }
        } else {
            // Insert new item
            $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)";
            if ($insert_stmt = $conn->prepare($insert_sql)) {
                $insert_stmt->bind_param("ii", $user_id, $product_id);
                $insert_stmt->execute();
                $insert_stmt->close();
            }
        }
        $check_stmt->close();
        
        // Update cart count
        $count_sql = "SELECT SUM(quantity) as total FROM cart WHERE user_id = ?";
        if ($count_stmt = $conn->prepare($count_sql)) {
            $count_stmt->bind_param("i", $user_id);
            $count_stmt->execute();
            $count_result = $count_stmt->get_result();
            $count_row = $count_result->fetch_assoc();
            $_SESSION['cart_count'] = $count_row['total'] ?? 0;
            $count_stmt->close();
        }
    }
    
    header('Location: cart.php');
    exit();
}

// Handle removing product from cart
if (isset($_GET['remove'])) {
    // Validate cart item ID
    if (!is_numeric($_GET['remove'])) {
        header('Location: cart.php');
        exit();
    }
    
    $cart_item_id = (int)$_GET['remove'];
    $user_id = $_SESSION['user_id'];
    
    // Delete the item from cart
    $delete_sql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
    if ($delete_stmt = $conn->prepare($delete_sql)) {
        $delete_stmt->bind_param("ii", $cart_item_id, $user_id);
        $delete_stmt->execute();
        $delete_stmt->close();
        
        // Update cart count
        $count_sql = "SELECT SUM(quantity) as total FROM cart WHERE user_id = ?";
        if ($count_stmt = $conn->prepare($count_sql)) {
            $count_stmt->bind_param("i", $user_id);
            $count_stmt->execute();
            $count_result = $count_stmt->get_result();
            $count_row = $count_result->fetch_assoc();
            $_SESSION['cart_count'] = $count_row['total'] ?? 0;
            $count_stmt->close();
        }
    }
    
    header('Location: cart.php');
    exit();
}

// Handle updating product quantity in cart
if (isset($_GET['update_qty'])) {
    // Validate parameters
    if (!is_numeric($_GET['update_qty']) || !is_numeric($_GET['qty'])) {
        header('Location: cart.php');
        exit();
    }
    
    $cart_item_id = (int)$_GET['update_qty'];
    $quantity = (int)$_GET['qty'];
    $user_id = $_SESSION['user_id'];
    
    // Update quantity (minimum 1)
    if ($quantity < 1) $quantity = 1;
    
    $update_sql = "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?";
    if ($update_stmt = $conn->prepare($update_sql)) {
        $update_stmt->bind_param("iii", $quantity, $cart_item_id, $user_id);
        $update_stmt->execute();
        $update_stmt->close();
        
        // Update cart count
        $count_sql = "SELECT SUM(quantity) as total FROM cart WHERE user_id = ?";
        if ($count_stmt = $conn->prepare($count_sql)) {
            $count_stmt->bind_param("i", $user_id);
            $count_stmt->execute();
            $count_result = $count_stmt->get_result();
            $count_row = $count_result->fetch_assoc();
            $_SESSION['cart_count'] = $count_row['total'] ?? 0;
            $count_stmt->close();
        }
    }
    
    header('Location: cart.php');
    exit();
}

// Fetch cart items
$user_id = $_SESSION['user_id'];
$sql = "SELECT c.*, p.name, p.price, p.image FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Calculate total
    $total = 0;
    $cart_items = [];
    while ($row = $result->fetch_assoc()) {
        $cart_items[] = $row;
        $total += $row['price'] * $row['quantity'];
    }
    $stmt->close();
} else {
    // Handle database error
    $cart_items = [];
    $total = 0;
    // In a real application, you might want to log this error
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('shopping_cart'); ?> - VYSTRIX</title>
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
        
        .cart-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .cart-item {
            border-bottom: 1px solid #eee;
            padding: 20px 0;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .product-img {
            width: 100px;
            height: 100px;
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
        
        .btn-outline-primary:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(67, 97, 238, 0.2);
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
        
        .cart-summary {
            background: #f8f9ff;
            border-radius: 15px;
            padding: 25px;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        
        .summary-total {
            border-top: 2px solid #eee;
            padding-top: 15px;
            font-weight: 700;
            font-size: 1.2rem;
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
                width: 80px;
                height: 80px;
            }
            
            .cart-summary {
                margin-top: 2rem;
            }
        }
        
        @media (max-width: 576px) {
            .product-img {
                width: 60px;
                height: 60px;
            }
            
            .quantity-selector {
                transform: scale(0.9);
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Cart Content -->
    <div class="container my-5">
        <h1 class="section-title"><?php echo __('shopping_cart'); ?></h1>
        
        <?php if (count($cart_items) > 0): ?>
            <div class="cart-container p-4">
                <div class="row">
                    <div class="col-lg-8">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item">
                                <div class="d-flex">
                                    <img src="<?php echo $item['image']; ?>" class="product-img" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    <div class="ms-4 flex-grow-1">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h5 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h5>
                                                <p class="text-muted mb-2"><?php echo __('category'); ?>: <?php echo __('electronics'); ?></p>
                                                <p class="fw-bold text-primary fs-5 mb-0"><?php echo formatRupiah($item['price']); ?></p>
                                            </div>
                                            <div>
                                                <a href="?remove=<?php echo $item['id']; ?>" class="btn btn-link text-danger" onclick="return confirm('Are you sure you want to remove this item from your cart?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex align-items-center mt-3">
                                            <span class="me-3"><?php echo __('quantity'); ?>:</span>
                                            <div class="quantity-selector">
                                                <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">-</button>
                                                <input type="text" class="quantity-input" id="quantity-<?php echo $item['id']; ?>" value="<?php echo $item['quantity']; ?>" readonly>
                                                <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">+</button>
                                            </div>
                                            <span><?php echo formatRupiah($item['price'] * $item['quantity']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="cart-summary">
                            <h4 class="mb-4"><?php echo __('order_summary'); ?></h4>
                            
                            <div class="summary-item">
                                <span><?php echo __('subtotal'); ?></span>
                                <span><?php echo formatRupiah($total); ?></span>
                            </div>
                            <div class="summary-item">
                                <span><?php echo __('shipping'); ?></span>
                                <span><?php echo formatRupiah(5); ?></span>
                            </div>
                            <div class="summary-item">
                                <span><?php echo __('tax'); ?></span>
                                <span><?php echo formatRupiah($total * 0.1); ?></span>
                            </div>
                            <div class="summary-item summary-total">
                                <span><?php echo __('total'); ?></span>
                                <span class="text-primary"><?php echo formatRupiah($total + 5 + ($total * 0.1)); ?></span>
                            </div>
                            
                            <div class="d-grid gap-3 mt-4">
                                <button class="btn btn-primary btn-lg btn-animate" data-bs-toggle="modal" data-bs-target="#checkoutModal">
                                    <?php echo __('proceed_to_checkout'); ?>
                                </button>
                                <a href="index.php" class="btn btn-outline-primary btn-animate">
                                    <?php echo __('continue_shopping'); ?>
                                </a>
                            </div>
                            
                            <div class="mt-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="giftWrap">
                                    <label class="form-check-label" for="giftWrap">
                                        <?php echo __('add_gift_wrapping'); ?> (<?php echo formatRupiah(20000); ?>)
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4 p-4 bg-light rounded-3">
                            <h5 class="mb-3"><i class="fas fa-shield-alt text-success me-2"></i><?php echo __('secure_checkout'); ?></h5>
                            <p class="mb-0 text-muted"><?php echo __('your_information_is_securely_encrypted'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <div class="mb-4">
                    <i class="fas fa-shopping-cart text-muted" style="font-size: 5rem;"></i>
                </div>
                <h3><?php echo __('your_cart_is_empty'); ?></h3>
                <p class="text-muted mb-4"><?php echo __('add_some_products'); ?></p>
                <a href="index.php" class="btn btn-primary btn-lg btn-animate">
                    <i class="fas fa-shopping-bag me-2"></i><?php echo __('continue_shopping'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Checkout Modal -->
    <div class="modal fade" id="checkoutModal" tabindex="-1" aria-labelledby="checkoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="checkoutModalLabel"><?php echo __('checkout'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i><?php echo __('proceed_to_checkout_info'); ?>
                    </div>
                    <p><?php echo __('you_will_enter_shipping_details'); ?></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-animate" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                    <a href="checkout.php" class="btn btn-primary btn-animate"><?php echo __('proceed_to_checkout'); ?></a>
                </div>
            </div>
        </div>
    </div>

    <!-- Google Maps Modal -->
    <div class="modal fade" id="mapModal" tabindex="-1" aria-labelledby="mapModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="mapModalLabel"><?php echo __('select_location_on_map'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="map" style="height: 500px;"></div>
                    <div class="mt-3">
                        <input type="text" class="form-control" id="selectedAddress" placeholder="<?php echo __('selected_address_will_appear_here'); ?>" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-animate" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                    <button type="button" class="btn btn-primary btn-animate" id="confirmLocationBtn"><?php echo __('confirm_location'); ?></button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Google Maps API (in a real application, you would use your own API key) -->
    <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&callback=initMap" async defer></script>
    <script>
        function updateQuantity(cartId, change) {
            const quantityInput = document.getElementById('quantity-' + cartId);
            let quantity = parseInt(quantityInput.value);
            quantity += change;
            
            if (quantity < 1) quantity = 1;
            
            quantityInput.value = quantity;
            
            // Make AJAX call to update quantity in database
            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'cart.php?update_qty=' + cartId + '&qty=' + quantity, true);
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    // Reload the page to reflect changes
                    location.reload();
                }
            };
            xhr.send();
        }
        
        function updateTotalDisplay(cartId, quantity) {
            // This is a simplified version - in a real app, you would recalculate based on actual prices
            // For demo purposes, we'll just show that the quantity has changed
            console.log('Quantity for cart item ' + cartId + ' updated to ' + quantity);
        }
        
        // Google Maps integration
        document.getElementById('openMapBtn').addEventListener('click', function() {
            // Show the map modal
            var mapModal = new bootstrap.Modal(document.getElementById('mapModal'));
            mapModal.show();
            
            // Initialize the map (in a real application, you would use the Google Maps API)
            initializeMap();
        });
        
        function initializeMap() {
            // This is a placeholder for Google Maps integration
            // In a real application, you would:
            // 1. Load the Google Maps API with your API key
            // 2. Initialize the map with user's location or default coordinates
            // 3. Add click handlers to select location
            // 4. Reverse geocode the selected location to get address
            
            document.getElementById('map').innerHTML = '<div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted">' +
                '<i class="fas fa-map-marked-alt fa-3x mb-3"></i>' +
                '<p><?php echo __('google_maps_integration_would_appear_here'); ?></p>' +
                '<p class="small"><?php echo __('in_a_real_application_this_would_show_an_interactive_map'); ?></p>' +
                '<div class="mt-3"><button class="btn btn-primary" id="mockLocationBtn"><?php echo __('select_sample_location'); ?></button></div>' +
                '</div>';
            
            // Add event listener for mock location button
            document.getElementById('mockLocationBtn').addEventListener('click', function() {
                document.getElementById('selectedAddress').value = "<?php echo __('sample_address_jakarta_indonesia'); ?>";
            });
        }
        
        // Confirm location selection
        document.getElementById('confirmLocationBtn').addEventListener('click', function() {
            // Get the selected address (in a real app, this would come from Google Maps)
            const selectedAddress = document.getElementById('selectedAddress').value;
            
            if (selectedAddress) {
                // Update the shipping address field
                document.getElementById('shippingAddress').value = selectedAddress;
                
                // Close the map modal
                var mapModal = bootstrap.Modal.getInstance(document.getElementById('mapModal'));
                mapModal.hide();
            } else {
                alert("<?php echo __('please_select_a_location_first'); ?>");
            }
        });
        
        // Mock Google Maps initialization for demonstration
        function initMap() {
            // This function would be called by Google Maps API when loaded
            // In a real application, you would initialize the actual map here
            console.log("Google Maps API loaded");
        }
    </script>
</body>
</html>