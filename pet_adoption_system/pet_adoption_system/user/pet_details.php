<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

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
    header('Location: pets.php');
    exit();
}

$page_title = $pet['name'] . ' - Pet Details';

// Get store information
$store_stmt = $pdo->prepare("SELECT * FROM store_info LIMIT 1");
$store_stmt->execute();
$store_info = $store_stmt->fetch();

include '../includes/header.php';
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="pets.php">Browse Pets</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($pet['name']); ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- Pet Image -->
        <div class="col-lg-6 mb-4">
            <?php
            // Handle image path - add ../ for user directory
            $imagePath = $pet['image_url'];
            if ($imagePath && !str_starts_with($imagePath, 'http')) {
                $imagePath = '../' . $imagePath;
            }

            // Fallback images based on species
            $fallbackImage = 'https://images.unsplash.com/photo-1601758228041-f3b2795255f1?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80';
            if ($pet['species'] === 'dog') {
                $fallbackImage = 'https://images.unsplash.com/photo-1552053831-71594a27632d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80';
            } elseif ($pet['species'] === 'cat') {
                $fallbackImage = 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80';
            }

            $finalImageUrl = $imagePath ?: $fallbackImage;
            ?>
            <img src="<?php echo htmlspecialchars($finalImageUrl); ?>"
                 class="img-fluid pet-details-img w-100" alt="<?php echo htmlspecialchars($pet['name']); ?>"
                 onerror="this.src='<?php echo $fallbackImage; ?>'">
        </div>

        <!-- Pet Information -->
        <div class="col-lg-6">
            <div class="pet-info-card mb-4">
                <h1 class="mb-3">
                    <i class="fas fa-paw me-2"></i><?php echo htmlspecialchars($pet['name']); ?>
                    <span class="badge bg-light text-dark ms-2">Available</span>
                </h1>
                
                <h4 class="mb-3"><?php echo htmlspecialchars($pet['breed']); ?></h4>
                
                <div class="row mb-3">
                    <div class="col-6">
                        <strong><i class="fas fa-paw me-2"></i>Species:</strong><br>
                        <?php echo htmlspecialchars(ucfirst($pet['species'])); ?>
                    </div>
                    <div class="col-6">
                        <strong><i class="fas fa-venus-mars me-2"></i>Gender:</strong><br>
                        <?php echo $pet['gender']; ?>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-6">
                        <strong><i class="fas fa-birthday-cake me-2"></i>Age:</strong><br>
                        <?php echo formatAge($pet['age']); ?>
                    </div>
                    <div class="col-6">
                        <strong><i class="fas fa-ruler me-2"></i>Size:</strong><br>
                        <?php echo $pet['size']; ?>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-6">
                        <strong><i class="fas fa-palette me-2"></i>Color:</strong><br>
                        <?php echo htmlspecialchars($pet['color']); ?>
                    </div>
                    <div class="col-6">
                        <strong><i class="fas fa-syringe me-2"></i>Vaccination:</strong><br>
                        <span class="badge bg-<?php echo ($pet['vaccination_status'] == 'Complete') ? 'success' : (($pet['vaccination_status'] == 'Partial') ? 'warning' : 'secondary'); ?>">
                            <?php echo $pet['vaccination_status']; ?>
                        </span>
                    </div>
                </div>
                
                <div class="mb-4">
                    <strong><i class="fas fa-heartbeat me-2"></i>Health Status:</strong><br>
                    <span class="badge bg-info"><?php echo htmlspecialchars($pet['health_status'] ?: 'Good Health'); ?></span>
                </div>
                
                <!-- Adoption Button -->
                <div class="d-grid gap-2">
                    <?php if (isLoggedIn()): ?>
                        <a href="adopt.php?id=<?php echo $pet['id']; ?>" class="btn btn-success btn-lg">
                            <i class="fas fa-heart me-2"></i>Adopt <?php echo htmlspecialchars($pet['name']); ?>
                        </a>
                    <?php else: ?>
                        <a href="../auth/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-success btn-lg">
                            <i class="fas fa-sign-in-alt me-2"></i>Login to Adopt
                        </a>
                    <?php endif; ?>
                    <a href="pets.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Browse
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Pet Description -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>About <?php echo htmlspecialchars($pet['name']); ?>
                    </h5>
                </div>
                <div class="card-body">
                    <p class="card-text"><?php echo nl2br(htmlspecialchars($pet['description'])); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Store Information -->
    <?php if ($store_info): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="adoption-info-card">
                <h5 class="mb-3">
                    <i class="fas fa-store me-2"></i>Visit Our Adoption Center
                </h5>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong><i class="fas fa-map-marker-alt me-2"></i>Address:</strong><br>
                        <?php echo nl2br(htmlspecialchars($store_info['address'])); ?></p>
                        
                        <p><strong><i class="fas fa-phone me-2"></i>Phone:</strong><br>
                        <a href="tel:<?php echo htmlspecialchars($store_info['phone']); ?>" class="text-white">
                            <?php echo htmlspecialchars($store_info['phone']); ?>
                        </a></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong><i class="fas fa-envelope me-2"></i>Email:</strong><br>
                        <a href="mailto:<?php echo htmlspecialchars($store_info['email']); ?>" class="text-white">
                            <?php echo htmlspecialchars($store_info['email']); ?>
                        </a></p>
                        
                        <p><strong><i class="fas fa-clock me-2"></i>Hours:</strong><br>
                        <?php echo nl2br(htmlspecialchars($store_info['opening_hours'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Related Pets -->
    <div class="row mt-5">
        <div class="col-12">
            <h4 class="mb-4">Other <?php echo htmlspecialchars($pet['species']); ?>s Available</h4>
            
            <?php
            // Get related pets (same species, different pet)
            $related_stmt = $pdo->prepare("SELECT * FROM pets WHERE species = ? AND id != ? AND is_available = 1 ORDER BY RAND() LIMIT 3");
            $related_stmt->execute([$pet['species'], $pet['id']]);
            $related_pets = $related_stmt->fetchAll();
            ?>
            
            <?php if (!empty($related_pets)): ?>
                <div class="row">
                    <?php foreach ($related_pets as $related_pet): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100">
                                <?php
                                // Handle related pet image path
                                $relatedImagePath = $related_pet['image_url'];
                                if ($relatedImagePath && !str_starts_with($relatedImagePath, 'http')) {
                                    $relatedImagePath = '../' . $relatedImagePath;
                                }

                                // Fallback for related pet
                                $relatedFallback = 'https://images.unsplash.com/photo-1601758228041-f3b2795255f1?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80';
                                if ($related_pet['species'] === 'dog') {
                                    $relatedFallback = 'https://images.unsplash.com/photo-1552053831-71594a27632d?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80';
                                } elseif ($related_pet['species'] === 'cat') {
                                    $relatedFallback = 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80';
                                }

                                $finalRelatedImageUrl = $relatedImagePath ?: $relatedFallback;
                                ?>
                                <img src="<?php echo htmlspecialchars($finalRelatedImageUrl); ?>"
                                     class="card-img-top" alt="<?php echo htmlspecialchars($related_pet['name']); ?>"
                                     style="height: 200px; object-fit: cover;"
                                     onerror="this.src='<?php echo $relatedFallback; ?>'">
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo htmlspecialchars($related_pet['name']); ?></h6>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($related_pet['breed']); ?> • 
                                            <?php echo formatAge($related_pet['age']); ?> • 
                                            <?php echo $related_pet['gender']; ?>
                                        </small>
                                    </p>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <a href="pet_details.php?id=<?php echo $related_pet['id']; ?>" class="btn btn-outline-primary btn-sm w-100">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted">No other <?php echo htmlspecialchars($pet['species']); ?>s available at the moment.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
