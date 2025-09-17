<?php
// Volunteer signups management page for CommunityLink admin
// This page allows admin to view, update status, and delete public volunteer signups

require_once '../authentication/auth.php';
require_once '../connection/connection.php';

// Make sure only admin users can access this page
requireAdmin();

// Connect to database
$database = new Database();
$db = $database->getConnection();

// Get the action from URL (list, add, edit, view, delete)
$action = $_GET['action'] ?? 'list';
$message = '';
$error = '';

// Handle form submissions (POST requests)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($action == 'update_status') {
        // Get form data and clean it
        $signup_id = $_POST['signup_id'] ?? '';
        $new_status = $_POST['status'] ?? '';
        
        if (empty($signup_id) || empty($new_status)) {
            $error = 'Missing required information.';
        } elseif (!is_numeric($signup_id) || $signup_id <= 0) {
            $error = 'Invalid signup ID.';
        } elseif (!in_array($new_status, ['pending', 'hired', 'declined'])) {
            $error = 'Invalid status value.';
        } else {
            try {
                // If status is being changed to 'hired', create a volunteer record
                if ($new_status === 'hired') {
                    // First, get the signup data
                    $query = "SELECT * FROM volunteer_signups WHERE signup_id = :signup_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':signup_id', $signup_id);
                    $stmt->execute();
                    $signup_data = $stmt->fetch();
                    
                    if ($signup_data) {
                        // Create volunteer record
                        $volunteer_query = "INSERT INTO volunteers (full_name, email, phone, skills, profile_picture, status) VALUES (:full_name, :email, :phone, :skills, :profile_picture, 'active')";
                        $volunteer_stmt = $db->prepare($volunteer_query);
                        $volunteer_stmt->bindParam(':full_name', $signup_data['full_name']);
                        $volunteer_stmt->bindParam(':email', $signup_data['email']);
                        $volunteer_stmt->bindParam(':phone', $signup_data['phone']);
                        $volunteer_stmt->bindParam(':skills', $signup_data['skills']);
                        $volunteer_stmt->bindParam(':profile_picture', $signup_data['profile_picture']);
                        $volunteer_stmt->execute();
                        
                        $message = 'Volunteer hired successfully! A new volunteer record has been created.';
                    } else {
                        $error = 'Signup data not found.';
                    }
                }
                
                // Update the signup status
                $query = "UPDATE volunteer_signups SET status = :status WHERE signup_id = :signup_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':status', $new_status);
                $stmt->bindParam(':signup_id', $signup_id);
                $stmt->execute();
                
                if ($new_status !== 'hired') {
                    $message = 'Volunteer signup status updated successfully!';
                }
                
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    } elseif ($action == 'delete') {
        $signup_id = $_POST['signup_id'] ?? '';
        
        if (empty($signup_id)) {
            $error = 'Missing signup ID.';
        } elseif (!is_numeric($signup_id) || $signup_id <= 0) {
            $error = 'Invalid signup ID.';
        } else {
            try {
                // Get profile picture filename before deleting
                $query = "SELECT profile_picture FROM volunteer_signups WHERE signup_id = :signup_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':signup_id', $signup_id);
                $stmt->execute();
                $signup = $stmt->fetch();
                
                // Delete from database             
                $query = "DELETE FROM volunteer_signups WHERE signup_id = :signup_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':signup_id', $signup_id);
                $stmt->execute();

                // Remove profile picture file if it exists
                if ($signup && $signup['profile_picture']) {
                    $file_path = '../volunteer_profiles/' . $signup['profile_picture'];
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                }
                
                $message = 'Volunteer signup deleted successfully!';
                
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Get search and filter parameters
$search = trim($_GET['search'] ?? '');
$status_filter = $_GET['status'] ?? '';

// Validate search input
if (strlen($search) > 100) {
    $error = 'Search term must be 100 characters or less.';
    $search = '';
}

$search_where = '';
$search_params = [];


if (!empty($search) || !empty($status_filter)) {
    $conditions = [];
    if (!empty($search)) {
        $conditions[] = "(vs.full_name LIKE :search OR vs.email LIKE :search OR vs.skills LIKE :search OR vs.interests LIKE :search)";
        $search_params[':search'] = "%$search%";
    }
    if (!empty($status_filter)) {
        $conditions[] = "vs.status = :status";
        $search_params[':status'] = $status_filter;
    }
    $search_where = "WHERE " . implode(' AND ', $conditions);
}

// Get volunteer signups list (only pending and declined signups)
$signups = [];
try {
    // Build the WHERE clause - always exclude hired signups
    $conditions = ["vs.status IN ('pending', 'declined')"];
    if (!empty($search_where)) {
        // Remove the initial "WHERE" from search_where and add conditions
        $search_conditions = str_replace('WHERE ', '', $search_where);
        $conditions[] = $search_conditions;
    }
    $final_where = "WHERE " . implode(' AND ', $conditions);
    
    // Get volunteer signups (exclude hired ones since they're now in volunteers table)
    $query = "SELECT vs.* FROM volunteer_signups vs 
              $final_where 
              ORDER BY vs.created_at DESC";
    $stmt = $db->prepare($query);
    foreach ($search_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $signups = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Get signup details for viewing
$signup = null;
if ($action == 'view' && isset($_GET['id'])) {
    try {
        $query = "SELECT * FROM volunteer_signups WHERE signup_id = :signup_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':signup_id', $_GET['id']);
        $stmt->execute();
        $signup = $stmt->fetch();
        if (!$signup) {
            $error = 'Volunteer signup not found.';
            $action = 'list';
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Volunteer Signups Management - CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 145vh;
            background: #343a40;
            width: 250px;
        }
        .sidebar .nav-link { color: #adb5bd; padding: 0.75rem 1rem; border-radius: 0.375rem; margin: 0.25rem 0; }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active { color: #fff; background: #495057; }
        .sidebar .nav-link i { width: 20px; margin-right: 10px; }
        .main-content { padding: 20px; }
        .table thead th { vertical-align: middle; }
        .status-badge {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar p-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white">
                            <i class="fas fa-hands-helping me-2"></i>CommunityLink
                        </h4>
                    </div>
                    <nav class="nav flex-column">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>Dashboard
                        </a>
                        <a class="nav-link" href="events.php">
                            <i class="fas fa-calendar-alt"></i>Events
                        </a>
                        <a class="nav-link" href="volunteers.php">
                            <i class="fas fa-users"></i>Volunteers
                        </a>
                        <a class="nav-link active" href="volunteer-signups.php">
                            <i class="fas fa-user-plus"></i>Volunteer Signups
                        </a>
                        <a class="nav-link" href="organisations.php">
                            <i class="fas fa-handshake"></i>Organizations
                        </a>
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-user-cog"></i>Users
                        </a>
                        <a class="nav-link" href="messages.php">
                            <i class="fas fa-envelope"></i>Messages
                        </a>
                        <hr class="text-muted">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main content -->
            <div class="col-md-9 col-lg-10">
                <div class="main-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1>Volunteer Signups Management</h1>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>

                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($action == 'list'): ?>
                    <!-- Volunteer Signups List -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Volunteer Applications</h5>
                        </div>
                        <div class="card-body">
                            <!-- Search and Filters -->
                            <form class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label for="search" class="visually-hidden">Search volunteer signups</label>
                                    <input type="text" class="form-control" id="search" name="search" placeholder="Search signups..." 
                                            value="<?php echo htmlspecialchars($search); ?>" maxlength="100">
                                </div>
                                <div class="col-md-3">
                                    <label for="status" class="visually-hidden">Filter by status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Statuses</option>
                                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="hired" <?php echo $status_filter == 'hired' ? 'selected' : ''; ?>>Hired</option>
                                        <option value="declined" <?php echo $status_filter == 'declined' ? 'selected' : ''; ?>>Declined</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-outline-primary">
                                        Filter
                                    </button>
                                    <?php if ($search || $status_filter): ?>
                                        <a href="volunteer-signups.php" class="btn btn-outline-secondary ms-2">Clear</a>
                                    <?php endif; ?>
                                </div>
                            </form>

                            <?php if (empty($signups)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No volunteer signups found</h5>
                                    <p class="text-muted">No volunteer applications match your search criteria.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover" id="signupsTable">
                                        <thead>
                                            <tr>
                                                <th>Photo</th>
                                                <th>Name</th>
                                                <th style="min-width: 230px;">Contact</th>
                                                <th>Skills</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($signups as $signup): ?>
                                                <tr>
                                                    <td>
                                                    <?php if ($signup['profile_picture'] && file_exists('../volunteer_profiles/' . $signup['profile_picture'])): ?>
                                                            <img src="../volunteer_profiles/<?php echo htmlspecialchars($signup['profile_picture']); ?>" 
                                                                 alt="Profile" class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                                                        <?php else: ?>
                                                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" 
                                                                 style="width: 40px; height: 40px;">
                                                                <i class="fas fa-user text-white"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($signup['full_name']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <div class="text-truncate"><i class="fas fa-envelope me-2"></i><span class="align-middle"><?php echo htmlspecialchars($signup['email']); ?></span></div>
                                                        <div class="text-truncate"><i class="fas fa-phone me-2"></i><span class="align-middle"><?php echo htmlspecialchars($signup['phone']); ?></span></div>
                                                    </td>
                                                    <td>
                                                        <?php if ($signup['skills']): ?>
                                                            <small><?php echo htmlspecialchars(substr($signup['skills'], 0, 100)) . (strlen($signup['skills']) > 100 ? '...' : ''); ?></small>
                                                        <?php else: ?>
                                                            <span class="text-muted">No skills listed</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $status_colors = [
                                                            'pending' => 'warning',
                                                            'hired' => 'success',
                                                            'declined' => 'danger'
                                                        ];
                                                        $status_color = $status_colors[$signup['status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?php echo $status_color; ?>">
                                                            <?php echo ucfirst($signup['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <small><?php echo date('M j, Y', strtotime($signup['created_at'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm" role="group">
                                                            <a href="?action=view&id=<?php echo $signup['signup_id']; ?>" 
                                                               class="btn btn-outline-primary" title="View Details">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <button type="button" class="btn btn-outline-warning" 
                                                                    onclick="showStatusModal(<?php echo $signup['signup_id']; ?>, '<?php echo $signup['status']; ?>')" 
                                                                    title="Update Status">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-outline-danger" 
                                                                    onclick="confirmDelete(<?php echo $signup['signup_id']; ?>)" 
                                                                    title="Delete">
                                                                <i class="fas fa-trash"></i>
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

                <?php elseif ($action == 'view'): ?>
                    <!-- View Signup Details -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Volunteer Application Details</h5>
                            <a href="volunteer-signups.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to List
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if ($signup): ?>
                                <div class="row">
                                    <div class="col-md-4">
                                        <h6>Profile Picture</h6>
                                        <?php if ($signup['profile_picture']): ?>
                                            <img src="../volunteer_profiles/<?php echo htmlspecialchars($signup['profile_picture']); ?>" 
                                                 alt="Profile" class="img-fluid rounded" style="max-width: 200px;">
                                        <?php else: ?>
                                            <div class="bg-secondary rounded d-flex align-items-center justify-content-center" 
                                                 style="width: 200px; height: 200px;">
                                                <i class="fas fa-user fa-4x text-white"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-4">
                                        <h6>Personal Information</h6>
                                        <p><strong>Name:</strong> <?php echo htmlspecialchars($signup['full_name']); ?></p>
                                        <p><strong>Email:</strong> <?php echo htmlspecialchars($signup['email']); ?></p>
                                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($signup['phone']); ?></p>
                                        <p><strong>Status:</strong> 
                                            <?php
                                                $status_colors = [
                                                    'pending' => 'warning',
                                                    'hired' => 'success',
                                                    'declined' => 'danger'
                                                ];
                                                $status_color = $status_colors[$signup['status']] ?? 'secondary';
                                                ?>
                                            <span class="badge bg-<?php echo $status_color; ?>">
                                                <?php echo ucfirst($signup['status']); ?>
                                            </span>
                                        </p>
                                        <p><strong>Application Date:</strong> <?php echo date('F j, Y \a\t g:i A', strtotime($signup['created_at'])); ?></p>
                                    </div>
                                    <div class="col-md-4">
                                        <h6>Skills & Interests</h6>
                                        <p><strong>Skills:</strong> <?php echo $signup['skills'] ? htmlspecialchars($signup['skills']) : '<span class="text-muted">Not specified</span>'; ?></p>
                                        <p><strong>Areas of Interest:</strong> <?php echo $signup['interests'] ? htmlspecialchars($signup['interests']) : '<span class="text-muted">Not specified</span>'; ?></p>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <h6>Motivation Message</h6>
                                    <div class="border rounded p-3 bg-light">
                                        <?php echo $signup['message'] ? nl2br(htmlspecialchars($signup['message'])) : '<span class="text-muted">No message provided</span>'; ?>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <button type="button" class="btn btn-warning" 
                                            onclick="showStatusModal(<?php echo $signup['signup_id']; ?>, '<?php echo $signup['status']; ?>')">
                                        <i class="fas fa-edit me-2"></i>Update Status
                                    </button>
                                    <button type="button" class="btn btn-danger" 
                                            onclick="confirmDelete(<?php echo $signup['signup_id']; ?>)">
                                        <i class="fas fa-trash me-2"></i>Delete Application
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle me-2"></i>Volunteer signup not found.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Application Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="?action=update_status">
                    <div class="modal-body">
                        <input type="hidden" name="signup_id" id="statusSignupId">
                        <div class="mb-3">
                            <label for="status" class="form-label">New Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="pending">Pending</option>
                                <option value="hired">Hired</option>
                                <option value="declined">Declined</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this volunteer application? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="?action=delete" style="display: inline;">
                        <input type="hidden" name="signup_id" id="deleteSignupId">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#signupsTable').DataTable({
                pageLength: 25,
                order: [[5, 'desc']], // Sort by date descending
                dom: 'rtip', // Remove search and length controls
                language: {
                    info: "Showing _START_ to _END_ of _TOTAL_ signups"
                }
            });
        });

        function showStatusModal(signupId, currentStatus) {
            document.getElementById('statusSignupId').value = signupId;
            document.getElementById('status').value = currentStatus;
            new bootstrap.Modal(document.getElementById('statusModal')).show();
        }

        function confirmDelete(signupId) {
            document.getElementById('deleteSignupId').value = signupId;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
</body>
</html>