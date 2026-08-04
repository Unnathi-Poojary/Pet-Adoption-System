<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Require admin login
requireAdminLogin();

$page_title = 'View Adoptions - Admin';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['adoption_id']) && isset($_POST['new_status'])) {
    $adoption_id = (int)$_POST['adoption_id'];
    $new_status = $_POST['new_status'];
    
    $valid_statuses = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $pdo->prepare("UPDATE adoptions SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $adoption_id]);
        setFlashMessage("Adoption status updated to {$new_status}.", 'success');
    }
    
    header('Location: adoptions.php');
    exit();
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query based on filters
$where_conditions = [];
$params = [];

if ($status_filter !== 'all') {
    $where_conditions[] = 'a.status = ?';
    $params[] = $status_filter;
}

if (!empty($search)) {
    $where_conditions[] = '(u.full_name LIKE ? OR u.email LIKE ? OR p.name LIKE ? OR p.breed LIKE ?)';
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$query = "
    SELECT a.*, u.full_name as user_name, u.email as user_email, u.phone as user_phone, u.address as user_address,
           p.name as pet_name, p.species, p.breed, p.age, p.gender, p.size, p.image_url
    FROM adoptions a
    JOIN users u ON a.user_id = u.id
    JOIN pets p ON a.pet_id = p.id
    $where_clause
    ORDER BY a.adoption_date DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$adoptions = $stmt->fetchAll();

// Get counts for filter tabs
$counts_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM adoptions
");
$counts_stmt->execute();
$counts = $counts_stmt->fetch();

include '../includes/header.php';
?>

<div class="container-fluid">
    <!-- Admin Header -->
    <div class="admin-header">
        <div class="container">
            <h1><i class="fas fa-heart me-2"></i>View Adoptions</h1>
            <p class="mb-0">Manage all adoption requests and track their progress</p>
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
                                <a class="nav-link <?php echo ($status_filter == 'all') ? 'active' : ''; ?>" href="?status=all">
                                    All Adoptions <span class="badge bg-secondary ms-1"><?php echo $counts['total']; ?></span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($status_filter == 'Pending') ? 'active' : ''; ?>" href="?status=Pending">
                                    Pending <span class="badge bg-warning ms-1"><?php echo $counts['pending']; ?></span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($status_filter == 'Confirmed') ? 'active' : ''; ?>" href="?status=Confirmed">
                                    Confirmed <span class="badge bg-info ms-1"><?php echo $counts['confirmed']; ?></span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($status_filter == 'Completed') ? 'active' : ''; ?>" href="?status=Completed">
                                    Completed <span class="badge bg-success ms-1"><?php echo $counts['completed']; ?></span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($status_filter == 'Cancelled') ? 'active' : ''; ?>" href="?status=Cancelled">
                                    Cancelled <span class="badge bg-danger ms-1"><?php echo $counts['cancelled']; ?></span>
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <!-- Search Form -->
                        <form method="GET" action="" class="row g-3">
                            <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                            <div class="col-md-8">
                                <input type="text" class="form-control" name="search" 
                                       placeholder="Search by adopter name, email, or pet name..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-4">
                                <div class="d-grid gap-2 d-md-flex">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-1"></i>Search
                                    </button>
                                    <a href="?status=<?php echo htmlspecialchars($status_filter); ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Clear
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Adoptions Table -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>Adoptions List
                        </h5>
                        <span class="badge bg-info"><?php echo count($adoptions); ?> adoption(s) found</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($adoptions)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                                <h5>No adoptions found</h5>
                                <p class="text-muted">Try adjusting your filters or search criteria.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Pet</th>
                                            <th>Adopter</th>
                                            <th>Contact</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Notes</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($adoptions as $adoption): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo $adoption['image_url'] ?: 'https://images.unsplash.com/photo-1601758228041-f3b2795255f1?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80'; ?>" 
                                                             class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;" 
                                                             alt="<?php echo htmlspecialchars($adoption['pet_name']); ?>">
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($adoption['pet_name']); ?></strong><br>
                                                            <small class="text-muted">
                                                                <?php echo htmlspecialchars($adoption['breed']); ?> • 
                                                                <?php echo $adoption['gender']; ?> • 
                                                                <?php echo formatAge($adoption['age']); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($adoption['user_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($adoption['user_email']); ?></small>
                                                </td>
                                                <td>
                                                    <?php if ($adoption['user_phone']): ?>
                                                        <a href="tel:<?php echo htmlspecialchars($adoption['user_phone']); ?>" class="btn btn-outline-primary btn-sm">
                                                            <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($adoption['user_phone']); ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">No phone</span>
                                                    <?php endif; ?>
                                                    <br>
                                                    <?php if ($adoption['user_address']): ?>
                                                        <small class="text-muted"><?php echo htmlspecialchars(substr($adoption['user_address'], 0, 30)) . '...'; ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <small><?php echo formatDateTime($adoption['adoption_date']); ?></small>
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
                                                    <?php if ($adoption['notes']): ?>
                                                        <button class="btn btn-outline-info btn-sm" 
                                                                data-bs-toggle="popover" 
                                                                data-bs-content="<?php echo htmlspecialchars($adoption['notes']); ?>"
                                                                title="Adoption Notes">
                                                            <i class="fas fa-sticky-note"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-muted">No notes</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button class="btn btn-outline-primary dropdown-toggle" 
                                                                type="button" data-bs-toggle="dropdown">
                                                            Update Status
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <?php if ($adoption['status'] !== 'Pending'): ?>
                                                                <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $adoption['id']; ?>, 'Pending')">
                                                                    <i class="fas fa-clock me-2"></i>Pending
                                                                </a></li>
                                                            <?php endif; ?>
                                                            <?php if ($adoption['status'] !== 'Confirmed'): ?>
                                                                <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $adoption['id']; ?>, 'Confirmed')">
                                                                    <i class="fas fa-check me-2"></i>Confirmed
                                                                </a></li>
                                                            <?php endif; ?>
                                                            <?php if ($adoption['status'] !== 'Completed'): ?>
                                                                <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $adoption['id']; ?>, 'Completed')">
                                                                    <i class="fas fa-heart me-2"></i>Completed
                                                                </a></li>
                                                            <?php endif; ?>
                                                            <?php if ($adoption['status'] !== 'Cancelled'): ?>
                                                                <li><a class="dropdown-item text-danger" href="#" onclick="updateStatus(<?php echo $adoption['id']; ?>, 'Cancelled')">
                                                                    <i class="fas fa-times me-2"></i>Cancelled
                                                                </a></li>
                                                            <?php endif; ?>
                                                        </ul>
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

<!-- Hidden form for status updates -->
<form id="statusUpdateForm" method="POST" style="display: none;">
    <input type="hidden" name="adoption_id" id="adoptionId">
    <input type="hidden" name="new_status" id="newStatus">
</form>

<script>
function updateStatus(adoptionId, newStatus) {
    if (confirm(`Update adoption status to ${newStatus}?`)) {
        document.getElementById('adoptionId').value = adoptionId;
        document.getElementById('newStatus').value = newStatus;
        document.getElementById('statusUpdateForm').submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?>
