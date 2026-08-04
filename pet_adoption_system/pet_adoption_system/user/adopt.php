<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Require user login
requireLogin();

// Get pet ID from URL
$pet_id = $_GET['id'] ?? 0;

if (!$pet_id) {
    header('Location: pets.php');
    exit();
}

// Get pet details
$stmt = $pdo->prepare("SELECT * FROM pets WHERE id = ? AND is_available = 1");
$stmt->execute([$pet_id]);
$pet = $stmt->fetch();

if (!$pet) {
    setFlashMessage('Pet not found or no longer available.', 'danger');
    header('Location: pets.php');
    exit();
}

// Check if user has already adopted this pet
$adoption_check = $pdo->prepare("SELECT id FROM adoptions WHERE user_id = ? AND pet_id = ? AND status != 'Cancelled'");
$adoption_check->execute([$_SESSION['user_id'], $pet_id]);
if ($adoption_check->fetch()) {
    setFlashMessage('You have already initiated adoption for this pet.', 'warning');
    header('Location: dashboard.php');
    exit();
}

$page_title = 'Adopt ' . $pet['name'];
$errors = [];
$success = false;

// Get store information
$store_stmt = $pdo->prepare("SELECT * FROM store_info LIMIT 1");
$store_stmt->execute();
$store_info = $store_stmt->fetch();

// Get current user info
$current_user = getCurrentUser($pdo);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        // Create adoption record
        try {
            // Check if PDO connection exists
            if (!$pdo) {
                throw new Exception("Database connection failed");
            }

            // Start transaction
            $pdo->beginTransaction();

            // Insert adoption record
            $adoption_stmt = $pdo->prepare("
                INSERT INTO adoptions (user_id, pet_id, status, notes)
                VALUES (?, ?, 'Pending', ?)
            ");
            $adoption_stmt->execute([$_SESSION['user_id'], $pet_id, $notes]);

            // Mark pet as no longer available
            $update_pet_stmt = $pdo->prepare("UPDATE pets SET is_available = 0 WHERE id = ?");
            $update_pet_stmt->execute([$pet_id]);

            // Commit transaction
            $pdo->commit();
            $success = true;

        } catch (Exception $e) {
            // Rollback only if transaction is active
            if ($pdo && $pdo->inTransaction()) {
                try {
                    $pdo->rollBack();
                } catch (Exception $rollbackException) {
                    // Ignore rollback errors
                }
            }
            $errors[] = 'Failed to process adoption. Please try again.';
        }
    }
}

