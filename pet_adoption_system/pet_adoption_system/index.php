<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$page_title = 'Home';
$no_container = true;

// Get featured pets (available pets, limit to 6)
$stmt = $pdo->prepare("SELECT * FROM pets WHERE is_available = 1 ORDER BY created_at DESC LIMIT 6");
$stmt->execute();
$featured_pets = $stmt->fetchAll();

// Get statistics
$stats_stmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM pets WHERE is_available = 1) as available_pets,
        (SELECT COUNT(*) FROM adoptions WHERE status = 'Completed') as successful_adoptions,
        (SELECT COUNT(*) FROM users) as registered_users
");
$stats_stmt->execute();
$stats = $stats_stmt->fetch();

include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="fade-in">Find Your Perfect Companion</h1>
                <p class="lead fade-in">Connect with loving pets looking for their forever homes. Every pet deserves a loving family, and every family deserves the joy of a pet.</p>
                <div class="fade-in">
                    <?php if (isLoggedIn()): ?>
                        <a href="user/pets.php" class="btn btn-light btn-lg me-3">
                            <i class="fas fa-search me-2"></i>Browse Pets
                        </a>
                        <a href="user/dashboard.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-tachometer-alt me-2"></i>My Dashboard
                        </a>
                    <?php else: ?>
                        <a href="user/pets.php" class="btn btn-light btn-lg me-3">
                            <i class="fas fa-search me-2"></i>Browse Pets
                        </a>
                        <a href="auth/register.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-user-plus me-2"></i>Get Started
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <img src="https://images.unsplash.com/photo-1601758228041-f3b2795255f1?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                     alt="Happy pets" class="img-fluid rounded-circle" style="max-width: 400px; box-shadow: 0 20px 40px rgba(0,0,0,0.3);">
            </div>
        </div>
    </div>
</section>

<div class="container">
    <!-- Statistics Section -->
    <section class="my-5">
        <div class="row text-center">
            <div class="col-md-4 mb-4">
                <div class="stats-card">
                    <div class="stats-number"><?php echo $stats['available_pets']; ?></div>
                    <h5>Pets Available</h5>
                    <p class="text-muted">Ready for adoption</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="stats-card">
                    <div class="stats-number"><?php echo $stats['successful_adoptions']; ?></div>
                    <h5>Successful Adoptions</h5>
                    <p class="text-muted">Happy families created</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="stats-card">
                    <div class="stats-number"><?php echo $stats['registered_users']; ?></div>
                    <h5>Registered Users</h5>
                    <p class="text-muted">Part of our community</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Pets Section -->
    <section class="my-5">
        <div class="text-center mb-5">
            <h2 class="text-primary-custom">Featured Pets</h2>
            <p class="lead">Meet some of our wonderful pets looking for homes</p>
        </div>
        
        <div class="row">
            <?php foreach ($featured_pets as $pet): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card pet-card h-100">
                        <div class="position-relative">
                            <?php
                            // Handle image path for homepage (no need to add ../ here)
                            $imagePath = $pet['image_url'];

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
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($pet['name']); ?></h5>
                            <p class="card-text">
                                <strong><?php echo htmlspecialchars($pet['breed']); ?></strong><br>
                                <small class="text-muted">
                                    <i class="fas fa-venus-mars me-1"></i><?php echo $pet['gender']; ?> • 
                                    <i class="fas fa-birthday-cake me-1"></i><?php echo formatAge($pet['age']); ?> • 
                                    <i class="fas fa-ruler me-1"></i><?php echo $pet['size']; ?>
                                </small>
                            </p>
                            <p class="card-text"><?php echo htmlspecialchars(substr($pet['description'], 0, 100)) . '...'; ?></p>
                        </div>
                        <div class="card-footer bg-transparent">
                            <a href="user/pet_details.php?id=<?php echo $pet['id']; ?>" class="btn btn-primary w-100">
                                <i class="fas fa-info-circle me-2"></i>Learn More
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="user/pets.php" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-paw me-2"></i>View All Pets
            </a>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="my-5 py-5 bg-light rounded">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="text-primary-custom">How It Works</h2>
                <p class="lead">Simple steps to find your new best friend</p>
            </div>
            
            <div class="row">
                <div class="col-md-3 text-center mb-4">
                    <div class="mb-3">
                        <i class="fas fa-user-plus fa-3x text-secondary-custom"></i>
                    </div>
                    <h5>1. Register</h5>
                    <p>Create your account to start browsing pets</p>
                </div>
                <div class="col-md-3 text-center mb-4">
                    <div class="mb-3">
                        <i class="fas fa-search fa-3x text-secondary-custom"></i>
                    </div>
                    <h5>2. Browse</h5>
                    <p>Find pets that match your preferences</p>
                </div>
                <div class="col-md-3 text-center mb-4">
                    <div class="mb-3">
                        <i class="fas fa-heart fa-3x text-secondary-custom"></i>
                    </div>
                    <h5>3. Adopt</h5>
                    <p>Choose your perfect companion</p>
                </div>
                <div class="col-md-3 text-center mb-4">
                    <div class="mb-3">
                        <i class="fas fa-home fa-3x text-secondary-custom"></i>
                    </div>
                    <h5>4. Take Home</h5>
                    <p>Visit our store to complete the adoption</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action Section -->
    <?php if (!isLoggedIn()): ?>
    <section class="my-5 text-center">
        <div class="card bg-primary-custom text-white">
            <div class="card-body py-5">
                <h2>Ready to Find Your New Best Friend?</h2>
                <p class="lead">Join our community and start your pet adoption journey today!</p>
                <a href="auth/register.php" class="btn btn-light btn-lg me-3">
                    <i class="fas fa-user-plus me-2"></i>Register Now
                </a>
                <a href="user/pets.php" class="btn btn-outline-light btn-lg">
                    <i class="fas fa-paw me-2"></i>Browse Pets
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
