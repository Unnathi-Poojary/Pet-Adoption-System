<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

$page_title = 'Browse Pets';

// Get filter parameters
$species_filter = $_GET['species'] ?? '';
$size_filter = $_GET['size'] ?? '';
$age_filter = $_GET['age'] ?? '';
$search_filter = $_GET['search'] ?? '';

// Build query with filters
$where_conditions = ['is_available = 1'];
$params = [];

if (!empty($species_filter)) {
    $where_conditions[] = 'species = ?';
    $params[] = $species_filter;
}

if (!empty($size_filter)) {
    $where_conditions[] = 'size = ?';
    $params[] = $size_filter;
}

if (!empty($age_filter)) {
    switch ($age_filter) {
        case 'young':
            $where_conditions[] = 'age <= 12';
            break;
        case 'adult':
            $where_conditions[] = 'age BETWEEN 13 AND 60';
            break;
        case 'senior':
            $where_conditions[] = 'age > 60';
            break;
    }
}

if (!empty($search_filter)) {
    $where_conditions[] = '(name LIKE ? OR breed LIKE ? OR description LIKE ?)';
    $search_param = '%' . $search_filter . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = implode(' AND ', $where_conditions);
$query = "SELECT * FROM pets WHERE $where_clause ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$pets = $stmt->fetchAll();

// Get unique species for filter dropdown
$species_stmt = $pdo->prepare("SELECT DISTINCT species FROM pets WHERE is_available = 1 ORDER BY species");
$species_stmt->execute();
$species_list = $species_stmt->fetchAll(PDO::FETCH_COLUMN);

include '../includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">
                <i class="fas fa-paw me-2"></i>Browse Available Pets
            </h1>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-filter me-2"></i>Filter Pets
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="" id="pet-filter-form">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label for="search" class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       placeholder="Name, breed, or description..." 
                                       value="<?php echo htmlspecialchars($search_filter); ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="species" class="form-label">Species</label>
                                <select class="form-select" id="species" name="species">
                                    <option value="">All Species</option>
                                    <?php foreach ($species_list as $species): ?>
                                        <option value="<?php echo htmlspecialchars($species); ?>" 
                                                <?php echo ($species_filter == $species) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars(ucfirst($species)); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="size" class="form-label">Size</label>
                                <select class="form-select" id="size" name="size">
                                    <option value="">All Sizes</option>
                                    <option value="Small" <?php echo ($size_filter == 'Small') ? 'selected' : ''; ?>>Small</option>
                                    <option value="Medium" <?php echo ($size_filter == 'Medium') ? 'selected' : ''; ?>>Medium</option>
                                    <option value="Large" <?php echo ($size_filter == 'Large') ? 'selected' : ''; ?>>Large</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="age" class="form-label">Age Group</label>
                                <select class="form-select" id="age" name="age">
                                    <option value="">All Ages</option>
                                    <option value="young" <?php echo ($age_filter == 'young') ? 'selected' : ''; ?>>Young (0-1 year)</option>
                                    <option value="adult" <?php echo ($age_filter == 'adult') ? 'selected' : ''; ?>>Adult (1-5 years)</option>
                                    <option value="senior" <?php echo ($age_filter == 'senior') ? 'selected' : ''; ?>>Senior (5+ years)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-1"></i>Apply Filters
                                </button>
                                <a href="pets.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear Filters
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Count -->
    <div class="row mb-3">
        <div class="col-12">
            <p class="text-muted" id="results-count">
                <?php echo count($pets); ?> pet(s) found
            </p>
        </div>
    </div>

    <!-- Pets Grid -->
    <div class="row">
        <?php if (empty($pets)): ?>
            <div class="col-12">
                <div class="text-center py-5">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h3>No pets found</h3>
                    <p class="text-muted">Try adjusting your filters or check back later for new arrivals.</p>
                    <a href="pets.php" class="btn btn-primary">
                        <i class="fas fa-refresh me-2"></i>View All Pets
                    </a>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($pets as $pet): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card pet-card h-100" 
                         data-species="<?php echo htmlspecialchars($pet['species']); ?>"
                         data-size="<?php echo htmlspecialchars($pet['size']); ?>"
                         data-age="<?php echo $pet['age']; ?>"
                         data-name="<?php echo htmlspecialchars($pet['name']); ?>"
                         data-breed="<?php echo htmlspecialchars($pet['breed']); ?>">
                        <div class="position-relative">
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
                                 onerror="this.src='<?php echo $fallbackImage; ?>'">
                            <span class="pet-status status-available">Available</span>
                            <?php if ($pet['vaccination_status'] == 'Complete'): ?>
                                <span class="badge bg-success position-absolute" style="top: 10px; left: 10px;">
                                    <i class="fas fa-shield-alt me-1"></i>Vaccinated
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($pet['name']); ?></h5>
                            <h6 class="card-subtitle mb-2 text-muted">
                                <?php echo htmlspecialchars($pet['breed']); ?>
                            </h6>
                            <p class="card-text">
                                <small class="text-muted">
                                    <i class="fas fa-paw me-1"></i><?php echo htmlspecialchars($pet['species']); ?> • 
                                    <i class="fas fa-venus-mars me-1"></i><?php echo $pet['gender']; ?> • 
                                    <i class="fas fa-birthday-cake me-1"></i><?php echo formatAge($pet['age']); ?> • 
                                    <i class="fas fa-ruler me-1"></i><?php echo $pet['size']; ?>
                                </small>
                            </p>
                            <p class="card-text"><?php echo htmlspecialchars(substr($pet['description'], 0, 100)) . '...'; ?></p>
                            
                            <!-- Health and Vaccination Info -->
                            <div class="mb-2">
                                <span class="badge bg-info me-1">
                                    <i class="fas fa-heartbeat me-1"></i><?php echo htmlspecialchars($pet['health_status'] ?: 'Good Health'); ?>
                                </span>
                                <span class="badge bg-<?php echo ($pet['vaccination_status'] == 'Complete') ? 'success' : (($pet['vaccination_status'] == 'Partial') ? 'warning' : 'secondary'); ?>">
                                    <i class="fas fa-syringe me-1"></i><?php echo $pet['vaccination_status']; ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent">
                            <div class="d-grid gap-2">
                                <a href="pet_details.php?id=<?php echo $pet['id']; ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-info-circle me-2"></i>View Details
                                </a>
                                <?php if (isLoggedIn()): ?>
                                    <a href="adopt.php?id=<?php echo $pet['id']; ?>" class="btn btn-success">
                                        <i class="fas fa-heart me-2"></i>Adopt Me
                                    </a>
                                <?php else: ?>
                                    <a href="../auth/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn btn-success">
                                        <i class="fas fa-sign-in-alt me-2"></i>Login to Adopt
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination (if needed in future) -->
    <div class="row mt-4">
        <div class="col-12 text-center">
            <p class="text-muted">Showing all available pets</p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
