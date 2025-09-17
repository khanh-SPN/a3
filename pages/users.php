<?php
// Users management page for CommunityLink admin
// This page allows admin to add, edit, delete, and view system users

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
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $role = $_POST['role'] ?? 'volunteer';
        $volunteer_id = !empty($_POST['volunteer_id']) ? $_POST['volunteer_id'] : null;
        
        // Server-side validation
        if (empty($username)) {
            $error = 'Username is required.';
        } elseif (strlen($username) > 50) {
            $error = 'Username must be 50 characters or less.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = 'Username can only contain letters, numbers, and underscores.';    
        } elseif ($action == 'add' && empty($password)) {
            $error = 'Password is required for new users.';
        } elseif (!empty($password) && strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';    
        } elseif (!empty($password) && $password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } elseif (!in_array($role, ['admin', 'volunteer'])) {
            $error = 'Invalid role selected.';
        } elseif ($role === 'volunteer' && empty($volunteer_id)) {
            $error = 'Please select a volunteer for volunteer role.';
        } else {
            try {
                if ($action == 'add') {
                    // Check if username already exists
                    $check_query = "SELECT COUNT(*) as count FROM users WHERE username = :username";
                    $check_stmt = $db->prepare($check_query);
                    $check_stmt->bindParam(':username', $username);
                    $check_stmt->execute();
                    
                    if ($check_stmt->fetch()['count'] > 0) {
                        $error = 'Username already exists.';
                    } else {
                        $hashed_password = hashPassword($password);
                        $query = "INSERT INTO users (username, password, role, volunteer_id) VALUES (:username, :password, :role, :volunteer_id)";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':username', $username);
                        $stmt->bindParam(':password', $hashed_password);
                        $stmt->bindParam(':role', $role);
                        $stmt->bindParam(':volunteer_id', $volunteer_id, PDO::PARAM_INT);
                        $stmt->execute();
                        
                        $message = 'User added successfully!';
                    }
                    
                } else {
                    $user_id = $_POST['user_id'] ?? '';
                    
                    // Validate user_id
                    if (empty($user_id) || !is_numeric($user_id)) {
                        $error = 'Invalid user ID.';
                    } else {
                        // Allow admin to edit their own account, but not regular users
                        if ($user_id == $_SESSION['user_id'] && $_SESSION['role'] !== 'admin') {
                            $error = 'You cannot edit your own account from this page.';
                        } else {
                            if (!empty($password)) {
                                $hashed_password = hashPassword($password);
                                $query = "UPDATE users SET username = :username, password = :password, role = :role, volunteer_id = :volunteer_id WHERE user_id = :user_id";
                                $stmt = $db->prepare($query);
                                $stmt->bindParam(':username', $username);
                                $stmt->bindParam(':password', $hashed_password);
                                $stmt->bindParam(':role', $role);
                                $stmt->bindParam(':volunteer_id', $volunteer_id, PDO::PARAM_INT);
                                $stmt->bindParam(':user_id', $user_id);
                            } else {
                                $query = "UPDATE users SET username = :username, role = :role, volunteer_id = :volunteer_id WHERE user_id = :user_id";
                                $stmt = $db->prepare($query);
                                $stmt->bindParam(':username', $username);
                                $stmt->bindParam(':role', $role);
                                $stmt->bindParam(':volunteer_id', $volunteer_id, PDO::PARAM_INT);
                                $stmt->bindParam(':user_id', $user_id);
                            }
                            $stmt->execute();
                            
                            $message = 'User updated successfully!';
                        }
                    }
                }
                
                if (($action == 'add' || $action == 'edit') && empty($error)) {
                    $action = 'list';
                }
                
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    } elseif ($action == 'delete') {
        $user_id = $_POST['user_id'] ?? '';
        if ($user_id) {
            // Don't allow user to delete themselves
            if ($user_id == $_SESSION['user_id']) {
                $error = 'You cannot delete your own account.';
            } else {
                try {
                    $query = "DELETE FROM users WHERE user_id = :user_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->execute();
                    $message = 'User deleted successfully!';
                    $action = 'list';
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Get search parameters
$search = trim($_GET['search'] ?? '');

// Get volunteers list for dropdown
$volunteers = [];
try {
    $vol_query = "SELECT volunteer_id, full_name FROM volunteers ORDER BY full_name";
    $vol_stmt = $db->prepare($vol_query);
    $vol_stmt->execute();
    $volunteers = $vol_stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Get users list with search
$users = [];
try {
    $query = "SELECT u.user_id, u.username, u.role, u.created_at, v.full_name as volunteer_name 
              FROM users u 
              LEFT JOIN volunteers v ON u.volunteer_id = v.volunteer_id";
    $search_params = [];
    
    if (!empty($search)) {
        $query .= " WHERE username LIKE :search";
        $search_params[':search'] = "%$search%";
    }
    
    $query .= " ORDER BY username";
    $stmt = $db->prepare($query);
    foreach ($search_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Get user details for editing and viewing
$user = null;
if (($action == 'edit' || $action == 'view') && isset($_GET['id'])) {
    try {
        // Get user information with volunteer details if available
        $query = "SELECT u.*, v.full_name, v.profile_picture 
                  FROM users u 
                  LEFT JOIN volunteers v ON u.volunteer_id = v.volunteer_id 
                  WHERE u.user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $_GET['id']);
        $stmt->execute();
        $user = $stmt->fetch();
        if (!$user) {
            $error = 'User not found.';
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
    <title>Users Management - CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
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
                        <a class="nav-link" href="organisations.php">
                            <i class="fas fa-handshake"></i>Organizations
                        </a>
                        <a class="nav-link active" href="users.php">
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
                        <h1>Users Management</h1>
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
                        <!-- Users List -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">System Users</h5>
                                <a href="?action=add" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add New User
                                </a>
                            </div>
                            <div class="card-body">
                                <!-- Search -->
                                <form class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="search" class="visually-hidden">Search users</label>
                                        <input type="text" class="form-control" id="search" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-outline-primary">Search</button>
                                        <?php if ($search): ?>
                                            <a href="users.php" class="btn btn-outline-secondary ms-2">Clear</a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                                <?php if (empty($users)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <h5>No users found</h5>
                                        <p class="text-muted"><?php echo $search ? 'Try adjusting your search terms.' : 'Get started by adding your first user.'; ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped" id="usersTable">
                                            <thead>
                                                <tr>
                                                    <th>Username</th>
                                                    <th>Role</th>
                                                    <th>Volunteer</th>
                                                    <th>Created</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($users as $u): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($u['username']); ?></strong>
                                                            <?php if ($u['user_id'] == $_SESSION['user_id']): ?>
                                                                <span class="badge bg-primary ms-2">Current User</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-<?php echo $u['role'] === 'admin' ? 'danger' : 'info'; ?>">
                                                                <?php echo ucfirst($u['role']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <?php if ($u['volunteer_name']): ?>
                                                                <?php echo htmlspecialchars($u['volunteer_name']); ?>
                                                            <?php else: ?>
                                                                <span class="text-muted">-</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                                                        <td>
                                                            <div class="btn-group" role="group">
                                                                <a href="?action=view&id=<?php echo $u['user_id']; ?>" class="btn btn-sm btn-outline-primary" title="View">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                                <a href="?action=edit&id=<?php echo $u['user_id']; ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                                <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
                                                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                            onclick="confirmDelete(<?php echo $u['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($u['username'])); ?>')" title="Delete">
                                                                        <i class="fas fa-trash"></i>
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
                        
                    <?php elseif ($action == 'add' || $action == 'edit'): ?>
                        <!-- Add/Edit User Form -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><?php echo $action == 'add' ? 'Add New User' : 'Edit User'; ?></h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="?action=<?php echo $action; ?>">
                                    <?php if ($action == 'edit' && $user): ?>
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username *</label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                                value="<?php echo htmlspecialchars($user['username'] ?? $_POST['username'] ?? ''); ?>" 
                                                maxlength="50" pattern="[a-zA-Z0-9_]+" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="role" class="form-label">Role *</label>
                                        <select class="form-select" id="role" name="role" required>
                                            <?php $currentRole = $_POST['role'] ?? ($user['role'] ?? 'volunteer'); ?>
                                            <option value="volunteer" <?php echo $currentRole == 'volunteer' ? 'selected' : ''; ?>>Volunteer</option>
                                            <option value="admin" <?php echo $currentRole == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3" id="volunteer-selection">
                                        <label for="volunteer_id" class="form-label">Volunteer *</label>
                                        <select class="form-select" id="volunteer_id" name="volunteer_id">
                                            <option value="">Select Volunteer</option>
                                            <?php foreach ($volunteers as $volunteer): ?>
                                                <?php $selected = ($_POST['volunteer_id'] ?? ($user['volunteer_id'] ?? '')) == $volunteer['volunteer_id']; ?>
                                                <option value="<?php echo $volunteer['volunteer_id']; ?>" <?php echo $selected ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($volunteer['full_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="form-text text-muted">Required for volunteer role. Leave empty for admin role.</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="password" class="form-label">
                                            <?php echo $action == 'add' ? 'Password *' : 'New Password (leave blank to keep current)'; ?>
                                        </label>
                                        <input type="password" class="form-control" id="password" name="password" 
                                                minlength="6" <?php echo $action == 'add' ? 'required' : ''; ?>>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">
                                            <?php echo $action == 'add' ? 'Confirm Password *' : 'Confirm New Password'; ?>
                                        </label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                minlength="6" <?php echo $action == 'add' ? 'required' : ''; ?>>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i><?php echo $action == 'add' ? 'Add User' : 'Update User'; ?>
                                        </button>
                                        <a href="users.php" class="btn btn-secondary">Cancel</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                    <?php elseif ($action == 'view'): ?>
                        <!-- View User Details -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">User Details</h5>
                                <div>
                                    <a href="?action=edit&id=<?php echo $user['user_id']; ?>" class="btn btn-warning me-2">
                                        <i class="fas fa-edit me-2"></i>Edit
                                    </a>
                                    <a href="users.php" class="btn btn-secondary">Back to List</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6><i class="fas fa-user me-2"></i>Username</h6>
                                        <p><?php echo htmlspecialchars($user['username']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                    <h6><i class="fas fa-lock me-2"></i>Password</h6>
                                        <p>•••••••• (Hidden for security)</p>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6><i class="fas fa-user-tag me-2"></i>Role</h6>
                                        <p>
                                            <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'primary'; ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6><i class="fas fa-calendar me-2"></i>Created Date</h6>
                                        <p><?php echo date('l, F j, Y \a\t g:i A', strtotime($user['created_at'])); ?></p>
                                    </div>
                                </div>

                                <?php if ($user['full_name']): ?>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6><i class="fas fa-id-card me-2"></i>Full Name</h6>
                                        <p><?php echo htmlspecialchars($user['full_name']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6><i class="fas fa-image me-2"></i>Profile Picture</h6>
                                        <?php if ($user['profile_picture'] && file_exists('../volunteer_profiles/' . $user['profile_picture'])): ?>
                                            <img src="../volunteer_profiles/<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                                                 alt="Profile Picture" class="rounded-circle" style="width: 60px; height: 60px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" 
                                                 style="width: 60px; height: 60px;">
                                                <i class="fas fa-user text-white"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($user['user_id'] == $_SESSION['user_id']): ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>This is your current user account.
                                    </div>
                                <?php endif; ?>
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
                    <p>Are you sure you want to delete the user "<span id="userName"></span>"?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="?action=delete" style="display: inline;">
                        <input type="hidden" name="user_id" id="deleteUserId">
                        <button type="submit" class="btn btn-danger">Delete User</button>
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
            $('#usersTable').DataTable({
                pageLength: 10,
                order: [[0, 'asc']],
                dom: 'rtip' // Remove search and length controls
            });
        });
        
        function confirmDelete(userId, userName) {
            document.getElementById('userName').textContent = userName;
            document.getElementById('deleteUserId').value = userId;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }

                // Show/hide volunteer selection based on role
                function toggleVolunteerSelection() {
            const role = document.getElementById('role').value;
            const volunteerSelection = document.getElementById('volunteer-selection');
            const volunteerSelect = document.getElementById('volunteer_id');
            
            if (role === 'volunteer') {
                volunteerSelection.style.display = 'block';
                volunteerSelect.required = true;
            } else {
                volunteerSelection.style.display = 'none';
                volunteerSelect.required = false;
                volunteerSelect.value = '';
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelect = document.getElementById('role');
            if (roleSelect) {
                roleSelect.addEventListener('change', toggleVolunteerSelection);
                toggleVolunteerSelection(); // Initial call
            }
        });
    </script>
</body>
</html>
