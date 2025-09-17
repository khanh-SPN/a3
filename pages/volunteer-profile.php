<?php
// Volunteer profile page for CommunityLink
// This page allows volunteers to view and edit their own profile

require_once '../authentication/auth.php';
require_once '../connection/connection.php';

// Make sure user is logged in
requireLogin();

// Only volunteers can access this page (not admins)
if (!isVolunteer()) {
    header('Location: ../login.php');
    exit();
}

// Connect to database
$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

// Get volunteer data from database
$volunteer = null;
try {
    $query = "SELECT * FROM volunteers WHERE volunteer_id = :volunteer_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':volunteer_id', $_SESSION['volunteer_id']);
    $stmt->execute();
    $volunteer = $stmt->fetch();
    
    if (!$volunteer) {
        $error = 'Volunteer profile not found.';
    }
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $volunteer) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    
    // Validation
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
    } else {
        try {
            // Handle profile picture upload
            $profile_picture = $volunteer['profile_picture']; // Keep existing picture by default
            
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $file_type = $_FILES['profile_picture']['type'];
                
                if (!in_array($file_type, $allowed_types)) {
                    $error = 'Only JPG, PNG and GIF files are allowed.';
                } else {
                    $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                    $new_filename = 'volunteer_' . $volunteer['volunteer_id'] . '_' . time() . '.' . $file_extension;
                    $upload_path = '../volunteer_profiles/' . $new_filename;
                    
                    // Create directory if it doesn't exist
                    if (!is_dir('../volunteer_profiles/')) {
                        mkdir('../volunteer_profiles/', 0755, true);
                    }
                    
                    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                        // Delete old picture if it exists
                        if ($volunteer['profile_picture'] && file_exists('../volunteer_profiles/' . $volunteer['profile_picture'])) {
                            unlink('../volunteer_profiles/' . $volunteer['profile_picture']);
                        }
                        $profile_picture = $new_filename;
                    } else {
                        $error = 'Failed to upload profile picture.';
                    }
                }
            }
            
            if (empty($error)) {
                // Update volunteer record
                $query = "UPDATE volunteers SET full_name = :full_name, email = :email, phone = :phone, skills = :skills, profile_picture = :profile_picture WHERE volunteer_id = :volunteer_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':full_name', $full_name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':skills', $skills);
                $stmt->bindParam(':profile_picture', $profile_picture);
                $stmt->bindParam(':volunteer_id', $_SESSION['volunteer_id']);
                $stmt->execute();
                
                $message = 'Profile updated successfully!';
                
                // Refresh volunteer data
                $query = "SELECT * FROM volunteers WHERE volunteer_id = :volunteer_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':volunteer_id', $_SESSION['volunteer_id']);
                $stmt->execute();
                $volunteer = $stmt->fetch();
            }
            
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
        }
        .profile-picture {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 5px solid white;
        }
    </style>
</head>
<body>
    <!-- Profile Header -->
    <section class="profile-header">
        <div class="container text-center">
            <h1 class="display-5 mb-3">My Volunteer Profile</h1>
            <p class="lead">Manage your volunteer information and profile</p>
        </div>
    </section>

    <!-- Profile Content -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8">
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
                    
                    <?php if ($volunteer): ?>
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Edit Profile</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" enctype="multipart/form-data">
                                    <div class="row">
                                        <div class="col-md-4 text-center">
                                            <div class="mb-3">
                                                <?php if ($volunteer['profile_picture'] && file_exists('../volunteer_profiles/' . $volunteer['profile_picture'])): ?>
                                                    <img src="../volunteer_profiles/<?php echo htmlspecialchars($volunteer['profile_picture']); ?>" 
                                                         class="profile-picture" alt="Profile Picture">
                                                <?php else: ?>
                                                    <div class="profile-picture bg-secondary d-flex align-items-center justify-content-center">
                                                        <i class="fas fa-user fa-3x text-white"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="mb-3">
                                                <label for="profile_picture" class="form-label">Profile Picture</label>
                                                <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                                                <small class="form-text text-muted">JPG, PNG, or GIF files only. Max size: 5MB.</small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="full_name" class="form-label">Full Name *</label>
                                                <input type="text" class="form-control" id="full_name" name="full_name"
                                                       value="<?php echo htmlspecialchars($volunteer['full_name']); ?>" 
                                                       maxlength="100" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email *</label>
                                                <input type="email" class="form-control" id="email" name="email"
                                                       value="<?php echo htmlspecialchars($volunteer['email']); ?>" 
                                                       maxlength="100" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="phone" class="form-label">Phone *</label>
                                                <input type="tel" class="form-control" id="phone" name="phone"
                                                       value="<?php echo htmlspecialchars($volunteer['phone']); ?>" 
                                                       pattern="[0-9\s\-\+\(\)]+" 
                                                       title="Please enter a valid phone number (numbers, spaces, hyphens, parentheses, and plus signs only)" 
                                                       maxlength="20" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="status" class="form-label">Status</label>
                                                <input type="text" class="form-control" id="status" value="<?php echo ucfirst($volunteer['status']); ?>" readonly>
                                                <small class="form-text text-muted">Status can only be changed by administrators.</small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="skills" class="form-label">Skills & Experience</label>
                                        <textarea class="form-control" id="skills" name="skills" rows="4"
                                                  placeholder="List your skills and experience..." 
                                                  maxlength="500"><?php echo htmlspecialchars($volunteer['skills']); ?></textarea>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Update Profile
                                        </button>
                                        <a href="../logout.php" class="btn btn-outline-danger">
                                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Volunteer profile not found. Please contact an administrator.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
