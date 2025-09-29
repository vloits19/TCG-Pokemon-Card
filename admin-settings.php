<?php
session_start();
include 'config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: login.php');
    exit();
}

// Handle settings update
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    // In a real application, you would update settings in the database
    $success_message = __('settings_saved_successfully');
}

// Current settings (in a real application, these would be fetched from the database)
$site_name = 'VYSTRIX';
$site_description = 'Your one-stop destination for premium Pokémon TCG cards at affordable prices with exceptional service.';
$contact_email = 'admin@vystrix.com';
$contact_phone = '081234567890';
$address = 'Jl. Contoh No. 123, Jakarta, Indonesia';
$currency = 'IDR';
$tax_rate = '10';
$shipping_cost = '15000';
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('settings'); ?> - VYSTRIX</title>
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
        
        .form-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            padding: 30px;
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
                    <a class="nav-link" href="admin-analytics.php">
                        <i class="fas fa-chart-line"></i> <span><?php echo __('analytics'); ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="admin-settings.php">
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
                    <h2 class="section-title"><?php echo __('settings'); ?></h2>
                    <p class="text-muted"><?php echo __('manage_system_settings'); ?></p>
                </div>
            </div>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="update_settings" value="1">
                
                <!-- General Settings -->
                <div class="form-section">
                    <h4 class="mb-4"><?php echo __('general_settings'); ?></h4>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="site_name" class="form-label"><?php echo __('site_name'); ?></label>
                            <input type="text" class="form-control" id="site_name" name="site_name" value="<?php echo $site_name; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="contact_email" class="form-label"><?php echo __('contact_email'); ?></label>
                            <input type="email" class="form-control" id="contact_email" name="contact_email" value="<?php echo $contact_email; ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="contact_phone" class="form-label"><?php echo __('contact_phone'); ?></label>
                            <input type="text" class="form-control" id="contact_phone" name="contact_phone" value="<?php echo $contact_phone; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="currency" class="form-label"><?php echo __('currency'); ?></label>
                            <select class="form-select" id="currency" name="currency">
                                <option value="IDR" <?php echo $currency == 'IDR' ? 'selected' : ''; ?>>IDR (Indonesian Rupiah)</option>
                                <option value="USD" <?php echo $currency == 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="site_description" class="form-label"><?php echo __('site_description'); ?></label>
                        <textarea class="form-control" id="site_description" name="site_description" rows="3"><?php echo $site_description; ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label"><?php echo __('address'); ?></label>
                        <textarea class="form-control" id="address" name="address" rows="2"><?php echo $address; ?></textarea>
                    </div>
                </div>
                
                <!-- Financial Settings -->
                <div class="form-section">
                    <h4 class="mb-4"><?php echo __('financial_settings'); ?></h4>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tax_rate" class="form-label"><?php echo __('tax_rate'); ?> (%)</label>
                            <input type="number" class="form-control" id="tax_rate" name="tax_rate" value="<?php echo $tax_rate; ?>" step="0.01">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="shipping_cost" class="form-label"><?php echo __('shipping_cost'); ?></label>
                            <input type="number" class="form-control" id="shipping_cost" name="shipping_cost" value="<?php echo $shipping_cost; ?>" step="100">
                        </div>
                    </div>
                </div>
                
                <!-- Save Button -->
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i><?php echo __('save_changes'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>