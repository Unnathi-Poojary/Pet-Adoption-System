<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Require user login
requireLogin();

$page_title = 'My Dashboard';
$current_user = getCurrentUser($pdo);

// Get user's adoptions
$adoptions_stmt = $pdo->prepare("
    SELECT a.*, p.name as pet_name, p.species, p.breed, p.image_url, p.age, p.gender, p.size
    FROM adoptions a 
    JOIN pets p ON a.pet_id = p.id 
    WHERE a.user_id = ? 
    ORDER BY a.adoption_date DESC
");
$adoptions_stmt->execute([$_SESSION['user_id']]);
$adoptions = $adoptions_stmt->fetchAll();

// Get statistics
$stats_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_adoptions,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_adoptions,
        SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed_adoptions,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_adoptions
    FROM adoptions 
    WHERE user_id = ?
");
$stats_stmt->execute([$_SESSION['user_id']]);
$stats = $stats_stmt->fetch();

include '../includes/header.php';
?>

<div class="container">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="dashboard-card">
                <h2>Welcome back, <?php echo htmlspecialchars($current_user['full_name']); ?>!</h2>
                <p class="mb-0">Manage your pet adoptions and profile information</p>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number"><?php echo $stats['total_adoptions']; ?></div>
                <h6>Total Adoptions</h6>
                <p class="text-muted mb-0">All time</p>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number text-warning"><?php echo $stats['pending_adoptions']; ?></div>
                <h6>Pending</h6>
                <p class="text-muted mb-0">Awaiting visit</p>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number text-info"><?php echo $stats['confirmed_adoptions']; ?></div>
                <h6>Confirmed</h6>
                <p class="text-muted mb-0">Ready for pickup</p>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stats-card">
                <div class="stats-number text-success"><?php echo $stats['completed_adoptions']; ?></div>
                <h6>Completed</h6>
                <p class="text-muted mb-0">Happy families</p>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- My Adoptions -->
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-heart me-2"></i>My Adoptions
                    </h5>
                    <a href="pets.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus me-1"></i>Adopt More Pets
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($adoptions)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                            <h5>No adoptions yet</h5>
                            <p class="text-muted">Start your pet adoption journey today!</p>
                            <a href="pets.php" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Browse Available Pets
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Pet</th>
                                        <th>Details</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($adoptions as $adoption): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php
                                                    // Handle adoption image path
                                                    $adoptionImagePath = $adoption['image_url'];
                                                    if ($adoptionImagePath && !str_starts_with($adoptionImagePath, 'http')) {
                                                        $adoptionImagePath = '../' . $adoptionImagePath;
                                                    }

                                                    // Fallback for adoption
                                                    $adoptionFallback = 'https://images.unsplash.com/photo-1601758228041-f3b2795255f1?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80';
                                                    if ($adoption['species'] === 'dog') {
                                                        $adoptionFallback = 'https://images.unsplash.com/photo-1552053831-71594a27632d?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80';
                                                    } elseif ($adoption['species'] === 'cat') {
                                                        $adoptionFallback = 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80';
                                                    }

                                                    $finalAdoptionImageUrl = $adoptionImagePath ?: $adoptionFallback;
                                                    ?>
                                                    <img src="<?php echo htmlspecialchars($finalAdoptionImageUrl); ?>"
                                                         class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;"
                                                         alt="<?php echo htmlspecialchars($adoption['pet_name']); ?>"
                                                         onerror="this.src='<?php echo $adoptionFallback; ?>'">
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($adoption['pet_name']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($adoption['breed']); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($adoption['species']); ?> • 
                                                    <?php echo $adoption['gender']; ?> • 
                                                    <?php echo formatAge($adoption['age']); ?> • 
                                                    <?php echo $adoption['size']; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <small><?php echo formatDate($adoption['adoption_date']); ?></small>
                                            </td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                switch ($adoption['status']) {
                                                    case 'Pending':
                                                        $status_class = 'warning';
                                                        break;
                                                    case 'Confirmed':
                                                        $status_class = 'info';
                                                        break;
                                                    case 'Completed':
                                                        $status_class = 'success';
                                                        break;
                                                    case 'Cancelled':
                                                        $status_class = 'danger';
                                                        break;
                                                    default:
                                                        $status_class = 'secondary';
                                                }
                                                ?>
                                                <span class="badge bg-<?php echo $status_class; ?>">
                                                    <?php echo $adoption['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="pet_details.php?id=<?php echo $adoption['pet_id']; ?>" 
                                                       class="btn btn-outline-primary btn-sm" 
                                                       data-bs-toggle="tooltip" title="View Pet Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if ($adoption['status'] == 'Pending'): ?>
                                                        <button class="btn btn-outline-info btn-sm" 
                                                                data-bs-toggle="tooltip" title="Contact Store">
                                                            <i class="fas fa-phone"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Profile Information -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-user me-2"></i>Profile Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label text-muted">Full Name</label>
                        <p class="mb-0"><?php echo htmlspecialchars($current_user['full_name']); ?></p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Email</label>
                        <p class="mb-0"><?php echo htmlspecialchars($current_user['email']); ?></p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Phone</label>
                        <p class="mb-0"><?php echo htmlspecialchars($current_user['phone'] ?: 'Not provided'); ?></p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Address</label>
                        <p class="mb-0"><?php echo htmlspecialchars($current_user['address'] ?: 'Not provided'); ?></p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Member Since</label>
                        <p class="mb-0"><?php echo formatDate($current_user['created_at']); ?></p>
                    </div>
                    <button class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <i class="fas fa-edit me-2"></i>Edit Profile
                    </button>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="pets.php" class="btn btn-primary">
                            <i class="fas fa-search me-2"></i>Browse Pets
                        </a>
                        <a href="../index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-home me-2"></i>Back to Home
                        </a>
                        <a href="../auth/logout.php" class="btn btn-outline-danger">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="update_profile.php">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" 
                               value="<?php echo htmlspecialchars($current_user['full_name']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($current_user['phone']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($current_user['address']); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