// Set a flag to exclude JavaScript
$exclude_js = true;
include '../includes/header.php';
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="pets.php">Browse Pets</a></li>
            <li class="breadcrumb-item"><a href="pet_details.php?id=<?php echo $pet['id']; ?>"><?php echo htmlspecialchars($pet['name']); ?></a></li>
            <li class="breadcrumb-item active">Adopt</li>
        </ol>
    </nav>

    <?php if ($success): ?>
        <!-- Success Message -->
        <div class="row">
            <div class="col-12">
                <div class="alert alert-success alert-permanent">
                    <div class="text-center">
                        <i class="fas fa-heart fa-3x mb-3"></i>
                        <h3>Adoption Request Submitted!</h3>
                        <p class="lead">Thank you for choosing to adopt <?php echo htmlspecialchars($pet['name']); ?>!</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Pet Summary -->
        <div class="col-lg-4 mb-4">
            <div class="card">
                <?php
                // Handle image path - add ../ for user directory
                $imagePath = $pet['image_url'];
                if ($imagePath && !str_starts_with($imagePath, 'http')) {
                    $imagePath = '../' . $imagePath;
                }

                // Fallback images based on species
                $fallbackImage = 'https://images.unsplash.com/photo-1601758228041-f3b2795255f1?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80';
                if ($pet['species'] === 'dog') {
                    $fallbackImage = 'https://images.unsplash.com/photo-1552053831-71594a27632d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80';
                } elseif ($pet['species'] === 'cat') {
                    $fallbackImage = 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80';
                }

                $finalImageUrl = $imagePath ?: $fallbackImage;
                ?>
                <img src="<?php echo htmlspecialchars($finalImageUrl); ?>"
                     class="card-img-top" alt="<?php echo htmlspecialchars($pet['name']); ?>"
                     style="height: 250px; object-fit: cover;"
                     onerror="this.src='<?php echo $fallbackImage; ?>'">
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($pet['name']); ?></h5>
                    <p class="card-text">
                        <strong><?php echo htmlspecialchars($pet['breed']); ?></strong><br>
                        <small class="text-muted">
                            <?php echo htmlspecialchars($pet['species']); ?> • 
                            <?php echo $pet['gender']; ?> • 
                            <?php echo formatAge($pet['age']); ?> • 
                            <?php echo $pet['size']; ?>
                        </small>
                    </p>
                </div>
            </div>
        </div>

        <!-- Adoption Information -->
        <div class="col-lg-8">
            <?php if (!$success): ?>
                <!-- Adoption Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-heart me-2"></i>Adopt <?php echo htmlspecialchars($pet['name']); ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Adoption Process</h6>
                            <ol class="mb-0">
                                <li>Submit your adoption request</li>
                                <li>Visit our adoption center to meet <?php echo htmlspecialchars($pet['name']); ?></li>
                                <li>Complete the adoption paperwork</li>
                                <li>Take your new companion home!</li>
                            </ol>
                        </div>

                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="mb-3">
                                <label for="adopter_info" class="form-label">Your Information</label>
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($current_user['full_name']); ?></p>
                                        <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($current_user['email']); ?></p>
                                        <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($current_user['phone'] ?: 'Not provided'); ?></p>
                                        <p class="mb-0"><strong>Address:</strong> <?php echo htmlspecialchars($current_user['address'] ?: 'Not provided'); ?></p>
                                    </div>
                                </div>
                                <small class="form-text text-muted">
                                    Need to update your information? <a href="dashboard.php">Edit your profile</a>
                                </small>
                            </div>

                            <div class="mb-3">
                                <label for="notes" class="form-label">Additional Notes (Optional)</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4" 
                                          placeholder="Tell us why you'd like to adopt <?php echo htmlspecialchars($pet['name']); ?>, your experience with pets, or any questions you have..."></textarea>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="terms" required>
                                    <label class="form-check-label" for="terms">
                                        I understand that this is an adoption request and I will need to visit the adoption center to complete the process.
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-heart me-2"></i>Submit Adoption Request
                                </button>
                                <a href="pet_details.php?id=<?php echo $pet['id']; ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Pet Details
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Store Information -->
            <?php if ($store_info): ?>
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-store me-2"></i>Visit Our Adoption Center
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-warning">
                            <strong><i class="fas fa-exclamation-triangle me-2"></i>Next Steps:</strong>
                            Please visit our adoption center within the next 7 days to complete the adoption process and meet <?php echo htmlspecialchars($pet['name']); ?>.
                        </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="fas fa-map-marker-alt me-2"></i>Address</h6>
                            <p><?php echo nl2br(htmlspecialchars($store_info['address'])); ?></p>
                            
                            <h6><i class="fas fa-phone me-2"></i>Phone</h6>
                            <p><a href="tel:<?php echo htmlspecialchars($store_info['phone']); ?>">
                                <?php echo htmlspecialchars($store_info['phone']); ?>
                            </a></p>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="fas fa-envelope me-2"></i>Email</h6>
                            <p><a href="mailto:<?php echo htmlspecialchars($store_info['email']); ?>">
                                <?php echo htmlspecialchars($store_info['email']); ?>
                            </a></p>
                            
                            <h6><i class="fas fa-clock me-2"></i>Opening Hours</h6>
                            <p><?php echo nl2br(htmlspecialchars($store_info['opening_hours'])); ?></p>
                        </div>
                    </div>
                    
                    <?php if ($success): ?>
                        <div class="text-center mt-3">
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="fas fa-tachometer-alt me-2"></i>Go to My Dashboard
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
