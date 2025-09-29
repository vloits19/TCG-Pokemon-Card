<?php
session_start();
include 'config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: login.php');
    exit();
}

// Handle product deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_product'])) {
    $product_id = intval($_POST['product_id']);
    
    // Delete product from cart first
    $sql1 = "DELETE FROM cart WHERE product_id = ?";
    $stmt1 = $conn->prepare($sql1);
    $stmt1->bind_param("i", $product_id);
    $stmt1->execute();
    
    // Delete product from order_items first
    $sql2 = "DELETE FROM order_items WHERE product_id = ?";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("i", $product_id);
    $stmt2->execute();
    
    // Delete product
    $sql3 = "DELETE FROM products WHERE id = ?";
    $stmt3 = $conn->prepare($sql3);
    $stmt3->bind_param("i", $product_id);
    if ($stmt3->execute()) {
        $success_message = "Produk berhasil dihapus.";
    } else {
        $error_message = "Gagal menghapus produk.";
    }
}

// Handle product creation/update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_product'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    
    // Handle file upload
    $image = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "assets/img/";
        // Create directory if it doesn't exist with proper permissions
        if (!file_exists($target_dir)) {
            if (!mkdir($target_dir, 0755, true)) {
                $error_message = "Gagal membuat direktori upload.";
            }
        }
        
        // Check if directory is writable
        if (!is_writable($target_dir)) {
            $error_message = "Direktori upload tidak dapat ditulisi.";
        }
        
        if (!isset($error_message)) {
            $file_extension = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
            $allowed_extensions = array("jpg", "jpeg", "png", "gif");
            
            // Check if file extension is allowed
            if (in_array($file_extension, $allowed_extensions)) {
                // Generate unique filename to prevent conflicts
                $new_filename = uniqid() . '.' . $file_extension;
                $target_file = $target_dir . $new_filename;
                
                // Validate file size (max 5MB)
                if ($_FILES["image"]["size"] > 5000000) {
                    $error_message = "Ukuran file terlalu besar. Maksimal 5MB.";
                } else {
                    // Move uploaded file to target directory
                    if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                        $image = $target_file;
                    } else {
                        $error_message = "Gagal mengupload gambar. Periksa hak akses direktori.";
                    }
                }
            } else {
                $error_message = "Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau GIF.";
            }
        }
    }
    
    if (isset($_POST['product_id']) && !empty($_POST['product_id'])) {
        // Update existing product
        $product_id = intval($_POST['product_id']);
        
        if (!empty($image)) {
            // Update with new image
            $sql = "UPDATE products SET name = ?, description = ?, price = ?, stock = ?, image = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdiss", $name, $description, $price, $stock, $image, $product_id);
        } else {
            // Update without changing image
            $sql = "UPDATE products SET name = ?, description = ?, price = ?, stock = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdis", $name, $description, $price, $stock, $product_id);
        }
        
        if ($stmt->execute()) {
            $success_message = "Produk berhasil diperbarui.";
        } else {
            $error_message = "Gagal memperbarui produk.";
        }
    } else {
        // Create new product
        if (empty($image)) {
            // Use default image if no image uploaded
            $image = "assets/img/img_" . (time() % 5 + 1) . ".jpg";
        }
        
        $sql = "INSERT INTO products (name, description, price, image, stock) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdss", $name, $description, $price, $image, $stock);
        if ($stmt->execute()) {
            $success_message = "Produk berhasil ditambahkan.";
        } else {
            $error_message = "Gagal menambahkan produk.";
        }
    }
}

