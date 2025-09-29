<?php
// Include config and language files
require_once 'config.php';
?>
<style>
    /* Button hover animations */
    .btn-animate {
        position: relative;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    
    .btn-animate::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: 0.5s;
    }
    
    .btn-animate:hover::before {
        left: 100%;
    }
    
    .btn-animate:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
    }
    
    .btn-animate:active {
        transform: translateY(-1px);
        box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
    }
    
    /* Nav link animations */
    .nav-link-animate {
        position: relative;
        transition: all 0.3s ease;
    }
    
    .nav-link-animate::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 0;
        height: 2px;
        background: #4361ee;
        transition: width 0.3s ease;
    }
    
    .nav-link-animate:hover::after {
        width: 100%;
    }
    
    .nav-link-animate:hover {
        color: #4361ee !important;
    }
    
    /* Dropdown animations */
    .dropdown-menu {
        animation: fadeIn 0.3s ease;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    /* Dark theme styles */
    body.dark-theme {
        --bs-body-bg: #121212;
        --bs-body-color: #e0e0e0;
        --bs-light: #1e1e1e;
        --bs-dark: #f8f9fa;
        --bs-gray-100: #2d2d2d;
        --bs-gray-200: #3a3a3a;
        --bs-gray-300: #4d4d4d;
        --bs-gray-400: #666666;
        --bs-gray-500: #808080;
        --bs-gray-600: #999999;
        --bs-gray-700: #b3b3b3;
        --bs-gray-800: #cccccc;
        --bs-gray-900: #e0e0e0;
        --bs-primary: #5d77ff;
        --bs-secondary: #4d5dff;
        --bs-success: #5dd8ff;
        --bs-info: #4cc9f0;
        --bs-warning: #f8bb86;
        --bs-danger: #ff6b6b;
    }
    
    body.dark-theme .navbar {
        background-color: #1e1e1e !important;
        border-color: #333 !important;
    }
    
    body.dark-theme .card,
    body.dark-theme .bg-white {
        background-color: #1e1e1e !important;
        border-color: #333 !important;
    }
    
    body.dark-theme .text-muted {
        color: #aaa !important;
    }
    
    body.dark-theme .btn-outline-primary {
        color: var(--bs-primary);
        border-color: var(--bs-primary);
    }
    
    body.dark-theme .btn-outline-primary:hover {
        background-color: var(--bs-primary);
        color: white;
    }
    
    body.dark-theme .form-control,
    body.dark-theme .form-select {
        background-color: #2d2d2d;
        border-color: #444;
        color: #e0e0e0;
    }
    
    body.dark-theme .form-control:focus,
    body.dark-theme .form-select:focus {
        background-color: #2d2d2d;
        border-color: var(--bs-primary);
        color: #e0e0e0;
        box-shadow: 0 0 0 0.25rem rgba(93, 119, 255, 0.25);
    }
    
    body.dark-theme .dropdown-menu {
        background-color: #2d2d2d;
        border-color: #444;
        color: #e0e0e0;
    }
    
    body.dark-theme .dropdown-item {
        color: #e0e0e0;
    }
    
    body.dark-theme .dropdown-item:hover {
        background-color: #3a3a3a;
    }
    
    body.dark-theme .table {
        color: #e0e0e0;
    }
    
    body.dark-theme .table > :not(caption) > * > * {
        background-color: transparent;
        border-color: #333;
    }
    
    body.dark-theme .table-striped > tbody > tr:nth-of-type(odd) > * {
        --bs-table-accent-bg: #252525;
        color: #e0e0e0;
    }
    
    body.dark-theme .table-hover > tbody > tr:hover > * {
        --bs-table-accent-bg: #2a2a2a;
    }
    
    body.dark-theme .alert {
        --bs-alert-color: #e0e0e0;
    }
    
    body.dark-theme .alert-primary {
        --bs-alert-bg: #2c2c4a;
        --bs-alert-border-color: #3a3a5a;
    }
    
    body.dark-theme .alert-success {
        --bs-alert-bg: #2c4a4a;
        --bs-alert-border-color: #3a5a5a;
    }
    
    body.dark-theme .alert-danger {
        --bs-alert-bg: #4a2c2c;
        --bs-alert-border-color: #5a3a3a;
    }
    
    body.dark-theme .alert-warning {
        --bs-alert-bg: #4a4a2c;
        --bs-alert-border-color: #5a5a3a;
    }
    
    body.dark-theme .pagination .page-link {
        background-color: #2d2d2d;
        border-color: #444;
        color: #e0e0e0;
    }
    
    body.dark-theme .pagination .page-link:hover {
        background-color: #3a3a3a;
        border-color: #555;
    }
    
    body.dark-theme .pagination .page-item.active .page-link {
        background-color: var(--bs-primary);
        border-color: var(--bs-primary);
    }
    
    body.dark-theme .footer {
        background-color: #1a1a1a !important;
        color: #e0e0e0;
    }
    
    body.dark-theme .footer a.text-light {
        color: #e0e0e0 !important;
    }
    
    body.dark-theme .footer a.text-light:hover {
        color: var(--bs-primary) !important;
    }
    
    body.dark-theme .breadcrumb {
        background-color: #2d2d2d;
    }
    
    body.dark-theme .breadcrumb-item + .breadcrumb-item::before {
        color: #aaa;
    }
    
    body.dark-theme .breadcrumb-item a {
        color: #aaa;
    }
    
    body.dark-theme .nav-tabs .nav-link {
        color: #aaa;
    }
    
    body.dark-theme .nav-tabs .nav-link.active {
        color: var(--bs-primary);
        background-color: #2d2d2d;
        border-color: #444 #444 #2d2d2d;
    }
    
    body.dark-theme .modal-content {
        background-color: #1e1e1e;
        color: #e0e0e0;
    }
    
    body.dark-theme .modal-header,
    body.dark-theme .modal-footer {
        border-color: #333;
    }
</style>
<nav class="navbar navbar-expand-lg navbar-light bg-white">
    <div class="container">
        <a class="navbar-brand fw-bold fs-3" href="index.php">
            <img src="assets/logo/logo.png" alt="VYSTRIX" class="d-inline-block align-top" style="height: 40px; margin-right: 10px;">
            <span class="d-none d-sm-inline">VYSTRIX</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link nav-link-animate" href="index.php"><?php echo __('home'); ?></a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle nav-link-animate" href="#" id="categoriesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php echo __('categories'); ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="category.php?series=hantaman-pertama"><?php echo __('hantaman_pertama'); ?></a></li>
                        <li><a class="dropdown-item" href="category.php?series=kebangkitan-legenda"><?php echo __('kebangkitan_legenda'); ?></a></li>
                        <li><a class="dropdown-item" href="category.php?series=bayangan-tersembunyi"><?php echo __('bayangan_tersembunyi'); ?></a></li>
                        <li><a class="dropdown-item" href="category.php?series=penguasa-langit"><?php echo __('penguasa_langit'); ?></a></li>
                        <li><a class="dropdown-item" href="category.php?series=kilat-rasi"><?php echo __('kilat_rasi'); ?></a></li>
                        <li><a class="dropdown-item" href="category.php?series=festival-terastal"><?php echo __('festival_terastal'); ?></a></li>
                        <li><a class="dropdown-item" href="category.php?series=ikatan-takdir"><?php echo __('ikatan_takdir'); ?></a></li>
                        <li><a class="dropdown-item" href="category.php?series=kehadiran-juara"><?php echo __('kehadiran_juara'); ?></a></li>
                        <li><a class="dropdown-item" href="category.php?series=hitam-putih"><?php echo __('hitam_putih'); ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="categories.php"><?php echo __('categories'); ?></a></li>
                    </ul>
                </li>
                
            </ul>
            <ul class="navbar-nav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle nav-link-animate" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php
                            // Check if user data is available in session
                            if (isset($_SESSION['user_profile_pic']) && !empty($_SESSION['user_profile_pic']) && file_exists($_SESSION['user_profile_pic'])) {
                                echo '<img src="' . $_SESSION['user_profile_pic'] . '" alt="Profile" class="rounded-circle me-1" style="width: 24px; height: 24px; object-fit: cover;">';
                            } else {
                                echo '<i class="fas fa-user"></i>';
                            }
                            ?>
                            <span class="d-none d-md-inline"><?php echo $_SESSION['username']; ?></span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><?php echo __('my_profile'); ?></a></li>
                            <li><a class="dropdown-item" href="orders.php"><?php echo __('my_orders'); ?></a></li>
                            <li><a class="dropdown-item" href="settings.php"><?php echo __('settings'); ?></a></li>
                            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="admin.php"><i class="fas fa-cog me-2"></i><?php echo __('admin_dashboard'); ?></a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><?php echo __('logout'); ?></a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link nav-link-animate" href="login.php"><i class="fas fa-sign-in-alt me-1"></i> <span class="d-none d-md-inline"><?php echo __('login'); ?></span></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-outline-primary ms-lg-2 btn-animate" href="register.php"><?php echo __('register'); ?></a>
                    </li>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item position-relative">
                        <a class="nav-link nav-link-animate" href="cart.php">
                            <i class="fas fa-shopping-cart fs-5"></i>
                            <?php if (isset($_SESSION['cart_count']) && $_SESSION['cart_count'] > 0): ?>
                                <span class="badge bg-danger cart-badge"><?php echo $_SESSION['cart_count']; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<script>
    // Theme toggle functionality
    document.addEventListener('DOMContentLoaded', function() {
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = themeToggle.querySelector('i');
        
        // Check for saved theme preference or respect OS preference
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const currentTheme = savedTheme || (prefersDark ? 'dark' : 'light');
        
        // Apply theme on load
        if (currentTheme === 'dark') {
            document.body.classList.add('dark-theme');
            themeIcon.classList.remove('fa-moon');
            themeIcon.classList.add('fa-sun');
        }
        
        // Toggle theme on button click
        themeToggle.addEventListener('click', function() {
            document.body.classList.toggle('dark-theme');
            
            if (document.body.classList.contains('dark-theme')) {
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
                localStorage.setItem('theme', 'dark');
            } else {
                themeIcon.classList.remove('fa-sun');
                themeIcon.classList.add('fa-moon');
                localStorage.setItem('theme', 'light');
            }
        });
    });
</script>