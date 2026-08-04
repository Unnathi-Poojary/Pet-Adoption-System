<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Require admin login
requireAdminLogin();

$page_title = 'Admin Dashboard';
$current_admin = getCurrentAdmin($pdo);

// Get statistics
$stats_stmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM pets) as total_pets,
        (SELECT COUNT(*) FROM pets WHERE is_available = 1) as available_pets,
        (SELECT COUNT(*) FROM pets WHERE is_available = 0) as adopted_pets,
        (SELECT COUNT(*) FROM pets WHERE is_registered = 1) as registered_pets,
        (SELECT COUNT(*) FROM pets WHERE is_registered = 0) as non_registered_pets,
        (SELECT COUNT(*) FROM adoptions) as total_adoptions,
        (SELECT COUNT(*) FROM adoptions WHERE status = 'Pending') as pending_adoptions,
        (SELECT COUNT(*) FROM adoptions WHERE status = 'Completed') as completed_adoptions,
        (SELECT COUNT(*) FROM users) as total_users
");
$stats_stmt->execute();
$stats = $stats_stmt->fetch();

// Get recent adoptions
$recent_adoptions_stmt = $pdo->prepare("
    SELECT a.*, u.full_name as user_name, u.email as user_email, p.name as pet_name, p.species, p.breed
    FROM adoptions a
    JOIN users u ON a.user_id = u.id
    JOIN pets p ON a.pet_id = p.id
    ORDER BY a.adoption_date DESC
    LIMIT 5
");
$recent_adoptions_stmt->execute();
$recent_adoptions = $recent_adoptions_stmt->fetchAll();

// Get pets needing attention (pending adoptions)
$pending_pets_stmt = $pdo->prepare("
    SELECT p.*, a.id as adoption_id, a.adoption_date, u.full_name as adopter_name, u.phone as adopter_phone
    FROM pets p
    JOIN adoptions a ON p.id = a.pet_id
    JOIN users u ON a.user_id = u.id
    WHERE a.status = 'Pending'
    ORDER BY a.adoption_date ASC
");
$pending_pets_stmt->execute();
$pending_pets = $pending_pets_stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Admin Header -->
    <div class="admin-header">
        <div class="container">
            <h1><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</h1>
            <p class="mb-0">Welcome back, <?php echo htmlspecialchars($current_admin['full_name']); ?></p>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card">
                    <div class="stats-number text-primary"><?php echo $stats['total_pets']; ?></div>
                    <h6>Total Pets</h6>
                    <p class="text-muted mb-0">In system</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card">
                    <div class="stats-number text-success"><?php echo $stats['available_pets']; ?></div>
                    <h6>Available</h6>
                    <p class="text-muted mb-0">Ready for adoption</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card">
                    <div class="stats-number text-info"><?php echo $stats['adopted_pets']; ?></div>
                    <h6>Adopted</h6>
                    <p class="text-muted mb-0">Found homes</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card">
                    <div class="stats-number text-warning"><?php echo $stats['pending_adoptions']; ?></div>
                    <h6>Pending</h6>
                    <p class="text-muted mb-0">Need attention</p>
                </div>
            </div>
        </div>

        <!-- Registration Status -->
        <div class="row mb-4">
            <div class="col-lg-6 mb-3">
                <div class="stats-card">
                    <div class="stats-number text-success"><?php echo $stats['registered_pets']; ?></div>
                    <h6>Registered Pets</h6>
                    <p class="text-muted mb-0">Officially registered</p>
                </div>
            </div>
            <div class="col-lg-6 mb-3">
                <div class="stats-card">
                    <div class="stats-number text-danger"><?php echo $stats['non_registered_pets']; ?></div>
                    <h6>Non-Registered Pets</h6>
                    <p class="text-muted mb-0">Need registration</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Pending Adoptions -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-clock me-2"></i>Pending Adoptions
                        </h5>
                        <a href="adoptions.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-eye me-1"></i>View All
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pending_pets)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                <p class="text-muted mb-0">No pending adoptions</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Pet</th>
                                            <th>Adopter</th>
                                            <th>Date</th>
                                            <th>Contact</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pending_pets as $pet): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($pet['name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($pet['species'] . ' - ' . $pet['breed']); ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($pet['adopter_name']); ?></td>
                                                <td>
                                                    <small><?php echo formatDate($pet['adoption_date']); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($pet['adopter_phone']): ?>
                                                        <a href="tel:<?php echo htmlspecialchars($pet['adopter_phone']); ?>" class="btn btn-outline-primary btn-sm">
                                                            <i class="fas fa-phone"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">No phone</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="pets.php?id=<?php echo $pet['id']; ?>" class="btn btn-outline-info btn-sm">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <button class="btn btn-outline-success btn-sm" onclick="updateAdoptionStatus(<?php echo $pet['adoption_id']; ?>, 'confirmed')">
                                                            <i class="fas fa-check"></i>
                                                        </button>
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

            <!-- Quick Actions -->
            <div class="col-lg-4">
                <div class="admin-sidebar">
                    <h5 class="mb-3">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h5>
                    <nav class="nav flex-column">
                        <a class="nav-link" href="pets.php">
                            <i class="fas fa-dog me-2"></i>Manage Pets
                        </a>
                        <a class="nav-link" href="adoptions.php">
                            <i class="fas fa-heart me-2"></i>View Adoptions
                        </a>
                        <a class="nav-link" href="pets.php?filter=non_registered">
                            <i class="fas fa-exclamation-triangle me-2"></i>Non-Registered Pets
                        </a>
                        <a class="nav-link" href="pets.php?filter=available">
                            <i class="fas fa-check-circle me-2"></i>Available Pets
                        </a>
                        <a class="nav-link" href="../index.php">
                            <i class="fas fa-home me-2"></i>View Website
                        </a>
                        <a class="nav-link text-danger" href="../auth/logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a>
                    </nav>
                </div>

                <!-- Recent Activity -->
                <!-- <div class="card mt-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-history me-2"></i>Recent Adoptions
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_adoptions)): ?>
                            <p class="text-muted mb-0">No recent adoptions</p>
                        <?php else: ?>
                            <?php foreach ($recent_adoptions as $adoption): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <small class="fw-bold"><?php echo htmlspecialchars($adoption['pet_name']); ?></small><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($adoption['user_name']); ?></small>
                                    </div>
                                    <small class="text-muted"><?php echo formatDate($adoption['adoption_date']); ?></small>
                                </div>
                                <?php if (!$loop->last): ?><hr class="my-2"><?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div> -->
            </div>
        </div>

        <!-- System Overview -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>System Overview
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <h4 class="text-primary"><?php echo $stats['total_users']; ?></h4>
                                <p class="text-muted">Registered Users</p>
                            </div>
                            <div class="col-md-3">
                                <h4 class="text-success"><?php echo $stats['completed_adoptions']; ?></h4>
                                <p class="text-muted">Successful Adoptions</p>
                            </div>
                            <div class="col-md-3">
                                <h4 class="text-info"><?php echo $stats['registered_pets']; ?></h4>
                                <p class="text-muted">Registered Pets</p>
                            </div>
                            <div class="col-md-3">
                                <h4 class="text-warning"><?php echo $stats['non_registered_pets']; ?></h4>
                                <p class="text-muted">Need Registration</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateAdoptionStatus(adoptionId, status) {
    let message = '';
    switch(status) {
        case 'confirmed':
            message = 'Mark this adoption as confirmed? The adopter will be notified.';
            break;
        case 'completed':
            message = 'Mark this adoption as completed?';
            break;
        case 'cancelled':
            message = 'Cancel this adoption? The pet will become available again.';
            break;
        default:
            message = 'Update this adoption status?';
    }

    if (confirm(message)) {
        window.location.href = 'update_adoption.php?id=' + adoptionId + '&status=' + status;
    }
}
</script>

<?php include '../includes/footer.php'; ?>
