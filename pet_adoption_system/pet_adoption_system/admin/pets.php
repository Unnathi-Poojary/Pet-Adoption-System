<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Require admin login
requireAdminLogin();

$page_title = 'Manage Pets - Admin';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && isset($_POST['pet_id'])) {
        $pet_id = (int)$_POST['pet_id'];
        $action = $_POST['action'];
        
        switch ($action) {
            case 'mark_sold':
                $stmt = $pdo->prepare("UPDATE pets SET is_available = 0 WHERE id = ?");
                $stmt->execute([$pet_id]);
                setFlashMessage('Pet marked as sold successfully.', 'success');
                break;
                
            case 'mark_available':
                $stmt = $pdo->prepare("UPDATE pets SET is_available = 1 WHERE id = ?");
                $stmt->execute([$pet_id]);
                setFlashMessage('Pet marked as available successfully.', 'success');
                break;
                
            case 'toggle_registration':
                $stmt = $pdo->prepare("UPDATE pets SET is_registered = NOT is_registered WHERE id = ?");
                $stmt->execute([$pet_id]);
                setFlashMessage('Pet registration status updated successfully.', 'success');
                break;
        }
        
        header('Location: pets.php');
        exit();
    }
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query based on filters
$where_conditions = [];
$params = [];

switch ($filter) {
    case 'available':
        $where_conditions[] = 'is_available = 1';
        break;
    case 'sold':
        $where_conditions[] = 'is_available = 0';
        break;
    case 'registered':
        $where_conditions[] = 'is_registered = 1';
        break;
    case 'non_registered':
        $where_conditions[] = 'is_registered = 0';
        break;
}

if (!empty($search)) {
    $where_conditions[] = '(name LIKE ? OR breed LIKE ? OR species LIKE ?)';
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
$query = "SELECT * FROM pets $where_clause ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$pets = $stmt->fetchAll();

// Get counts for filter tabs
$counts_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN is_available = 1 THEN 1 ELSE 0 END) as available,
        SUM(CASE WHEN is_available = 0 THEN 1 ELSE 0 END) as sold,
        SUM(CASE WHEN is_registered = 1 THEN 1 ELSE 0 END) as registered,
        SUM(CASE WHEN is_registered = 0 THEN 1 ELSE 0 END) as non_registered
    FROM pets