// Fetch all products
$sql = "SELECT * FROM products ORDER BY created_at DESC";
$result = $conn->query($sql);
$products = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Count total products
$total_products = count($products);
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('admin_products'); ?> - VYSTRIX</title>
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
        
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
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
                    <a class="nav-link active" href="admin-products.php">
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
            </ul>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="section-title"><?php echo __('admin_products'); ?></h2>
                    <p class="text-muted"><?php echo __('manage_all_products'); ?></p>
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
            
            <!-- Products Table -->
            <div class="row">
                <div class="col-12">
                    <div class="table-container">
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h4 class="mb-0"><?php echo __('all_products'); ?> (<?php echo $total_products; ?>)</h4>
                                <div class="d-flex">
                                    <div class="input-group me-2" style="width: 300px;">
                                        <input type="text" class="form-control" placeholder="<?php echo __('search_products'); ?>">
                                        <button class="btn btn-outline-secondary" type="button">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                                        <i class="fas fa-plus me-2"></i><?php echo __('add_new_product'); ?>
                                    </button>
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
                                        <?php if (count($products) > 0): ?>
                                            <?php foreach ($products as $product): ?>
                                                <tr>
                                                    <td><?php echo $product['id']; ?></td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>" class="product-img me-3">
                                                            <div>
                                                                <div><?php echo $product['name']; ?></div>
                                                                <div class="text-muted small"><?php echo substr($product['description'], 0, 50); ?>...</div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?php echo formatRupiah($product['price']); ?></td>
                                                    <td>
                                                        <?php if ($product['stock'] > 10): ?>
                                                            <span class="text-success"><?php echo $product['stock']; ?> <?php echo __('in_stock'); ?></span>
                                                        <?php elseif ($product['stock'] > 0): ?>
                                                            <span class="text-warning"><?php echo $product['stock']; ?> <?php echo __('low_stock'); ?></span>
                                                        <?php else: ?>
                                                            <span class="text-danger"><?php echo __('out_of_stock'); ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('d M Y', strtotime($product['created_at'])); ?></td>
                                                    <td>
                                                        <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editProductModal<?php echo $product['id']; ?>">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteProductModal<?php echo $product['id']; ?>">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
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
            </div>
        </div>
    </div>
    
    <!-- Add Product Modal -->
    <div class="modal fade <?php echo isset($_GET['add']) ? 'show' : ''; ?>" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="<?php echo isset($_GET['add']) ? 'false' : 'true'; ?>" <?php echo isset($_GET['add']) ? 'style="display: block;"' : ''; ?>>
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addProductModalLabel"><?php echo __('add_new_product'); ?></h5>
                        <a href="admin-products.php" class="btn-close" aria-label="Close"></a>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="save_product" value="1">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label"><?php echo __('product_name'); ?></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label"><?php echo __('description'); ?></label>
                            <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="price" class="form-label"><?php echo __('price'); ?></label>
                                <input type="number" class="form-control" id="price" name="price" step="0.01" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="stock" class="form-label"><?php echo __('stock'); ?></label>
                                <input type="number" class="form-control" id="stock" name="stock" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="image" class="form-label"><?php echo __('product_image'); ?></label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                            <div class="form-text"><?php echo __('image_upload_info'); ?></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="admin-products.php" class="btn btn-secondary"><?php echo __('cancel'); ?></a>
                        <button type="submit" class="btn btn-primary"><?php echo __('save'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php if (isset($_GET['add'])): ?>
    <div class="modal-backdrop fade show"></div>
    <script>
        // Show the modal when page loads with ?add parameter
        document.addEventListener('DOMContentLoaded', function() {
            var modalElement = document.getElementById('addProductModal');
            var modal = new bootstrap.Modal(modalElement);
            modal.show();
        });
    </script>
    <?php endif; ?>
    
    <!-- Edit Product Modals -->
    <?php foreach ($products as $product): ?>
        <div class="modal fade" id="editProductModal<?php echo $product['id']; ?>" tabindex="-1" aria-labelledby="editProductModalLabel<?php echo $product['id']; ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editProductModalLabel<?php echo $product['id']; ?>"><?php echo __('edit_product'); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="save_product" value="1">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            
                            <div class="mb-3">
                                <label for="name<?php echo $product['id']; ?>" class="form-label"><?php echo __('product_name'); ?></label>
                                <input type="text" class="form-control" id="name<?php echo $product['id']; ?>" name="name" value="<?php echo $product['name']; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description<?php echo $product['id']; ?>" class="form-label"><?php echo __('description'); ?></label>
                                <textarea class="form-control" id="description<?php echo $product['id']; ?>" name="description" rows="3" required><?php echo $product['description']; ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="price<?php echo $product['id']; ?>" class="form-label"><?php echo __('price'); ?></label>
                                    <input type="number" class="form-control" id="price<?php echo $product['id']; ?>" name="price" step="0.01" value="<?php echo $product['price']; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="stock<?php echo $product['id']; ?>" class="form-label"><?php echo __('stock'); ?></label>
                                    <input type="number" class="form-control" id="stock<?php echo $product['id']; ?>" name="stock" value="<?php echo $product['stock']; ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="image<?php echo $product['id']; ?>" class="form-label"><?php echo __('product_image'); ?></label>
                                <?php if (!empty($product['image'])): ?>
                                    <div class="mb-2">
                                        <img src="<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>" class="img-thumbnail" style="max-height: 100px;">
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control" id="image<?php echo $product['id']; ?>" name="image" accept="image/*">
                                <div class="form-text"><?php echo __('leave_blank_to_keep_current_image'); ?></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                            <button type="submit" class="btn btn-primary"><?php echo __('save'); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Delete Product Modal -->
        <div class="modal fade" id="deleteProductModal<?php echo $product['id']; ?>" tabindex="-1" aria-labelledby="deleteProductModalLabel<?php echo $product['id']; ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteProductModalLabel<?php echo $product['id']; ?>"><?php echo __('delete_product'); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <input type="hidden" name="delete_product" value="1">
                            
                            <p><?php echo __('confirm_delete_product'); ?> <strong><?php echo $product['name']; ?></strong>?</p>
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