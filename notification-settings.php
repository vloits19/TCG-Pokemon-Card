<?php
session_start();
include 'config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // In a real application, you would save these settings to the database
    // For now, we'll just set session variables
    $_SESSION['email_notifications'] = isset($_POST['email_notifications']);
    $_SESSION['sms_notifications'] = isset($_POST['sms_notifications']);
    $_SESSION['app_notifications'] = isset($_POST['app_notifications']);
    $_SESSION['profile_visibility'] = $_POST['profile_visibility'] ?? 'public';
    
    $success_message = __('settings_saved_successfully');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('notification_settings'); ?> - VYSTRIX</title>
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
        
        .settings-container {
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
        
        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .form-check-input:focus {
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Settings Content -->
    <div class="container my-5">
        <div class="row">
            <div class="col-lg-3">
                <div class="list-group">
                    <a href="profile.php" class="list-group-item list-group-item-action"><?php echo __('personal_information'); ?></a>
                    <a href="change-password.php" class="list-group-item list-group-item-action"><?php echo __('change_password'); ?></a>
                    <a href="settings.php" class="list-group-item list-group-item-action active"><?php echo __('notification_settings'); ?></a>
                </div>
            </div>
            
            <div class="col-lg-9">
                <div class="settings-container p-4">
                    <h1 class="section-title"><?php echo __('notification_settings'); ?></h1>
                    
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-4">
                            <h4><?php echo __('notificationpreferences'); ?></h4>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="email_notifications" id="email_notifications" <?php echo (isset($_SESSION['email_notifications']) && $_SESSION['email_notifications']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="email_notifications">
                                    <?php echo __('emailnotifications'); ?>
                                </label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="sms_notifications" id="sms_notifications" <?php echo (isset($_SESSION['sms_notifications']) && $_SESSION['sms_notifications']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="sms_notifications">
                                    <?php echo __('smsnotifications'); ?>
                                </label>
                            </div>
                            
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="app_notifications" id="app_notifications" <?php echo (isset($_SESSION['app_notifications']) && $_SESSION['app_notifications']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="app_notifications">
                                    <?php echo __('appnotifications'); ?>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <h4><?php echo __('privacysettings'); ?></h4>
                            
                            <label class="form-label"><?php echo __('profilevisibility'); ?></label>
                            <div class="d-flex flex-wrap gap-3 mt-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="profile_visibility" id="public" value="public" <?php echo (!isset($_SESSION['profile_visibility']) || $_SESSION['profile_visibility'] === 'public') ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="public">
                                        <?php echo __('public'); ?>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="profile_visibility" id="friends" value="friends_only" <?php echo (isset($_SESSION['profile_visibility']) && $_SESSION['profile_visibility'] === 'friends_only') ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="friends">
                                        <?php echo __('friendsonly'); ?>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="profile_visibility" id="private" value="private" <?php echo (isset($_SESSION['profile_visibility']) && $_SESSION['profile_visibility'] === 'private') ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="private">
                                        <?php echo __('private'); ?>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid d-md-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-fill"><?php echo __('savechanges'); ?></button>
                            <a href="profile.php" class="btn btn-outline-primary flex-fill"><?php echo __('cancel'); ?></a>
                        </div>
                    </form>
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