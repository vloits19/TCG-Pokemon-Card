<?php
session_start();
include 'config.php';

// Set content type for JSON response
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Handle role change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['user_id']) && isset($_POST['role'])) {
    $user_id = intval($_POST['user_id']);
    $role = $_POST['role'];
    
    // Validate role
    $valid_roles = ['user', 'admin'];
    if (!in_array($role, $valid_roles)) {
        echo json_encode(['success' => false, 'message' => 'Invalid role']);
        exit();
    }
    
    // Don't allow changing the main admin user's role (ID 2)
    if ($user_id == 2) {
        echo json_encode(['success' => false, 'message' => 'Cannot change role of main admin']);
        exit();
    }
    
    // Update user role
    $sql = "UPDATE users SET role = ? WHERE id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("si", $role, $user_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Role updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update role: ' . $stmt->error]);
        }
        
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to prepare statement: ' . $conn->error]);
    }
    
    $conn->close();
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>