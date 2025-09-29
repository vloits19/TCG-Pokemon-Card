<?php
session_start();
include 'config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: login.php');
    exit();
}

// Handle user deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user'])) {
    $user_id = intval($_POST['user_id']);
    
    // Don't allow deleting Vera (ID 1) or the main admin user (ID 2)
    if ($user_id != 1 && $user_id != 2) {
        // Delete user's cart items first
        $sql1 = "DELETE FROM cart WHERE user_id = ?";
        $stmt1 = $conn->prepare($sql1);
        $stmt1->bind_param("i", $user_id);
        $stmt1->execute();
        
        // Delete user's orders and order items
        // First get all orders for this user
        $orders_sql = "SELECT id FROM orders WHERE user_id = ?";
        $orders_stmt = $conn->prepare($orders_sql);
        $orders_stmt->bind_param("i", $user_id);
        $orders_stmt->execute();
        $orders_result = $orders_stmt->get_result();
        
        while($order = $orders_result->fetch_assoc()) {
            // Delete order items
            $items_sql = "DELETE FROM order_items WHERE order_id = ?";
            $items_stmt = $conn->prepare($items_sql);
            $items_stmt->bind_param("i", $order['id']);
            $items_stmt->execute();
        }
        
        // Delete orders
        $sql2 = "DELETE FROM orders WHERE user_id = ?";
        $stmt2 = $conn->prepare($sql2);
        $stmt2->bind_param("i", $user_id);
        $stmt2->execute();
        
        // Delete user
        $sql3 = "DELETE FROM users WHERE id = ?";
        $stmt3 = $conn->prepare($sql3);
        $stmt3->bind_param("i", $user_id);
        if ($stmt3->execute()) {
            $success_message = "Pengguna berhasil dihapus.";
        } else {
            $error_message = "Gagal menghapus pengguna.";
        }
    } else {
        $error_message = "Tidak dapat menghapus pengguna utama.";
    }
}

// Handle user role change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_role'])) {
    $user_id = intval($_POST['user_id']);
    $role = $_POST['role'];
    
    // Don't allow changing Vera's role (ID 1) or the main admin user's role (ID 2)
    if ($user_id != 1 && $user_id != 2) {
        $valid_roles = ['user', 'admin'];
        if (in_array($role, $valid_roles)) {
            $sql = "UPDATE users SET role = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $role, $user_id);
            if ($stmt->execute()) {
                $success_message = "Role pengguna berhasil diubah.";
            } else {
                $error_message = "Gagal mengubah role pengguna.";
            }
        } else {
            $error_message = "Role tidak valid.";
        }
    } else {
        $error_message = "Tidak dapat mengubah role pengguna utama.";
    }
}

