<?php
session_start();
include 'config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle profile picture upload
$upload_message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_profile_pic'])) {
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $target_dir = "assets/img/profiles/";
        // Create directory if it doesn't exist
        if (!file_exists($target_dir)) {
            if (!mkdir($target_dir, 0755, true)) {
                $upload_message = "Failed to create directory.";
            }
        } else {
            // Check if directory is writable
            if (!is_writable($target_dir)) {
                $upload_message = "Directory is not writable.";
            }
        }
        
        $file_extension = strtolower(pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION));
        $allowed_extensions = array("jpg", "jpeg", "png", "gif");
        
        // Check if file extension is allowed
        if (in_array($file_extension, $allowed_extensions)) {
            // Validate file size (max 2MB)
            if ($_FILES["profile_pic"]["size"] <= 2000000) {
                // Generate unique filename
                $new_filename = "profile_" . $_SESSION['user_id'] . "." . $file_extension;
                $target_file = $target_dir . $new_filename;
                
                // Move uploaded file to target directory
                if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
                    // Update user's profile picture in database
                    $sql = "UPDATE users SET profile_pic = ? WHERE id = ?";
                    if ($stmt = $conn->prepare($sql)) {
                        $stmt->bind_param("si", $target_file, $_SESSION['user_id']);
                        if ($stmt->execute()) {
                            // Refresh user data
                            // Note: We need to fetch user data again to reflect changes
                            $user['profile_pic'] = $target_file;
                            
                            // Update session with new profile picture
                            $_SESSION['user_profile_pic'] = $target_file;
                            $upload_message = "Profile picture updated successfully.";
                        } else {
                            $upload_message = "Failed to update database.";
                        }
                        $stmt->close();
                    } else {
                        $upload_message = "Failed to prepare database statement.";
                    }
                } else {
                    $upload_message = "Failed to move uploaded file.";
                }
            } else {
                $upload_message = "File size exceeds 2MB limit.";
            }
        } else {
            $upload_message = "File type not allowed. Allowed types: jpg, jpeg, png, gif.";
        }
    } else {
        $upload_message = "No file uploaded or upload error occurred.";
    }
    
    // Refresh user data after upload
    if (!empty($upload_message) && strpos($upload_message, 'successfully') !== false) {
        $user_id = $_SESSION['user_id'];
        $sql = "SELECT * FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
    }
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('profile'); ?> - VYSTRIX</title>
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
        
        .profile-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .profile-header {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 2rem;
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
        
        .btn-light {
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-light::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 0, 0, 0.1), transparent);
            transition: 0.5s;
        }
        
        .btn-light:hover::before {
            left: 100%;
        }
        
        .btn-light:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .btn-light:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1);
        }
        
        .dropdown-item {
            transition: all 0.3s ease;
        }
        
        .dropdown-item:hover {
            transform: translateX(5px);
            background-color: rgba(67, 97, 238, 0.1);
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
        
        .info-group {
            margin-bottom: 1.5rem;
        }
        
        .info-label {
            font-weight: 600;
            color: #6c757d;
            margin-bottom: 0.3rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Profile Content -->
    <div class="container my-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none"><?php echo __('home'); ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo __('profile'); ?></li>
            </ol>
        </nav>
        
        <div class="profile-container">
            <div class="profile-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-0"><?php echo __('profile'); ?></h2>
                        <p class="mb-0"><?php echo __('manage your account information'); ?></p>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-light btn-animate dropdown-toggle" type="button" id="profileActions" data-bs-toggle="dropdown">
                            <i class="fas fa-cog me-2"></i><?php echo __('actions'); ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="edit-profile.php"><i class="fas fa-edit me-2"></i><?php echo __('edit_profile'); ?></a></li>
                            <li><a class="dropdown-item" href="change-password.php"><i class="fas fa-lock me-2"></i><?php echo __('change_password'); ?></a></li>
                            <li><a class="dropdown-item" href="notification-settings.php"><i class="fas fa-bell me-2"></i><?php echo __('notification_settings'); ?></a></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="p-4">
                <div class="row">
                    <div class="col-lg-4">
                        <div class="text-center mb-4">
                            <?php if (!empty($user['profile_pic']) && file_exists($user['profile_pic'])): ?>
                                <img src="<?php echo $user['profile_pic']; ?>" alt="Profile Picture" class="rounded-circle" style="width: 120px; height: 120px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 120px; height: 120px;">
                                    <i class="fas fa-user fa-3x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            <h4 class="mt-3"><?php echo $user['name']; ?></h4>
                            <p class="text-muted"><?php echo __('member_since'); ?> <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                            
                            <!-- Profile Picture Upload Form -->
                            <form method="POST" enctype="multipart/form-data" class="mt-3">
                                <?php if (!empty($upload_message)): ?>
                                    <div class="alert alert-info"><?php echo $upload_message; ?></div>
                                <?php endif; ?>
                                <div class="input-group">
                                    <input type="file" class="form-control form-control-sm" id="profile_pic" name="profile_pic" accept="image/*">
                                    <button class="btn btn-primary btn-sm" type="submit" name="upload_profile_pic"><?php echo __('upload'); ?></button>
                                </div>
                                <div class="form-text"><?php echo __('max_file_size'); ?> 2MB</div>
                            </form>
                        </div>
                        
                        <div class="border rounded p-3">
                            <h5 class="mb-3"><?php echo __('Keterangan Akun'); ?></h5>
                            <div class="d-flex justify-content-between mb-2">
                                <span><?php echo __('orders'); ?></span>
                                <span class="fw-bold">0</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span><?php echo __('wishlist'); ?></span>
                                <span class="fw-bold">0</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><?php echo __('reviews'); ?></span>
                                <span class="fw-bold">0</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-8">
                        <h4 class="mb-4"><?php echo __('personal_information'); ?></h4>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-group">
                                    <div class="info-label"><?php echo __('full_name'); ?></div>
                                    <div><?php echo $user['name']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-group">
                                    <div class="info-label"><?php echo __('username'); ?></div>
                                    <div><?php echo $user['username']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-group">
                                    <div class="info-label"><?php echo __('email_address'); ?></div>
                                    <div><?php echo $user['email']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-group">
                                    <div class="info-label"><?php echo __('Nomor Telpon'); ?></div>
                                    <div><?php echo $user['phone']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="info-group">
                                    <div class="info-label"><?php echo __('complete_address'); ?></div>
                                    <div><?php echo $user['address']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-group">
                                    <div class="info-label"><?php echo __('Provinsi'); ?></div>
                                    <div><?php echo $user['province']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-group">
                                    <div class="info-label"><?php echo __('Kota'); ?></div>
                                    <div><?php echo $user['city']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-group">
                                    <div class="info-label"><?php echo __('Kecamatan'); ?></div>
                                    <div><?php echo $user['district']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-group">
                                    <div class="info-label"><?php echo __('Kode Pos'); ?></div>
                                    <div><?php echo $user['postal_code']; ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <a href="edit-profile.php" class="btn btn-primary btn-animate">
                                <i class="fas fa-edit me-2"></i><?php echo __('edit_profile'); ?>
                            </a>
                            <a href="change-password.php" class="btn btn-outline-primary ms-2 btn-animate">
                                <i class="fas fa-lock me-2"></i><?php echo __('change_password'); ?>
                            </a>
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
</body>
</html>