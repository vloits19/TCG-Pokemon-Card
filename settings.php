<?php
session_start();
include 'config.php';

// Handle language switching
if (isset($_GET['lang'])) {
    $lang = $_GET['lang'];
    // Validate language
    if (in_array($lang, ['id', 'en'])) {
        $_SESSION['lang'] = $lang;
        // Also set cookie for persistent language preference
        setcookie('lang', $lang, time() + (30 * 24 * 60 * 60), "/"); // 30 days
    }
    
    // Redirect to the same page without the lang parameter to avoid duplicate content
    $redirectUrl = strtok($_SERVER["REQUEST_URI"], '?');
    if (!empty($_SERVER['QUERY_STRING'])) {
        $params = array();
        parse_str($_SERVER['QUERY_STRING'], $params);
        unset($params['lang']);
        if (!empty($params)) {
            $redirectUrl .= '?' . http_build_query($params);
        }
    }
    header("Location: $redirectUrl");
    exit();
}

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Fetch user data
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    // If user not found, logout
    session_destroy();
    header('Location: login.php');
    exit();
}

// Handle form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_profile'])) {
        // Update profile information
        $name = filter_var($_POST['name'], FILTER_SANITIZE_STRING);
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $phone = filter_var($_POST['phone'], FILTER_SANITIZE_STRING);
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = '<div class="alert alert-danger">' . __('valid_email_required') . '</div>';
        } else {
            // Update user data
            $update_sql = "UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sssi", $name, $email, $phone, $user_id);
            
            if ($update_stmt->execute()) {
                $message = '<div class="alert alert-success">' . __('Profile updated successfully') . '</div>';
                // Refresh user data
                $user['name'] = $name;
                $user['email'] = $email;
                $user['phone'] = $phone;
            } else {
                $message = '<div class="alert alert-danger">' . __('Failed to update profile') . '</div>';
            }
        }
    } elseif (isset($_POST['change_password'])) {
        // Change password
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        if (password_verify($current_password, $user['password'])) {
            // Check if new passwords match
            if ($new_password === $confirm_password) {
                // Check password length
                if (strlen($new_password) >= 6) {
                    // Hash new password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    // Update password
                    $update_sql = "UPDATE users SET password = ? WHERE id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("si", $hashed_password, $user_id);
                    
                    if ($update_stmt->execute()) {
                        $message = '<div class="alert alert-success">' . __('Password changed successfully') . '</div>';
                    } else {
                        $message = '<div class="alert alert-danger">' . __('Failed to change password') . '</div>';
                    }
                } else {
                    $message = '<div class="alert alert-danger">' . __('password_min_length') . '</div>';
                }
            } else {
                $message = '<div class="alert alert-danger">' . __('passwords_do_not_match') . '</div>';
            }
        } else {
            $message = '<div class="alert alert-danger">' . __('Current password is incorrect') . '</div>';
        }
    } elseif (isset($_POST['save_settings'])) {
        // Save settings (in a real app, you would save these to the database)
        $message = '<div class="alert alert-success">' . __('Settings saved successfully') . '</div>';
    }
}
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
        
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .settings-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .settings-sidebar {
            background: #f8f9ff;
            border-right: 1px solid #eee;
            min-height: 500px;
        }
        
        .settings-nav-link {
            color: #6c757d;
            padding: 12px 20px;
            border-radius: 8px;
            margin: 5px 0;
            display: block;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .settings-nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(67, 97, 238, 0.1), transparent);
            transition: 0.5s;
        }
        
        .settings-nav-link:hover::before {
            left: 100%;
        }
        
        .settings-nav-link:hover, .settings-nav-link.active {
            background: var(--primary);
            color: white;
            transform: translateX(5px);
        }
        
        .settings-nav-link:hover {
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.2);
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
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 15px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        /* Responsive improvements */
        @media (max-width: 768px) {
            .settings-sidebar {
                border-right: none;
                border-bottom: 1px solid #eee;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Settings Content -->
    <div class="container my-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><?php echo __('home'); ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo __('settings'); ?></li>
            </ol>
        </nav>
        
        <h2 class="section-title"><?php echo __('account_settings'); ?></h2>
        
        <?php if ($message): ?>
            <?php echo $message; ?>
        <?php endif; ?>
        
        <div class="settings-container">
            <div class="row g-0">
                <div class="col-lg-3">
                    <div class="settings-sidebar p-4">
                        <div class="list-group">
                            <a href="#profile" class="settings-nav-link active">
                                <i class="fas fa-user me-2"></i><?php echo __('personal_information'); ?>
                            </a>
                            <a href="#password" class="settings-nav-link">
                                <i class="fas fa-lock me-2"></i><?php echo __('change_password'); ?>
                            </a>
                            <a href="#notifications" class="settings-nav-link">
                                <i class="fas fa-bell me-2"></i><?php echo __('notification_settings'); ?>
                            </a>
                            <a href="#privacy" class="settings-nav-link">
                                <i class="fas fa-shield-alt me-2"></i><?php echo __('privacy_settings'); ?>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-9">
                    <div class="p-4">
                        <!-- Profile Settings -->
                        <div id="profile" class="settings-section">
                            <h4 class="mb-4"><?php echo __('personal_information'); ?></h4>
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="name" class="form-label"><?php echo __('full_name'); ?></label>
                                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="username" class="form-label"><?php echo __('username'); ?></label>
                                        <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label"><?php echo __('email_address'); ?></label>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="phone" class="form-label"><?php echo __('phone_number'); ?></label>
                                        <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="address" class="form-label"><?php echo __('full_address'); ?></label>
                                    <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="province" class="form-label"><?php echo __('province'); ?></label>
                                        <input type="text" class="form-control" id="province" name="province" value="<?php echo htmlspecialchars($user['province']); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="city" class="form-label"><?php echo __('city'); ?></label>
                                        <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($user['city']); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="district" class="form-label"><?php echo __('district'); ?></label>
                                        <input type="text" class="form-control" id="district" name="district" value="<?php echo htmlspecialchars($user['district']); ?>">
                                    </div>
                                </div>
                                
                                <button type="submit" name="save_profile" class="btn btn-primary"><?php echo __('save_changes'); ?></button>
                            </form>
                        </div>
                        
                        <!-- Password Settings -->
                        <div id="password" class="settings-section d-none">
                            <h4 class="mb-4"><?php echo __('change_password'); ?></h4>
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="current_password" class="form-label"><?php echo __('current_password'); ?></label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                </div>
                                <div class="mb-3">
                                    <label for="new_password" class="form-label"><?php echo __('new_password'); ?></label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                    <div class="form-text"><?php echo __('password_min_length'); ?></div>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label"><?php echo __('confirm_password'); ?></label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                <button type="submit" name="change_password" class="btn btn-primary"><?php echo __('change_password'); ?></button>
                            </form>
                        </div>
                        
                        <!-- Notification Settings -->
                        <div id="notifications" class="settings-section d-none">
                            <h4 class="mb-4"><?php echo __('notification_settings'); ?></h4>
                            <form method="POST">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="emailNotifications" checked>
                                    <label class="form-check-label" for="emailNotifications"><?php echo __('email_notifications'); ?></label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="smsNotifications">
                                    <label class="form-check-label" for="smsNotifications"><?php echo __('sms_notifications'); ?></label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="appNotifications" checked>
                                    <label class="form-check-label" for="appNotifications"><?php echo __('app_notifications'); ?></label>
                                </div>
                                <button type="submit" name="save_settings" class="btn btn-primary"><?php echo __('save_changes'); ?></button>
                            </form>
                        </div>
                        
                        <!-- Privacy Settings -->
                        <div id="privacy" class="settings-section d-none">
                            <h4 class="mb-4"><?php echo __('privacy_settings'); ?></h4>
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="profileVisibility" class="form-label"><?php echo __('profile_visibility'); ?></label>
                                    <select class="form-select" id="profileVisibility" name="profile_visibility">
                                        <option value="public"><?php echo __('public'); ?></option>
                                        <option value="friends"><?php echo __('friends_only'); ?></option>
                                        <option value="private" selected><?php echo __('private'); ?></option>
                                    </select>
                                </div>
                                <button type="submit" name="save_settings" class="btn btn-primary"><?php echo __('save_changes'); ?></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Settings navigation
        document.querySelectorAll('.settings-nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove active class from all links
                document.querySelectorAll('.settings-nav-link').forEach(l => {
                    l.classList.remove('active');
                });
                
                // Add active class to clicked link
                this.classList.add('active');
                
                // Hide all sections
                document.querySelectorAll('.settings-section').forEach(section => {
                    section.classList.add('d-none');
                });
                
                // Show target section
                const target = this.getAttribute('href');
                document.querySelector(target).classList.remove('d-none');
            });
        });
        
        // Form validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                // Add any form validation logic here if needed
            });
        });
    </script>
</body>
</html>