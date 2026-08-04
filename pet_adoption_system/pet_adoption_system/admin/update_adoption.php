<?php
/**
 * Update Adoption Status
 * This script handles updating adoption statuses from the admin dashboard
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

// Require admin login
requireAdminLogin();

// Get parameters from URL
$adoption_id = $_GET['id'] ?? 0;
$new_status = $_GET['status'] ?? '';

// Validate parameters
if (!$adoption_id || !$new_status) {
    setFlashMessage('Invalid parameters provided.', 'danger');
    header('Location: dashboard.php');
    exit();
}

// Validate status
$valid_statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
$new_status = strtolower($new_status);

if (!in_array($new_status, $valid_statuses)) {
    setFlashMessage('Invalid status provided.', 'danger');
    header('Location: dashboard.php');
    exit();
}

// Convert to proper case
$status_map = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed', 
    'completed' => 'Completed',
    'cancelled' => 'Cancelled'
];
$formatted_status = $status_map[$new_status];

try {
    // Get adoption details first
    $adoption_stmt = $pdo->prepare("
        SELECT a.*, p.name as pet_name, u.full_name as user_name 
        FROM adoptions a 
        JOIN pets p ON a.pet_id = p.id 
        JOIN users u ON a.user_id = u.id 
        WHERE a.id = ?
    ");
    $adoption_stmt->execute([$adoption_id]);
    $adoption = $adoption_stmt->fetch();
    
    if (!$adoption) {
        setFlashMessage('Adoption not found.', 'danger');
        header('Location: dashboard.php');
        exit();
    }
    
    // Update adoption status
    $update_stmt = $pdo->prepare("UPDATE adoptions SET status = ? WHERE id = ?");
    $update_result = $update_stmt->execute([$formatted_status, $adoption_id]);
    
    if ($update_result) {
        // If marking as completed, ensure pet is marked as unavailable
        if ($formatted_status === 'Completed') {
            $pet_update_stmt = $pdo->prepare("UPDATE pets SET is_available = 0 WHERE id = ?");
            $pet_update_stmt->execute([$adoption['pet_id']]);
        }
        
        // If marking as cancelled, make pet available again
        if ($formatted_status === 'Cancelled') {
            $pet_update_stmt = $pdo->prepare("UPDATE pets SET is_available = 1 WHERE id = ?");
            $pet_update_stmt->execute([$adoption['pet_id']]);
        }
        
        setFlashMessage(
            "Adoption for {$adoption['pet_name']} by {$adoption['user_name']} has been updated to {$formatted_status}.", 
            'success'
        );
    } else {
        setFlashMessage('Failed to update adoption status.', 'danger');
    }
    
} catch (Exception $e) {
    setFlashMessage('Database error: ' . $e->getMessage(), 'danger');
}

// Redirect back to dashboard
header('Location: dashboard.php');
exit();
?>
