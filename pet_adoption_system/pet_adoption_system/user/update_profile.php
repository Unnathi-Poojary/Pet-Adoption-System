<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Require user login
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('Invalid request. Please try again.', 'danger');
        header('Location: dashboard.php');
        exit();
    }
    
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    
    $errors = [];
    
    // Validation
    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$full_name, $phone, $address, $_SESSION['user_id']]);
            
            setFlashMessage('Profile updated successfully!', 'success');
        } catch (Exception $e) {
            setFlashMessage('Failed to update profile. Please try again.', 'danger');
        }
    } else {
        setFlashMessage(implode(' ', $errors), 'danger');
    }
} else {
    setFlashMessage('Invalid request method.', 'danger');
}

header('Location: dashboard.php');
exit();
?>
