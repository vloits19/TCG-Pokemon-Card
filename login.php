<?php
session_start();
include 'config.php';

// Redirect to home if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and validate input
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    // Validate input
    if (empty($username)) {
        $error = __('username_or_email_required');
    } elseif (empty($password)) {
        $error = __('password_required');
    } else {
        // Sanitize username for database query
        $username = filter_var($username, FILTER_SANITIZE_STRING);
        
        // Check if user exists
        $sql = "SELECT * FROM users WHERE username = ? OR email = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                
                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_role'] = isset($user['role']) ? $user['role'] : 'user'; // Default to 'user' if role not set
                    $_SESSION['user_profile_pic'] = isset($user['profile_pic']) ? $user['profile_pic'] : ''; // Store profile picture path
                    
                    // Update cart count
                    $count_sql = "SELECT SUM(quantity) as total FROM cart WHERE user_id = ?";
                    if ($count_stmt = $conn->prepare($count_sql)) {
                        $count_stmt->bind_param("i", $user['id']);
                        $count_stmt->execute();
                        $count_result = $count_stmt->get_result();
                        $count_row = $count_result->fetch_assoc();
                        $_SESSION['cart_count'] = $count_row['total'] ?? 0;
                    }
                    
                    // Redirect to home
                    header('Location: index.php');
                    exit();
                } else {
                    $error = __('invalid_username_or_password');
                }
            } else {
                $error = __('invalid_username_or_password');
            }
            $stmt->close();
        } else {
            $error = __('database_error');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('login'); ?> - VYSTRIX</title>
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
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px 0;
        }
        
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        .login-header {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        
        .form-section {
            padding: 40px 30px;
        }
        
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #ddd;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        .btn-primary {
            background-color: var(--primary);
            border: none;
            border-radius: 10px;
            padding: 12px;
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
        
        .register-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 10px 0 0 10px;
        }
        
        .social-login {
            display: flex;
            gap: 15px;
            margin: 25px 0;
        }
        
        .social-btn {
            flex: 1;
            padding: 10px;
            border-radius: 10px;
            border: 1px solid #ddd;
            background: white;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .social-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(67, 97, 238, 0.1), transparent);
            transition: 0.5s;
        }
        
        .social-btn:hover::before {
            left: 100%;
        }
        
        .social-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .social-btn:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="login-container">
                    <div class="row g-0">
                        <div class="col-md-5 d-none d-md-block">
                            <div class="login-header h-100 d-flex flex-column justify-content-center">
                                <div class="text-center mb-4">
                                    <img src="assets/logo/logo.png" alt="VYSTRIX" style="height: 60px;">
                                </div>
                                <h2 class="mb-3"><?php echo __('welcome_back'); ?></h2>
                                <p><?php echo __('login_to_access_account'); ?></p>
                                <div class="mt-4">
                                    <i class="fas fa-user-lock fa-3x mb-3"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="form-section">
                                <h3 class="text-center mb-4"><?php echo __('login_to_your_account'); ?></h3>
                                
                                <?php if (isset($_GET['message']) && $_GET['message'] === 'social_login_not_implemented'): ?>
                                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo __('social_login_not_implemented'); ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                <?php if ($error): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="username" class="form-label"><?php echo __('username_or_email'); ?></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                                            <input type="text" class="form-control" id="username" name="username" required>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="password" class="form-label"><?php echo __('password'); ?></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                            <input type="password" class="form-control" id="password" name="password" required>
                                        </div>
                                        <div class="text-end mt-1">
                                            <a href="forgot-password.php" class="text-decoration-none small"><?php echo __('forgot_password'); ?></a>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                        <label class="form-check-label" for="remember"><?php echo __('remember_me'); ?></label>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary btn-lg"><?php echo __('login'); ?></button>
                                    </div>
                                </form>
                                
                                <div class="social-login">
                                    <a href="social-login.php?provider=google" class="social-btn btn btn-light w-100">
                                        <i class="fab fa-google text-danger me-2"></i> <?php echo __('login_with_google'); ?>
                                    </a>
                                    <a href="social-login.php?provider=facebook" class="social-btn btn btn-light w-100">
                                        <i class="fab fa-facebook-f text-primary me-2"></i> <?php echo __('login_with_facebook'); ?>
                                    </a>
                                    <a href="social-login.php?provider=apple" class="social-btn btn btn-light w-100">
                                        <i class="fab fa-apple text-dark me-2"></i> <?php echo __('login_with_apple'); ?>
                                    </a>
                                </div>
                                
                                <div class="register-link">
                                    <p><?php echo __('dont_have_account'); ?> <a href="register.php" class="text-decoration-none"><?php echo __('register_now'); ?></a></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>