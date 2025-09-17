<?php
// Volunteers management page for CommunityLink admin
// This page allows admin to add, edit, delete, and view volunteers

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

// Create volunteer_profiles directory if it doesn't exist (for profile pictures)
$upload_dir = '../volunteer_profiles/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Handle form submissions (POST requests)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($action == 'add' || $action == 'edit') {
        // Get form data and clean it
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $skills = trim($_POST['skills'] ?? '');
        $status = $_POST['status'] ?? 'active';
        
        // Server-side validation
        if (empty($full_name) || empty($email) || empty($phone)) {
            $error = 'Please fill in all required fields.';
        } elseif (strlen($full_name) > 100) {
            $error = 'Full name must be 100 characters or less.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($phone) > 20) {
            $error = 'Phone number must be 20 characters or less.';
        } elseif (!preg_match('/^[0-9\s\-+()]+$/', $phone) || preg_match('/[a-zA-Z]/', $phone)) {
            $error = 'Please enter a valid phone number (numbers, spaces, hyphens, parentheses, and plus signs only).';
        } elseif (strlen($skills) > 500) {
            $error = 'Skills must be 500 characters or less.';
        } elseif (!in_array($status, ['inactive','active'])) {
            $error = 'Invalid status value.';    
        } else {
            try {
                $profile_picture = '';
                
                // Handle file upload
                if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                    
                    $max_bytes = 5 * 1024 * 1024; // 5MB
                    $file_type = mime_content_type($_FILES['profile_picture']['tmp_name']);
                    $file_size = (int)$_FILES['profile_picture']['size'];
                    
                    if (!in_array($file_type, $allowed_types)) {
                        $error = 'Only JPG, PNG and GIF files are allowed.';
                    } elseif ($file_size > $max_bytes) {
                        $error = 'Profile picture exceeds the 5MB size limit.';    
                    } else {
                        $file_extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
                        if (!in_array($file_extension, ['jpg','jpeg','png','gif'])) {
                            $error = 'Invalid file extension for profile picture.';
                        } else {
                            $profile_picture = 'volunteer_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_extension;
                            $upload_path = $upload_dir . $profile_picture;
                            if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                                $error = 'Failed to upload profile picture.';
                            }
                        }
                    }
                }

                // Enforce profile picture on add
                if ($action == 'add' && empty($profile_picture)) {
                    $error = 'Profile picture is required when creating a volunteer.';
                }
                
                if (empty($error)) {
                    if ($action == 'add') {
                        $query = "INSERT INTO volunteers (full_name, email, phone, skills, profile_picture, status) VALUES (:full_name, :email, :phone, :skills, :profile_picture, :status)";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':full_name', $full_name);
                        $stmt->bindParam(':email', $email);
                        $stmt->bindParam(':phone', $phone);
                        $stmt->bindParam(':skills', $skills);
                        $stmt->bindParam(':profile_picture', $profile_picture);
                        $stmt->bindParam(':status', $status);
                        $stmt->execute();
                        
                        $message = 'Volunteer added successfully!';
                        
                    } else {
                        $volunteer_id = $_POST['volunteer_id'];
                        
                        // Get old profile picture to delete if new one uploaded
                        $old_picture = '';
                        if ($profile_picture) {
                            $query = "SELECT profile_picture FROM volunteers WHERE volunteer_id = :volunteer_id";
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(':volunteer_id', $volunteer_id);
                            $stmt->execute();
                            $old_picture = $stmt->fetch()['profile_picture'];
                        }
                        
                        $query = "UPDATE volunteers SET full_name = :full_name, email = :email, phone = :phone, skills = :skills, status = :status";
                        $params = [':full_name', ':email', ':phone', ':skills', ':status'];
                        $bind_params = [':full_name' => $full_name, ':email' => $email, ':phone' => $phone, ':skills' => $skills, ':status' => $status];
                        
                        if ($profile_picture) {
                            $query .= ", profile_picture = :profile_picture";
                            $bind_params[':profile_picture'] = $profile_picture;
                        }
                        
                        $query .= " WHERE volunteer_id = :volunteer_id";
                        $bind_params[':volunteer_id'] = $volunteer_id;
                        
                        $stmt = $db->prepare($query);
                        foreach ($bind_params as $key => $value) {
                            $stmt->bindValue($key, $value);
                        }
                        $stmt->execute();
                        
                        // Delete old profile picture if new one uploaded
                        if ($profile_picture && $old_picture && file_exists($upload_dir . $old_picture)) {
                            unlink($upload_dir . $old_picture);
                        }
                        
                        $message = 'Volunteer updated successfully!';
                    }
                    
                    if ($action == 'add') {
                        $action = 'list';
                    }
                }
                
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    } elseif ($action == 'delete') {
        $volunteer_id = $_POST['volunteer_id'] ?? '';
        if ($volunteer_id) {
            try {
                // Remove any event assignments first
                $stmtAssignments = $db->prepare('DELETE FROM volunteer_event WHERE volunteer_id = :volunteer_id');
                $stmtAssignments->bindParam(':volunteer_id', $volunteer_id);
                $stmtAssignments->execute();
                                
                // Get profile picture to delete
                $query = "SELECT profile_picture FROM volunteers WHERE volunteer_id = :volunteer_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':volunteer_id', $volunteer_id);
                $stmt->execute();
                $profile_picture = $stmt->fetch()['profile_picture'];
                
                // Delete volunteer
                $query = "DELETE FROM volunteers WHERE volunteer_id = :volunteer_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':volunteer_id', $volunteer_id);
                $stmt->execute();
                
                // Delete profile picture file
                if ($profile_picture && file_exists($upload_dir . $profile_picture)) {
                    unlink($upload_dir . $profile_picture);
                }
                
                $message = 'Volunteer deleted successfully!';
                $action = 'list';
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search_where = '';
$search_params = [];

if (!empty($search) || !empty($status_filter)) {
    $conditions = [];
    if (!empty($search)) {
        $conditions[] = "(v.full_name LIKE :search OR v.email LIKE :search OR v.skills LIKE :search)";
        $search_params[':search'] = "%$search%";
    }
    if (!empty($status_filter)) {
        $conditions[] = "v.status = :status";
        $search_params[':status'] = $status_filter;
    }
    $search_where = "WHERE " . implode(' AND ', $conditions);
}

// Get volunteers list
$volunteers = [];
try {
    $query = "SELECT v.*, 
              (SELECT COUNT(*) FROM volunteer_event ve WHERE ve.volunteer_id = v.volunteer_id) as event_count
              FROM volunteers v 
              $search_where 
              ORDER BY v.full_name";
    $stmt = $db->prepare($query);
    foreach ($search_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $volunteers = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Get volunteer details for editing/viewing
$volunteer = null;
if (($action == 'edit' || $action == 'view') && isset($_GET['id'])) {
    try {
        $query = "SELECT v.*, (SELECT COUNT(*) FROM volunteer_event ve WHERE ve.volunteer_id = v.volunteer_id) AS event_count
                  FROM volunteers v WHERE v.volunteer_id = :volunteer_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':volunteer_id', $_GET['id']);
        $stmt->execute();
        $volunteer = $stmt->fetch();
        if (!$volunteer) {
            $error = 'Volunteer not found.';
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
    <title>Volunteers Management - CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 166vh;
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
        .profile-picture {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 50%;
        }
        .profile-picture-large {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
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
                        <a class="nav-link active" href="volunteers.php">
                            <i class="fas fa-users"></i>Volunteers
                        </a>
                        <a class="nav-link" href="volunteer-signups.php">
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
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="main-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1>Volunteers Management</h1>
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
                        <!-- Volunteers List -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Volunteers</h5>
                                <a href="?action=add" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add New Volunteer
                                </a>
                            </div>
                            <div class="card-body">
                                <!-- Search and Filters -->
                                <form class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <label for="search" class="visually-hidden">Search volunteers</label>
                                        <input type="text" class="form-control" id="search" name="search" placeholder="Search volunteers..." value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label for="status" class="visually-hidden">Filter by status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="">All Statuses</option>
                                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-outline-primary">Filter</button>
                                        <?php if ($search || $status_filter): ?>
                                            <a href="volunteers.php" class="btn btn-outline-secondary ms-2">Clear</a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                                
                                <?php if (empty($volunteers)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <h5>No volunteers found</h5>
                                        <p class="text-muted"><?php echo ($search || $status_filter) ? 'Try adjusting your search terms.' : 'Get started by adding your first volunteer.'; ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped" id="volunteersTable">
                                            <thead>
                                                <tr>
                                                    <th>Profile</th>
                                                    <th>Name</th>
                                                    <th style="min-width: 230px;">Contact</th>
                                                    <th>Skills</th>
                                                    <th>Status</th>
                                                    <th>Events</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($volunteers as $vol): ?>
                                                    <tr>
                                                        <td>
                                                            <?php if ($vol['profile_picture']): ?>
                                                                <img src="<?php echo $upload_dir . htmlspecialchars($vol['profile_picture']); ?>" 
                                                                     alt="Profile" class="profile-picture">
                                                            <?php else: ?>
                                                                <div class="profile-picture bg-secondary d-flex align-items-center justify-content-center">
                                                                    <i class="fas fa-user text-white"></i>
                                                                </div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($vol['full_name']); ?></strong>
                                                        </td>
                                                        <td>
                                                            <div><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($vol['email']); ?></div>
                                                            <div><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($vol['phone']); ?></div>
                                                        </td>
                                                        <td>
                                                            <?php if ($vol['skills']): ?>
                                                                <small><?php echo htmlspecialchars(substr($vol['skills'], 0, 100)) . (strlen($vol['skills']) > 100 ? '...' : ''); ?></small>
                                                            <?php else: ?>
                                                                <span class="text-muted">No skills listed</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php
                                                            $status_colors = [
                                                                'active' => 'success',
                                                                'inactive' => 'secondary'
                                                            ];
                                                            $status_color = $status_colors[$vol['status']] ?? 'secondary';
                                                            ?>
                                                            <span class="badge bg-<?php echo $status_color; ?>">
                                                                <?php echo ucfirst($vol['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-info"><?php echo $vol['event_count']; ?> events</span>
                                                        </td>
                                                        <td>
                                                            <div class="btn-group" role="group">
                                                                <a href="?action=view&id=<?php echo $vol['volunteer_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                                <a href="?action=edit&id=<?php echo $vol['volunteer_id']; ?>" class="btn btn-sm btn-outline-warning">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                        onclick="confirmDelete(<?php echo $vol['volunteer_id']; ?>, '<?php echo htmlspecialchars(addslashes($vol['full_name'])); ?>')">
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
                        <!-- Add/Edit Volunteer Form -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><?php echo $action == 'add' ? 'Add New Volunteer' : 'Edit Volunteer'; ?></h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="?action=<?php echo $action; ?>" enctype="multipart/form-data">
                                    <?php if ($action == 'edit' && $volunteer): ?>
                                        <input type="hidden" name="volunteer_id" value="<?php echo htmlspecialchars($volunteer['volunteer_id']); ?>">
                                    <?php endif; ?>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="full_name" class="form-label">Full Name *</label>
                                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                                        value="<?php echo htmlspecialchars($_POST['full_name'] ?? ($volunteer['full_name'] ?? '')); ?>" 
                                                        maxlength="100" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="status" class="form-label">Status</label>
                                                <select class="form-select" id="status" name="status">
                                                    <?php $currentStatus = $_POST['status'] ?? ($volunteer['status'] ?? 'inactive'); ?>
                                                    <option value="inactive" <?php echo $currentStatus == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                    <option value="active" <?php echo $currentStatus == 'active' ? 'selected' : ''; ?>>Active</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email *</label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                        value="<?php echo htmlspecialchars($_POST['email'] ?? ($volunteer['email'] ?? '')); ?>" 
                                                        maxlength="100" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="phone" class="form-label">Phone *</label>
                                                <input type="tel" class="form-control" id="phone" name="phone" 
                                                        value="<?php echo htmlspecialchars($_POST['phone'] ?? ($volunteer['phone'] ?? '')); ?>" 
                                                        pattern="[0-9\s\-\+\(\)]+" 
                                                        title="Please enter a valid phone number (numbers, spaces, hyphens, parentheses, and plus signs only)" 
                                                        required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="skills" class="form-label">Skills</label>
                                        <textarea class="form-control" id="skills" name="skills" rows="3" 
                                                    placeholder="List the volunteer's skills and experience..." 
                                                    maxlength="500"><?php echo htmlspecialchars($_POST['skills'] ?? ($volunteer['skills'] ?? '')); ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="profile_picture" class="form-label">Profile Picture</label>
                                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                                        <small class="form-text text-muted">JPG, PNG, or GIF files only. Max size: 5MB.</small>
                                        <?php if ($action == 'edit' && $volunteer && $volunteer['profile_picture']): ?>
                                            <div class="mt-2">
                                                <small class="text-muted">Current picture:</small>
                                                <img src="<?php echo $upload_dir . htmlspecialchars($volunteer['profile_picture']); ?>" 
                                                     alt="Current Profile" class="profile-picture ms-2">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i><?php echo $action == 'add' ? 'Add Volunteer' : 'Update Volunteer'; ?>
                                        </button>
                                        <a href="volunteers.php" class="btn btn-secondary">Cancel</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                    <?php elseif ($action == 'view'): ?>
                        <!-- View Volunteer Details -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Volunteer Details</h5>
                                <div>
                                    <a href="?action=edit&id=<?php echo htmlspecialchars($volunteer['volunteer_id']); ?>" class="btn btn-warning">
                                        <i class="fas fa-edit me-2"></i>Edit
                                    </a>
                                    <a href="volunteers.php" class="btn btn-secondary">Back to List</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4 text-center">
                                        <?php if ($volunteer['profile_picture']): ?>
                                            <img src="<?php echo $upload_dir . htmlspecialchars($volunteer['profile_picture']); ?>" 
                                                 alt="Profile" class="profile-picture-large mb-3">
                                        <?php else: ?>
                                            <div class="profile-picture-large bg-secondary d-flex align-items-center justify-content-center mx-auto mb-3">
                                                <i class="fas fa-user fa-3x text-white"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php
                                        $status_colors = [
                                            'active' => 'success',
                                            'inactive' => 'secondary',
                                            'hired' => 'primary'
                                        ];
                                        $status_color = $status_colors[$volunteer['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $status_color; ?> fs-6">
                                            <?php echo ucfirst($volunteer['status']); ?>
                                        </span>
                                    </div>
                                    <div class="col-md-8">
                                        <h3><?php echo htmlspecialchars($volunteer['full_name']); ?></h3>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-envelope me-2"></i>Email</h6>
                                                <p><?php echo htmlspecialchars($volunteer['email']); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-phone me-2"></i>Phone</h6>
                                                <p><?php echo htmlspecialchars($volunteer['phone']); ?></p>
                                            </div>
                                        </div>
                                        
                                        <?php if ($volunteer['skills']): ?>
                                            <h6><i class="fas fa-tools me-2"></i>Skills</h6>
                                            <p><?php echo nl2br(htmlspecialchars($volunteer['skills'])); ?></p>
                                        <?php endif; ?>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-calendar me-2"></i>Joined</h6>
                                                <p><?php echo date('F j, Y', strtotime($volunteer['created_at'])); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-calendar-check me-2"></i>Events Participated</h6>
                                                <p><?php echo $volunteer['event_count']; ?> events</p>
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
                    <p>Are you sure you want to delete the volunteer "<span id="volunteerName"></span>"?</p>
                    <p class="text-danger"><small>This action cannot be undone and will also delete their profile picture.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="?action=delete" style="display: inline;">
                        <input type="hidden" name="volunteer_id" id="deleteVolunteerId">
                        <button type="submit" class="btn btn-danger">Delete Volunteer</button>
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
            $('#volunteersTable').DataTable({
                pageLength: 10,
                order: [[0, 'asc']],
                dom: 'rtip' // Remove search and length controls
            });
        });
        
        function confirmDelete(volunteerId, volunteerName) {
            document.getElementById('volunteerName').textContent = volunteerName;
            document.getElementById('deleteVolunteerId').value = volunteerId;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
</body>
</html>
