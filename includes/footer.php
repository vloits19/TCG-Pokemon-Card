<?php
// Include language configuration if not already included
if (!isset($currentLang)) {
    require_once 'lang/config.php';
    $currentLang = getCurrentLanguage();
}
?>

<style>
    /* Social media icon animations */
    .social-icon {
        transition: all 0.3s ease;
        display: inline-block;
    }
    
    .social-icon:hover {
        transform: translateY(-5px) scale(1.2);
        color: #4cc9f0 !important;
    }
    
    /* Footer link animations */
    .footer-link {
        position: relative;
        transition: all 0.3s ease;
        display: inline-block;
    }
    
    .footer-link::before {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        width: 0;
        height: 2px;
        background: #4cc9f0;
        transition: width 0.3s ease;
    }
    
    .footer-link:hover {
        color: #4cc9f0 !important;
        transform: translateX(5px);
    }
    
    .footer-link:hover::before {
        width: 100%;
    }
    
    /* Footer column heading animations */
    .footer-heading {
        position: relative;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .footer-heading::after {
        content: '';
        position: absolute;
        bottom: -5px;
        left: 0;
        width: 0;
        height: 3px;
        background: #4361ee;
        transition: width 0.3s ease;
    }
    
    .footer-heading:hover {
        color: #4cc9f0 !important;
    }
    
    .footer-heading:hover::after {
        width: 50px;
    }
</style>
<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4 mb-lg-0">
                <h5 class="fw-bold mb-3">
                    <img src="assets/logo/logo.png" alt="VYSTRIX" style="height: 30px; margin-right: 10px;"> VYSTRIX
                </h5>
                <p><?php echo __('your_one_stop_destination_for_premium_pokemon'); ?></p>
                <div class="d-flex gap-3 mt-4">
                    <a href="https://facebook.com" target="_blank" class="text-white social-icon"><i class="fab fa-facebook-f fa-lg"></i></a>
                    <a href="https://twitter.com" target="_blank" class="text-white social-icon"><i class="fab fa-twitter fa-lg"></i></a>
                    <a href="https://instagram.com" target="_blank" class="text-white social-icon"><i class="fab fa-instagram fa-lg"></i></a>
                    <a href="https://linkedin.com" target="_blank" class="text-white social-icon"><i class="fab fa-linkedin-in fa-lg"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 mb-4 mb-md-0">
                <h5 class="fw-bold mb-3 footer-heading"><?php echo __('quick_links'); ?></h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php" class="text-decoration-none text-light footer-link"><?php echo __('home'); ?></a></li>
                    <li class="mb-2"><a href="categories.php" class="text-decoration-none text-light footer-link"><?php echo __('categories'); ?></a></li>
                    
                    <li class="mb-2"><a href="contact.php" class="text-decoration-none text-light footer-link"><?php echo __('contact_us'); ?></a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-md-4 mb-4 mb-md-0">
                <h5 class="fw-bold mb-3 footer-heading"><?php echo __('customer'); ?></h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="profile.php" class="text-decoration-none text-light footer-link"><?php echo __('my_profile'); ?></a></li>
                    <li class="mb-2"><a href="orders.php" class="text-decoration-none text-light footer-link"><?php echo __('my_orders'); ?></a></li>
                    <li class="mb-2"><a href="wishlist.php" class="text-decoration-none text-light footer-link"><?php echo __('wishlist'); ?></a></li>
                    <li class="mb-2"><a href="track-order.php" class="text-decoration-none text-light footer-link"><?php echo __('track_order'); ?></a></li>
                    <li><a href="help.php" class="text-decoration-none text-light footer-link"><?php echo __('help'); ?></a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-4">
                <h5 class="fw-bold mb-3 footer-heading"><?php echo __('contact_us'); ?></h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-map-marker-alt me-2"></i> <?php echo __('address'); ?>: 123 Pokémon Street, Card City</li>
                    <li class="mb-2"><i class="fas fa-phone me-2"></i> <?php echo __('phone'); ?>: +1 (555) 123-4567</li>
                    <li class="mb-2"><i class="fas fa-envelope me-2"></i> <?php echo __('email'); ?>: info@vystrix.com</li>
                </ul>
            </div>
        </div>
        <hr class="my-4 bg-light">
        <div class="text-center">
            <p class="mb-0">&copy; 2025 VYSTRIX. <?php echo __('all_rights_reserved'); ?></p>
        </div>
    </div>
</footer>