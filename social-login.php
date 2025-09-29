<?php
session_start();
include 'config.php';

// Handle social login requests
if (!isset($_GET['provider'])) {
    header('Location: login.php');
    exit();
}

$provider = $_GET['provider'];

// Log the social login attempt
error_log("Social login attempt with provider: $provider");

// For now, redirect to login page with a message
$_SESSION['social_login_attempt'] = $provider;
header('Location: login.php?message=social_login_not_implemented');
exit();
?>