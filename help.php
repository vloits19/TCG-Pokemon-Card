<?php
session_start();
include 'config.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('help'); ?> - VYSTRIX</title>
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
        
        .help-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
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
        
        .faq-item {
            border-bottom: 1px solid #eee;
            padding: 1.5rem 0;
        }
        
        .faq-item:last-child {
            border-bottom: none;
        }
        
        .support-category {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .support-category:hover {
            border-color: var(--primary);
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Help Content -->
    <div class="container my-5">
        <h1 class="section-title"><?php echo __('help'); ?></h1>
        
        <div class="row">
            <div class="col-lg-8">
                <div class="help-container p-4">
                    <h3><?php echo __('frequentlyaskedquestions'); ?></h3>
                    
                    <div class="faq-item">
                        <h5><?php echo __('howtoplaceorder'); ?></h5>
                        <p><?php echo __('faqplaceorderanswer'); ?></p>
                    </div>
                    
                    <div class="faq-item">
                        <h5><?php echo __('howtotrackorder'); ?></h5>
                        <p><?php echo __('faqtrackorderanswer'); ?></p>
                    </div>
                    
                    <div class="faq-item">
                        <h5><?php echo __('returnpolicy'); ?></h5>
                        <p><?php echo __('faqreturnpolicyanswer'); ?></p>
                    </div>
                    
                    <div class="faq-item">
                        <h5><?php echo __('paymentmethods'); ?></h5>
                        <p><?php echo __('faqpaymentmethodsanswer'); ?></p>
                    </div>
                    
                    <div class="faq-item">
                        <h5><?php echo __('deliveryinformation'); ?></h5>
                        <p><?php echo __('faqdeliveryinfoanswer'); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="help-container p-4">
                    <h3><?php echo __('support'); ?></h3>
                    
                    <div class="support-category mb-3">
                        <h5><i class="fas fa-envelope text-primary me-2"></i><?php echo __('contactsupport'); ?></h5>
                        <p class="text-muted small"><?php echo __('contactsupportdesc'); ?></p>
                        <a href="mailto:support@vystrix.com" class="btn btn-outline-primary btn-sm"><?php echo __('sendemail'); ?></a>
                    </div>
                    
                    <div class="support-category mb-3">
                        <h5><i class="fas fa-comments text-primary me-2"></i><?php echo __('livechat'); ?></h5>
                        <p class="text-muted small"><?php echo __('livechatdesc'); ?></p>
                        <button class="btn btn-outline-primary btn-sm"><?php echo __('startchat'); ?></button>
                    </div>
                    
                    <div class="support-category mb-3">
                        <h5><i class="fas fa-phone text-primary me-2"></i><?php echo __('phonesupport'); ?></h5>
                        <p class="text-muted small"><?php echo __('phonesupportdesc'); ?></p>
                        <a href="tel:+15551234567" class="btn btn-outline-primary btn-sm"><?php echo __('callnow'); ?></a>
                    </div>
                    
                    <div class="support-category">
                        <h5><i class="fas fa-question-circle text-primary me-2"></i><?php echo __('knowledgebase'); ?></h5>
                        <p class="text-muted small"><?php echo __('knowledgebasedesc'); ?></p>
                        <a href="#" class="btn btn-outline-primary btn-sm"><?php echo __('viewarticles'); ?></a>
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