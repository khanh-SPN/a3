<?php
// Organizations management page for CommunityLink admin
// This page allows admin to add, edit, delete, and view partner organizations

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
    if ($action == 'add' || $action == 'edit') {
        // Get form data and clean it
        $org_name = trim($_POST['org_name'] ?? '');
        $contact_person_full_name = trim($_POST['contact_person_full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        
        // Server-side validation
        if (empty($org_name) || empty($contact_person_full_name) || empty($email) || empty($phone)) {
            $error = 'Please fill in all required fields.';
        } elseif (strlen($org_name) > 200) {
            $error = 'Organization name must be 200 characters or less.';
        } elseif (strlen($contact_person_full_name) > 100) {
            $error = 'Contact person name must be 100 characters or less.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($email) > 100) {
            $error = 'Email must be 100 characters or less.';
        } elseif (strlen($phone) > 20) {
            $error = 'Phone number must be 20 characters or less.';
        } elseif (!preg_match('/^[\d\s\-+()]+$/', $phone)) {
            $error = 'Please enter a valid phone number.';
        } else {
            try {
                if ($action == 'add') {
                    $query = "INSERT INTO organisations (org_name, contact_person_full_name, email, phone) VALUES (:org_name, :contact_person_full_name, :email, :phone)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':org_name', $org_name);
                    $stmt->bindParam(':contact_person_full_name', $contact_person_full_name);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->execute();
                    
                    $message = 'Organization added successfully!';
                    
                } else {
                    $organisation_id = $_POST['organisation_id'];
                    $query = "UPDATE organisations SET org_name = :org_name, contact_person_full_name = :contact_person_full_name, email = :email, phone = :phone WHERE organisation_id = :organisation_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':org_name', $org_name);
                    $stmt->bindParam(':contact_person_full_name', $contact_person_full_name);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':organisation_id', $organisation_id);
                    $stmt->execute();
                    
                    $message = 'Organization updated successfully!';
                }
                
                if ($action == 'add') {
                    $action = 'list';
                }
                
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    } elseif ($action == 'delete') {
        $organisation_id = $_POST['organisation_id'] ?? '';
        if ($organisation_id) {
            try {
                // Check if organization has events
                $check_query = "SELECT COUNT(*) as event_count FROM events WHERE organisation_id = :organisation_id";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->bindParam(':organisation_id', $organisation_id);
                $check_stmt->execute();
                $event_count = $check_stmt->fetch()['event_count'];
                
                if ($event_count > 0) {
                    $error = 'Cannot delete organization. It has ' . $event_count . ' associated event(s).';
                } else {
                    $query = "DELETE FROM organisations WHERE organisation_id = :organisation_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':organisation_id', $organisation_id);
                    $stmt->execute();
                    $message = 'Organization deleted successfully!';
                    $action = 'list';
                }
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$search_where = '';
$search_params = [];

if (!empty($search)) {
    $search_where = "WHERE o.org_name LIKE :search OR o.contact_person_full_name LIKE :search OR o.email LIKE :search";
    $search_params[':search'] = "%$search%";
}

// Get organizations list
$organisations = [];
try {
    $query = "SELECT o.*, 
              (SELECT COUNT(*) FROM events e WHERE e.organisation_id = o.organisation_id) as event_count
              FROM organisations o 
              $search_where 
              ORDER BY o.org_name";
    $stmt = $db->prepare($query);
    foreach ($search_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $organisations = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Get organization details for editing/viewing
$organisation = null;
if (($action == 'edit' || $action == 'view') && isset($_GET['id'])) {
    try {
        $query = "SELECT o.*, (SELECT COUNT(*) FROM events e WHERE e.organisation_id = o.organisation_id) AS event_count
                  FROM organisations o WHERE o.organisation_id = :organisation_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':organisation_id', $_GET['id']);
        $stmt->execute();
        $organisation = $stmt->fetch();
        if (!$organisation) {
            $error = 'Organization not found.';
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
    <title>Organizations Management - CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 147vh;
            background: #343a40;
            width: 250px;
        }
        .sidebar .nav-link {
            color: #adb5bd;
            padding: 0.75rem 1rem;
            border-radius: 0.375rem;
            margin: 0.25rem 0;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: #fff;
            background: #495057;
        }
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .main-content {
            padding: 20px;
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
                        <a class="nav-link" href="volunteer-signups.php">
                            <i class="fas fa-user-plus"></i>Volunteer Signups
                        </a>
                        <a class="nav-link active" href="organisations.php">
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
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="main-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1>Organizations Management</h1>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($action == 'list'): ?>
                        <!-- Organizations List -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Organizations</h5>
                                <a href="?action=add" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add New Organization
                                </a>
                            </div>
                            <div class="card-body">
                                <!-- Search -->
                                <form class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="search" class="visually-hidden">Search organizations</label>
                                        <input type="text" class="form-control" id="search" name="search" placeholder="Search organizations..." value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-outline-primary">Search</button>
                                        <?php if ($search): ?>
                                            <a href="organisations.php" class="btn btn-outline-secondary ms-2">Clear</a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                                
                                <?php if (empty($organisations)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                        <h5>No organizations found</h5>
                                        <p class="text-muted"><?php echo $search ? 'Try adjusting your search terms.' : 'Get started by adding your first organization.'; ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped" id="organisationsTable">
                                            <thead>
                                                <tr>
                                                    <th>Organization Name</th>
                                                    <th>Contact Person</th>
                                                    <th>Contact Information</th>
                                                    <th>Events</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($organisations as $org): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($org['org_name']); ?></strong>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($org['contact_person_full_name']); ?></td>
                                                        <td>
                                                            <div><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($org['email']); ?></div>
                                                            <div><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($org['phone']); ?></div>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-info"><?php echo $org['event_count']; ?> events</span>
                                                        </td>
                                                        <td>
                                                            <div class="btn-group" role="group">
                                                                <a href="?action=view&id=<?php echo $org['organisation_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                                <a href="?action=edit&id=<?php echo $org['organisation_id']; ?>" class="btn btn-sm btn-outline-warning">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                        onclick="confirmDelete(<?php echo $org['organisation_id']; ?>, '<?php echo htmlspecialchars(addslashes($org['org_name'])); ?>')">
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
                        
                    <?php elseif ($action == 'add' || $action == 'edit'): ?>
                        <!-- Add/Edit Organization Form -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><?php echo $action == 'add' ? 'Add New Organization' : 'Edit Organization'; ?></h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="?action=<?php echo $action; ?>">
                                    <?php if ($action == 'edit'): ?>
                                        <input type="hidden" name="organisation_id" value="<?php echo $organisation['organisation_id']; ?>">
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <label for="org_name" class="form-label">Organization Name *</label>
                                        <input type="text" class="form-control" id="org_name" name="org_name" 
                                                value="<?php echo htmlspecialchars($organisation['org_name'] ?? $_POST['org_name'] ?? ''); ?>" 
                                                maxlength="200" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="contact_person_full_name" class="form-label">Contact Person Full Name *</label>
                                        <input type="text" class="form-control" id="contact_person_full_name" name="contact_person_full_name" 
                                                value="<?php echo htmlspecialchars($organisation['contact_person_full_name'] ?? $_POST['contact_person_full_name'] ?? ''); ?>" 
                                                maxlength="100" required>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email *</label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                        value="<?php echo htmlspecialchars($organisation['email'] ?? $_POST['email'] ?? ''); ?>" 
                                                        maxlength="100" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="phone" class="form-label">Phone *</label>
                                                <input type="tel" class="form-control" id="phone" name="phone" 
                                                        value="<?php echo htmlspecialchars($organisation['phone'] ?? $_POST['phone'] ?? ''); ?>" 
                                                        pattern="[0-9\s\-\+\(\)]+" 
                                                        title="Please enter a valid phone number (numbers, spaces, hyphens, parentheses, and plus signs only)" 
                                                        required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i><?php echo $action == 'add' ? 'Add Organization' : 'Update Organization'; ?>
                                        </button>
                                        <a href="organisations.php" class="btn btn-secondary">Cancel</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                    <?php elseif ($action == 'view'): ?>
                        <!-- View Organization Details -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Organization Details</h5>
                                <div>
                                    <a href="?action=edit&id=<?php echo $organisation['organisation_id']; ?>" class="btn btn-warning">
                                        <i class="fas fa-edit me-2"></i>Edit
                                    </a>
                                    <a href="organisations.php" class="btn btn-secondary">Back to List</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <h3><?php echo htmlspecialchars($organisation['org_name']); ?></h3>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-user me-2"></i>Contact Person</h6>
                                                <p><?php echo htmlspecialchars($organisation['contact_person_full_name']); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-calendar me-2"></i>Added</h6>
                                                <p><?php echo date('F j, Y', strtotime($organisation['created_at'])); ?></p>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-envelope me-2"></i>Email</h6>
                                                <p><?php echo htmlspecialchars($organisation['email']); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-phone me-2"></i>Phone</h6>
                                                <p><?php echo htmlspecialchars($organisation['phone']); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Statistics</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="text-center">
                                                    <h4 class="text-primary"><?php echo $organisation['event_count']; ?></h4>
                                                    <p class="mb-0">Total Events</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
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
                    <p>Are you sure you want to delete the organization "<span id="orgName"></span>"?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="?action=delete" style="display: inline;">
                        <input type="hidden" name="organisation_id" id="deleteOrgId">
                        <button type="submit" class="btn btn-danger">Delete Organization</button>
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
            $('#organisationsTable').DataTable({
                pageLength: 10,
                order: [[0, 'asc']],
                dom: 'rtip' // Remove search and length controls
            });
        });
        
        function confirmDelete(orgId, orgName) {
            document.getElementById('orgName').textContent = orgName;
            document.getElementById('deleteOrgId').value = orgId;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
</body>
</html>