// Handle adding new user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    // Validate input
    if (empty($name) || empty($username) || empty($email) || empty($password)) {
        $error_message = "Semua field wajib diisi.";
    } else {
        // Check if username or email already exists
        $check_sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error_message = "Username atau email sudah ada.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $insert_sql = "INSERT INTO users (name, username, email, phone, password, role) VALUES (?, ?, ?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("ssssss", $name, $username, $email, $phone, $hashed_password, $role);
            
            if ($insert_stmt->execute()) {
                $success_message = "Pengguna baru berhasil ditambahkan.";
            } else {
                $error_message = "Gagal menambahkan pengguna baru.";
            }
        }
    }
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action'])) {
    $action = $_POST['bulk_action'];
    $user_ids = isset($_POST['user_ids']) ? $_POST['user_ids'] : [];
    
    // Validate user_ids array
    if (!is_array($user_ids) || count($user_ids) == 0) {
        $error_message = __('no_users_selected');
    } else {
        // Sanitize user IDs by converting to integers
        $safe_user_ids = [];
        foreach ($user_ids as $id) {
            $safe_user_ids[] = (int)$id;
        }
        
        // Ensure we don't try to modify Vera (ID 1) or main admin (ID 2)
        $safe_user_ids = array_filter($safe_user_ids, function($id) {
            return $id != 1 && $id != 2;
        });
        
        if (count($safe_user_ids) == 0) {
            $error_message = "Tidak dapat melakukan tindakan pada pengguna utama.";
        } else {
            if ($action === 'delete') {
                // Validate user IDs don't include protected accounts
                $placeholders = str_repeat('?,', count($safe_user_ids) - 1) . '?';
                $delete_sql = "DELETE FROM users WHERE id IN ($placeholders) AND id NOT IN (1, 2)";
                
                $stmt = $conn->prepare($delete_sql);
                $stmt->bind_param(str_repeat('i', count($safe_user_ids)), ...$safe_user_ids);
                
                if ($stmt->execute()) {
                    $success_message = __('users_deleted_successfully');
                } else {
                    $error_message = "Gagal menghapus pengguna.";
                }
            } else if ($action === 'make-admin') {
                $placeholders = str_repeat('?,', count($safe_user_ids) - 1) . '?';
                $update_sql = "UPDATE users SET role = 'admin' WHERE id IN ($placeholders) AND id NOT IN (1, 2)";
                
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param(str_repeat('i', count($safe_user_ids)), ...$safe_user_ids);
                
                if ($stmt->execute()) {
                    $success_message = __('users_made_admin_successfully');
                } else {
                    $error_message = "Gagal mengubah role pengguna.";
                }
            } else if ($action === 'make-user') {
                $placeholders = str_repeat('?,', count($safe_user_ids) - 1) . '?';
                $update_sql = "UPDATE users SET role = 'user' WHERE id IN ($placeholders) AND id NOT IN (1, 2)";
                
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param(str_repeat('i', count($safe_user_ids)), ...$safe_user_ids);
                
                if ($stmt->execute()) {
                    $success_message = __('users_made_user_successfully');
                } else {
                    $error_message = "Gagal mengubah role pengguna.";
                }
            } else {
                $error_message = "Aksi tidak valid.";
            }
        }
    }
}

// Fetch all users
$sql = "SELECT * FROM users ORDER BY created_at DESC";
$result = $conn->query($sql);
$users = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Count total users
$total_users = count($users);
?>

