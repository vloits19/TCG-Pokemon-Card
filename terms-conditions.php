<?php
session_start();
include 'config.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('terms_conditions'); ?> - VYSTRIX</title>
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
        
        .terms-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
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
        
        .terms-section {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #eee;
        }
        
        .terms-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Terms & Conditions Content -->
    <div class="container my-5">
        <h1 class="section-title"><?php echo __('terms_conditions'); ?></h1>
        
        <div class="terms-container p-4">
            <div class="terms-section">
                <h3>1. <?php echo __('generalterms'); ?></h3>
                <p><?php echo __('generaltermsdesc'); ?></p>
            </div>
            
            <div class="terms-section">
                <h3>2. <?php echo __('productinformation'); ?></h3>
                <p><?php echo __('productinformationdesc'); ?></p>
            </div>
            
            <div class="terms-section">
                <h3>3. <?php echo __('paymentterms'); ?></h3>
                <p><?php echo __('paymenttermsdesc'); ?></p>
            </div>
            
            <div class="terms-section">
                <h3>4. <?php echo __('deliveryandshipping'); ?></h3>
                <p><?php echo __('deliveryshippingdesc'); ?></p>
            </div>
            
            <div class="terms-section">
                <h3>5. <?php echo __('returnsandrefunds'); ?></h3>
                <p><?php echo __('returnsrefundsdesc'); ?></p>
            </div>
            
            <div class="terms-section">
                <h3>6. <?php echo __('privacypolicy'); ?></h3>
                <p><?php echo __('privacypolicydesc'); ?></p>
            </div>
            
            <div class="terms-section">
                <h3>7. <?php echo __('contactinformation'); ?></h3>
                <p><?php echo __('contactinformationdesc'); ?></p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>