");
$counts_stmt->execute();
$counts = $counts_stmt->fetch();

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Admin Header -->
    <div class="admin-header">
        <div class="container">
            <h1><i class="fas fa-dog me-2"></i>Manage Pets</h1>
            <p class="mb-0">View and manage all pets in the system</p>
        </div>
    </div>

    <div class="container">
        <?php displayFlashMessage(); ?>

        <!-- Filter Tabs -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs">
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($filter == 'all') ? 'active' : ''; ?>" href="?filter=all">
                                    All Pets <span class="badge bg-secondary ms-1"><?php echo $counts['total']; ?></span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($filter == 'available') ? 'active' : ''; ?>" href="?filter=available">
                                    Available <span class="badge bg-success ms-1"><?php echo $counts['available']; ?></span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($filter == 'sold') ? 'active' : ''; ?>" href="?filter=sold">
                                    Sold <span class="badge bg-info ms-1"><?php echo $counts['sold']; ?></span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($filter == 'registered') ? 'active' : ''; ?>" href="?filter=registered">
                                    Registered <span class="badge bg-primary ms-1"><?php echo $counts['registered']; ?></span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($filter == 'non_registered') ? 'active' : ''; ?>" href="?filter=non_registered">
                                    Non-Registered <span class="badge bg-warning ms-1"><?php echo $counts['non_registered']; ?></span>
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <!-- Search Form -->
                        <form method="GET" action="" class="row g-3">
                            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                            <div class="col-md-8">
                                <input type="text" class="form-control" name="search" 
                                       placeholder="Search by name, breed, or species..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-4">
                                <div class="d-grid gap-2 d-md-flex">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-1"></i>Search
                                    </button>
                                    <a href="?filter=<?php echo htmlspecialchars($filter); ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Clear
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pets Table -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>Pets List
                        </h5>
                        <span class="badge bg-info"><?php echo count($pets); ?> pet(s) found</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pets)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h5>No pets found</h5>
                                <p class="text-muted">Try adjusting your filters or search criteria.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Pet</th>
                                            <th>Details</th>
                                            <th>Health</th>
                                            <th>Status</th>
                                            <th>Registration</th>
                                            <th>Added</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pets as $pet): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo $pet['image_url'] ?: 'https://images.unsplash.com/photo-1601758228041-f3b2795255f1?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80'; ?>" 
                                                             class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover;" 
                                                             alt="<?php echo htmlspecialchars($pet['name']); ?>">
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($pet['name']); ?></strong><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($pet['breed']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <small>
                                                        <strong>Species:</strong> <?php echo htmlspecialchars($pet['species']); ?><br>
                                                        <strong>Gender:</strong> <?php echo $pet['gender']; ?><br>
                                                        <strong>Age:</strong> <?php echo formatAge($pet['age']); ?><br>
                                                        <strong>Size:</strong> <?php echo $pet['size']; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info mb-1"><?php echo htmlspecialchars($pet['health_status'] ?: 'Good'); ?></span><br>
                                                    <span class="badge bg-<?php echo ($pet['vaccination_status'] == 'Complete') ? 'success' : (($pet['vaccination_status'] == 'Partial') ? 'warning' : 'secondary'); ?>">
                                                        <?php echo $pet['vaccination_status']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($pet['is_available']): ?>
                                                        <span class="badge bg-success">Available</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Sold/Adopted</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($pet['is_registered']): ?>
                                                        <span class="badge bg-primary">Registered</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning">Not Registered</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <small><?php echo formatDate($pet['created_at']); ?></small>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="../user/pet_details.php?id=<?php echo $pet['id']; ?>" 
                                                           class="btn btn-outline-info" target="_blank"
                                                           data-bs-toggle="tooltip" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        
                                                        <!-- Availability Toggle -->
                                                        <?php if ($pet['is_available']): ?>
                                                            <button class="btn btn-outline-warning" 
                                                                    onclick="updatePetStatus(<?php echo $pet['id']; ?>, 'mark_sold')"
                                                                    data-bs-toggle="tooltip" title="Mark as Sold">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        <?php else: ?>
                                                            <button class="btn btn-outline-success" 
                                                                    onclick="updatePetStatus(<?php echo $pet['id']; ?>, 'mark_available')"
                                                                    data-bs-toggle="tooltip" title="Mark as Available">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        
                                                        <!-- Registration Toggle -->
                                                        <button class="btn btn-outline-<?php echo $pet['is_registered'] ? 'danger' : 'primary'; ?>" 
                                                                onclick="updatePetStatus(<?php echo $pet['id']; ?>, 'toggle_registration')"
                                                                data-bs-toggle="tooltip" title="Toggle Registration">
                                                            <i class="fas fa-<?php echo $pet['is_registered'] ? 'user-times' : 'user-check'; ?>"></i>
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
        </div>

        <!-- Back to Dashboard -->
        <div class="row mt-4">
            <div class="col-12 text-center">
                <a href="dashboard.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Hidden form for pet status updates -->
<form id="updateForm" method="POST" style="display: none;">
    <input type="hidden" name="pet_id" id="petId">
    <input type="hidden" name="action" id="action">
</form>

<script>
function updatePetStatus(petId, action) {
    let message = '';
    switch(action) {
        case 'mark_sold':
            message = 'Mark this pet as sold/adopted?';
            break;
        case 'mark_available':
            message = 'Mark this pet as available for adoption?';
            break;
        case 'toggle_registration':
            message = 'Toggle registration status for this pet?';
            break;
    }
    
    if (confirm(message)) {
        document.getElementById('petId').value = petId;
        document.getElementById('action').value = action;
        document.getElementById('updateForm').submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?>
