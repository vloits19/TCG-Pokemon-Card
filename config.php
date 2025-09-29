<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
$servername = "localhost";
$port = 3306;
$username = "root"; // Default XAMPP username
$password = ""; // Default XAMPP password (empty)
$dbname = "onlineshop";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname, $port);

// Check connection
if ($conn->connect_error) {
    die("<div style='background: #f8d7da; color: #721c24; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 20px;'>
            <strong>Database Connection Error:</strong> Could not connect to the database. Please check your configuration.<br>
            Error: " . $conn->connect_error . "
         </div>");
}

// Set charset to UTF-8
$conn->set_charset("utf8");

// Error reporting for MySQLi
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Include language configuration
require_once 'lang/config.php';

// Set current language
$currentLang = getCurrentLanguage();

// Function to format price in Rupiah
function formatRupiah($price) {
    // Handle both integer and decimal values properly
    if (is_numeric($price)) {
        // If price has decimal values, show 2 decimal places
        if (floor($price) != $price) {
            return 'Rp ' . number_format($price, 2, ',', '.');
        } else {
            // For whole numbers, no decimal places
            return 'Rp ' . number_format($price, 0, ',', '.');
        }
    }
    return 'Rp 0';
}

// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to refresh user data in session
function refreshUserSession($conn) {
    if (isset($_SESSION['user_id'])) {
        $sql = "SELECT * FROM users WHERE id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($user = $result->fetch_assoc()) {
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = isset($user['role']) ? $user['role'] : 'user';
                $_SESSION['user_profile_pic'] = isset($user['profile_pic']) ? $user['profile_pic'] : '';
            }
            $stmt->close();
        }
    }
}

// Refresh user session data if user is logged in
refreshUserSession($conn);

?>