<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('admin_users'); ?> - VYSTRIX</title>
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
        
        .form-switch .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .form-switch .form-check-label {
            margin-left: 0.5rem;
            font-weight: 500;
        }
        
        /* Badge styling */
        .badge {
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
        }
        
        /* Button styling */
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            border-radius: 0.2rem;
        }
        
        .dropdown-toggle.btn-sm {
            padding: 0.25rem 0.5rem;
        }
        
        .input-group > .form-control-sm,
        .input-group > .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        /* Action buttons styling */
        .table td .btn {
            width: 28px;
            height: 28px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 3px;
            font-size: 0.75rem;
        }
        
        .table td .btn:last-child {
            margin-right: 0;
        }
        
        /* Role toggle styling */
        .role-toggle-container {
            min-width: 100px;
        }
        
        .form-switch .form-check-input {
            height: 1.25rem;
            width: 2rem;
            border-radius: 1.25rem;
        }
        
        .form-switch .form-check-label {
            margin-left: 0.3rem;
            font-size: 0.8rem;
            font-weight: 500;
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
                    <a class="nav-link active" href="admin-users.php">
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
                    <h2 class="section-title"><?php echo __('admin_users'); ?></h2>
                    <p class="text-muted"><?php echo __('manage_all_users'); ?></p>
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
            
            <!-- User Statistics -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="card stat-card border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted"><?php echo __('total_users'); ?></h5>
                                    <h2 class="fw-bold"><?php echo $total_users; ?></h2>
                                </div>
                                <div class="stat-icon bg-primary text-white">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted"><?php echo __('total_admins'); ?></h5>
                                    <h2 class="fw-bold">
                                        <?php 
                                        $admin_count = 0;
                                        foreach ($users as $user) {
                                            if ($user['role'] == 'admin') {
                                                $admin_count++;
                                            }
                                        }
                                        echo $admin_count;
                                        ?>
                                    </h2>
                                </div>
                                <div class="stat-icon bg-danger text-white">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted"><?php echo __('total_regular_users'); ?></h5>
                                    <h2 class="fw-bold"><?php echo $total_users - $admin_count; ?></h2>
                                </div>
                                <div class="stat-icon bg-success text-white">
                                    <i class="fas fa-user"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted"><?php echo __('new_users_this_month'); ?></h5>
                                    <h2 class="fw-bold">
                                        <?php 
                                        $new_users = 0;
                                        foreach ($users as $user) {
                                            $created_date = new DateTime($user['created_at']);
                                            $current_date = new DateTime();
                                            $interval = $current_date->diff($created_date);
                                            if ($interval->m == 0 && $interval->y == 0) {
                                                $new_users++;
                                            }
                                        }
                                        echo $new_users;
                                        ?>
                                    </h2>
                                </div>
                                <div class="stat-icon bg-info text-white">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Users Table -->
            <div class="row">
                <div class="col-12">
                    <div class="table-container">
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h4 class="mb-0"><?php echo __('all_users'); ?> (<?php echo $total_users; ?>)</h4>
                                <div class="d-flex align-items-center">
                                    <div class="dropdown me-2">
                                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" id="bulkActionsDropdown" data-bs-toggle="dropdown" disabled>
                                            <i class="fas fa-tasks me-1"></i><?php echo __('bulk_actions'); ?>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item bulk-action" href="#" data-action="delete"><?php echo __('delete_selected'); ?></a></li>
                                            <li><a class="dropdown-item bulk-action" href="#" data-action="make-admin"><?php echo __('make_admin'); ?></a></li>
                                            <li><a class="dropdown-item bulk-action" href="#" data-action="make-user"><?php echo __('make_user'); ?></a></li>
                                        </ul>
                                    </div>
                                    <div class="input-group me-2" style="width: 200px;">
                                        <input type="text" class="form-control form-control-sm" id="userSearch" placeholder="<?php echo __('search_users'); ?>">
                                        <button class="btn btn-outline-secondary btn-sm" type="button" id="searchButton">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                    <div class="dropdown me-2">
                                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" id="filterDropdown" data-bs-toggle="dropdown">
                                            <i class="fas fa-filter me-1"></i><?php echo __('filter'); ?>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item filter-option" href="#" data-filter="all"><?php echo __('all_users'); ?></a></li>
                                            <li><a class="dropdown-item filter-option" href="#" data-filter="admin"><?php echo __('admins'); ?></a></li>
                                            <li><a class="dropdown-item filter-option" href="#" data-filter="user"><?php echo __('regular_users'); ?></a></li>
                                        </ul>
                                    </div>
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                        <i class="fas fa-plus me-1"></i><?php echo __('add_new_user'); ?>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="selectAll">
                                                    <label class="form-check-label" for="selectAll"></label>
                                                </div>
                                            </th>
                                            <th><?php echo __('id'); ?></th>
                                            <th><?php echo __('user'); ?></th>
                                            <th><?php echo __('email'); ?></th>
                                            <th><?php echo __('phone'); ?></th>
                                            <th><?php echo __('role'); ?></th>
                                            <th><?php echo __('registered'); ?></th>
                                            <th><?php echo __('actions'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($users) > 0): ?>
                                            <?php foreach ($users as $user): ?>
                                                <tr>
                                                    <td>
                                                        <?php if ($user['id'] != 1 && $user['id'] != 2): ?>
                                                            <div class="form-check">
                                                                <input class="form-check-input user-checkbox" type="checkbox" value="<?php echo $user['id']; ?>" id="user_<?php echo $user['id']; ?>">
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo $user['id']; ?></td>
                                                    <td>
                                                        <div class="d-flex flex-column align-items-start">
                                                            <div class="d-flex align-items-center mb-2">
                                                                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                                                                    <i class="fas fa-user text-muted"></i>
                                                                </div>
                                                                <div>
                                                                    <div><?php echo $user['name']; ?></div>
                                                                    <div class="text-muted small">@<?php echo $user['username']; ?></div>
                                                                </div>
                                                            </div>
                                                            <?php if ($user['id'] == 1): ?>
                                                                <span class="badge bg-info"><?php echo __('user'); ?> (<?php echo __('main_user'); ?>)</span>
                                                            <?php elseif ($user['id'] == 2): ?>
                                                                <span class="badge bg-danger"><?php echo __('admin'); ?> (<?php echo __('main_admin'); ?>)</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'secondary'; ?>">
                                                                    <?php echo $user['role'] == 'admin' ? __('admin') : __('user'); ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td><?php echo $user['email']; ?></td>
                                                    <td><?php echo $user['phone'] ?: '-'; ?></td>
                                                    <td>
                                                        <?php if ($user['id'] != 2): // Allow role switching for all users except main admin ?>
                                                            <div class="role-toggle-container">
                                                                <div class="form-check form-switch">
                                                                    <input class="form-check-input role-toggle" type="checkbox" role="switch" id="roleSwitch<?php echo $user['id']; ?>" data-user-id="<?php echo $user['id']; ?>" <?php echo $user['role'] == 'admin' ? 'checked' : ''; ?>>
                                                                    <label class="form-check-label" for="roleSwitch<?php echo $user['id']; ?>">
                                                                        <?php echo $user['role'] == 'admin' ? __('admin') : __('user'); ?>
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="text-muted"><?php echo __('protected'); ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                                    <td>
                                                        <div class="d-flex">
                                                            <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#viewUserModal<?php echo $user['id']; ?>">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <?php if ($user['id'] != 1 && $user['id'] != 2): // Don't allow editing main users ?>
                                                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteUserModal<?php echo $user['id']; ?>">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center"><?php echo __('no_users_found'); ?></td>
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
    
    <!-- View User Modals -->
    <?php foreach ($users as $user): ?>
        <div class="modal fade" id="viewUserModal<?php echo $user['id']; ?>" tabindex="-1" aria-labelledby="viewUserModalLabel<?php echo $user['id']; ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="viewUserModalLabel<?php echo $user['id']; ?>"><?php echo __('user_details'); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center mb-4">
                            <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-user fa-2x text-muted"></i>
                            </div>
                            <h5><?php echo $user['name']; ?></h5>
                            <p class="text-muted mb-1">@<?php echo $user['username']; ?></p>
                            <?php if ($user['id'] == 1): ?>
                                <span class="badge bg-info"><?php echo __('user'); ?> (<?php echo __('main_user'); ?>)</span>
                            <?php elseif ($user['id'] == 2): ?>
                                <span class="badge bg-danger"><?php echo __('admin'); ?> (<?php echo __('main_admin'); ?>)</span>
                            <?php else: ?>
                                <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'secondary'; ?>">
                                    <?php echo $user['role'] == 'admin' ? __('admin') : __('user'); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <p class="mb-1"><strong><?php echo __('email'); ?>:</strong></p>
                                <p class="text-muted mb-0"><?php echo $user['email']; ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <p class="mb-1"><strong><?php echo __('phone'); ?>:</strong></p>
                                <p class="text-muted mb-0"><?php echo $user['phone'] ?: '-'; ?></p>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <p class="mb-1"><strong><?php echo __('registered'); ?>:</strong></p>
                                <p class="text-muted mb-0"><?php echo date('d M Y H:i', strtotime($user['created_at'])); ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <p class="mb-1"><strong><?php echo __('last_login'); ?>:</strong></p>
                                <p class="text-muted mb-0"><?php echo date('d M Y H:i', strtotime($user['created_at'])); ?></p>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <p class="mb-1"><strong><?php echo __('address'); ?>:</strong></p>
                            <p class="text-muted mb-0"><?php echo $user['address'] ?: '-'; ?></p>
                            <?php if ($user['province'] || $user['city'] || $user['district'] || $user['postal_code']): ?>
                                <p class="text-muted mb-0"><?php echo $user['province']; ?>, <?php echo $user['city']; ?>, <?php echo $user['district']; ?>, <?php echo $user['postal_code']; ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('close'); ?></button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Delete User Modal -->
        <?php if ($user['id'] != 1): // Don't allow deleting admin user ?>
            <div class="modal fade" id="deleteUserModal<?php echo $user['id']; ?>" tabindex="-1" aria-labelledby="deleteUserModalLabel<?php echo $user['id']; ?>" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST">
                            <div class="modal-header">
                                <h5 class="modal-title" id="deleteUserModalLabel<?php echo $user['id']; ?>"><?php echo __('delete_user'); ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <input type="hidden" name="delete_user" value="1">
                                
                                <p><?php echo __('confirm_delete_user'); ?> <strong><?php echo $user['name']; ?></strong> (@<?php echo $user['username']; ?>)?</p>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo __('delete_user_warning'); ?>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo __('cancel'); ?></button>
                                <button type="submit" class="btn btn-danger"><?php echo __('delete'); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <!-- Add User Modal -->
    <div class="modal fade <?php echo isset($_GET['add']) ? 'show' : ''; ?>" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="<?php echo isset($_GET['add']) ? 'false' : 'true'; ?>" <?php echo isset($_GET['add']) ? 'style="display: block;"' : ''; ?>>
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addUserModalLabel"><?php echo __('add_new_user'); ?></h5>
                        <a href="admin-users.php" class="btn-close" aria-label="Close"></a>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="add_user" value="1">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label"><?php echo __('full_name'); ?></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="username" class="form-label"><?php echo __('username'); ?></label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label"><?php echo __('email'); ?></label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label"><?php echo __('phone'); ?></label>
                            <input type="text" class="form-control" id="phone" name="phone">
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label"><?php echo __('password'); ?></label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="role" class="form-label"><?php echo __('role'); ?></label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="user"><?php echo __('user'); ?></option>
                                <option value="admin"><?php echo __('admin'); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="admin-users.php" class="btn btn-secondary"><?php echo __('cancel'); ?></a>
                        <button type="submit" class="btn btn-primary"><?php echo __('save'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php if (isset($_GET['add'])): ?>
    <div class="modal-backdrop fade show"></div>
    <script>
        // Focus on the modal when it's shown
        document.addEventListener('DOMContentLoaded', function() {
            // Show modal if ?add parameter is present
            var modal = document.getElementById('addUserModal');
            if (modal) {
                modal.classList.add('show');
                modal.style.display = 'block';
                document.body.classList.add('modal-open');
            }
        });
    </script>
    <?php endif; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Search and Filter Functionality -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Select all checkboxes
            const selectAllCheckbox = document.getElementById('selectAll');
            const userCheckboxes = document.querySelectorAll('.user-checkbox');
            const bulkActionsDropdown = document.getElementById('bulkActionsDropdown');
            
            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', function() {
                    userCheckboxes.forEach(checkbox => {
                        if (!checkbox.disabled) {
                            checkbox.checked = this.checked;
                        }
                    });
                    updateBulkActionsButton();
                });
            }
            
            // Update bulk actions button state
            userCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateBulkActionsButton);
            });
            
            function updateBulkActionsButton() {
                const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
                bulkActionsDropdown.disabled = checkedBoxes.length === 0;
            }
            
            // Bulk actions
            const bulkActionLinks = document.querySelectorAll('.bulk-action');
            bulkActionLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const action = this.getAttribute('data-action');
                    const selectedUsers = Array.from(document.querySelectorAll('.user-checkbox:checked')).map(cb => cb.value);
                    
                    if (selectedUsers.length === 0) {
                        alert('<?php echo __('no_users_selected'); ?>');
                        return;
                    }
                    
                    // For delete action, confirm first
                    if (action === 'delete') {
                        if (!confirm('<?php echo __('confirm_delete_selected_users'); ?>')) {
                            return;
                        }
                    }
                    
                    // Create form data to send via POST
                    const formData = new FormData();
                    formData.append('bulk_action', action);
                    
                    // Add each selected user ID
                    selectedUsers.forEach((userId, index) => {
                        formData.append('user_ids[]', userId);
                    });
                    
                    // Send AJAX request
                    fetch('admin-users.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.text())
                    .then(data => {
                        // Reload the page to reflect changes
                        location.reload();
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Terjadi kesalahan saat memproses permintaan.');
                    });
                });
            });
            
            // Role toggle switches
            const roleToggles = document.querySelectorAll('.role-toggle');
            roleToggles.forEach(toggle => {
                toggle.addEventListener('change', function() {
                    const userId = this.getAttribute('data-user-id');
                    const newRole = this.checked ? 'admin' : 'user';
                    const label = this.nextElementSibling;
                    
                    // Update label text
                    label.textContent = newRole === 'admin' ? '<?php echo __('admin'); ?>' : '<?php echo __('user'); ?>';
                    
                    // In a real application, you would send an AJAX request to change role
                    // For now, we'll just show an alert
                    const userName = this.closest('tr').querySelector('td:nth-child(3) div:first-child').textContent;
                    alert('<?php echo __('role_changed_to'); ?> ' + (newRole === 'admin' ? '<?php echo __('admin'); ?>' : '<?php echo __('user'); ?>') + ' <?php echo __('for_user'); ?> ' + userName);
                    
                    // Update UI - change badge color and text
                    const badge = this.closest('tr').querySelector('.badge');
                    if (badge) {
                        badge.className = 'badge bg-' + (newRole === 'admin' ? 'danger' : 'secondary');
                        badge.textContent = newRole === 'admin' ? '<?php echo __('admin'); ?>' : '<?php echo __('user'); ?>';
                    }
                });
            });
            
            // Search functionality
            const searchInput = document.getElementById('userSearch');
            const searchButton = document.getElementById('searchButton');
            const userRows = document.querySelectorAll('tbody tr');
            
            function performSearch() {
                const searchTerm = searchInput.value.toLowerCase();
                
                userRows.forEach(row => {
                    const name = row.querySelector('td:nth-child(3) div:first-child').textContent.toLowerCase();
                    const username = row.querySelector('td:nth-child(3) .text-muted').textContent.toLowerCase();
                    const email = row.querySelector('td:nth-child(4)').textContent.toLowerCase();
                    
                    if (name.includes(searchTerm) || username.includes(searchTerm) || email.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
            
            if (searchInput && searchButton) {
                searchButton.addEventListener('click', performSearch);
                searchInput.addEventListener('keyup', function(event) {
                    if (event.key === 'Enter') {
                        performSearch();
                    }
                });
            }
            
            // Filter functionality
            const filterOptions = document.querySelectorAll('.filter-option');
            
            filterOptions.forEach(option => {
                option.addEventListener('click', function(e) {
                    e.preventDefault();
                    const filterType = this.getAttribute('data-filter');
                    
                    userRows.forEach(row => {
                        const roleBadge = row.querySelector('.badge');
                        let showRow = false;
                        
                        switch(filterType) {
                            case 'all':
                                showRow = true;
                                break;
                            case 'admin':
                                showRow = roleBadge && (roleBadge.classList.contains('bg-danger') || roleBadge.textContent.includes('Admin'));
                                break;
                            case 'user':
                                showRow = roleBadge && (roleBadge.classList.contains('bg-secondary') || roleBadge.classList.contains('bg-info') || roleBadge.textContent.includes('Pengguna'));
                                break;
                        }
                        
                        row.style.display = showRow ? '' : 'none';
                    });
                });
            });
        });
    </script>
    <?php if (isset($_GET['add'])): ?>
    <script>
        // Show the modal when page loads with ?add parameter
        document.addEventListener('DOMContentLoaded', function() {
            var modalElement = document.getElementById('addUserModal');
            var modal = new bootstrap.Modal(modalElement);
            modal.show();
        });
    </script>
    <?php endif; ?>
</body>
</html>