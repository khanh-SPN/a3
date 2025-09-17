<?php
// Volunteer signup page for CommunityLink
// This page allows visitors to sign up as volunteers

require_once 'connection/connection.php';

$message = '';
$error = '';

// Handle form submissions (POST requests)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data and clean it
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    $interests = trim($_POST['interests'] ?? '');
    $message_text = trim($_POST['message'] ?? '');
    $profile_picture = '';
    
    // Server-side validation
    if (empty($full_name) || empty($email) || empty($phone) || empty($skills) || empty($interests) || empty($message_text)) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($full_name) > 100) {
        $error = 'Full name must be 100 characters or less.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($email) > 100) {
        $error = 'Email must be 100 characters or less.';
    } elseif (strlen($phone) > 20) {
        $error = 'Phone number must be 20 characters or less.';
    } elseif (!preg_match('/^[0-9\s\-+()]+$/', $phone) || preg_match('/[a-zA-Z]/', $phone)) {
        $error = 'Please enter a valid phone number (numbers, spaces, hyphens, parentheses, and plus signs only).';
    } elseif (strlen($skills) > 500) {
        $error = 'Skills must be 500 characters or less.';
    } elseif (strlen($interests) > 500) {
        $error = 'Areas of interest must be 500 characters or less.';
    } elseif (strlen($message_text) > 1000) {
        $error = 'Message must be 1000 characters or less.';
    } elseif (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== 0) {
        $error = 'Please upload a profile picture.';
    } else {
        try {
            // Connect to database
            $database = new Database();
            $db = $database->getConnection();

            // Handle profile picture upload (file already validated above)
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['profile_picture']['type'];
            
            if (!in_array($file_type, $allowed_types)) {
                $error = 'Only JPG, PNG and GIF files are allowed.';
            } else {
                $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                $profile_picture = 'signup_' . time() . '_' . uniqid() . '.' . $file_extension;
                $upload_path = 'volunteer_profiles/' . $profile_picture;
                
                // Create directory if it doesn't exist
                if (!is_dir('volunteer_profiles/')) {
                    mkdir('volunteer_profiles/', 0755, true);
                }
                
                if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                    $error = 'Failed to upload profile picture.';
                }
            }
            
                        
            if (empty($error)) {
                // Insert new volunteer signup into database
                $query = "INSERT INTO volunteer_signups (full_name, email, phone, skills, interests, message, profile_picture) VALUES (:full_name, :email, :phone, :skills, :interests, :message, :profile_picture)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':full_name', $full_name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':skills', $skills);
                $stmt->bindParam(':interests', $interests);
                $stmt->bindParam(':message', $message_text);
                $stmt->bindParam(':profile_picture', $profile_picture);
                $stmt->execute();
                
                // Send email notification to Amy
                $to = 'amy.tan@communitylink.com';
                $subject = 'New Volunteer Signup - CommunityLink';
                
                $email_body = "A new volunteer has signed up:\n\n";
                $email_body .= "Name: " . $full_name . "\n";
                $email_body .= "Email: " . $email . "\n";
                $email_body .= "Phone: " . $phone . "\n";
                $email_body .= "Skills: " . $skills . "\n";
                $email_body .= "Interests: " . $interests . "\n";
                $email_body .= "Message:\n" . $message_text . "\n\n";
                $email_body .= "Submitted on: " . date('Y-m-d H:i:s') . "\n";
                $email_body .= "This signup was submitted from the CommunityLink volunteer signup form.";
                
                $headers = "From: noreply@communitylink.com\r\n";
                $headers .= "Reply-To: " . $email . "\r\n";
                $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
                
                if (mail($to, $subject, $email_body, $headers)) {
                    $message = 'Thank you for your volunteer application! We will review your information and get back to you soon.';
                    // Clear form data
                    $full_name = $email = $phone = $skills = $interests = $message_text = '';
                } else {
                    $error = 'Your application was saved but there was an issue sending the email notification. We will still receive your application.';
                }
            }
        } catch (PDOException $e) {
            $error = 'There was an error processing your request. Please try again later.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Volunteer Signup - CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0;
        }
        .signup-form {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            padding: 40px;
        }
        .footer {
            background-color: #343a40;
            color: white;
            padding: 40px 0;
            margin-top: 50px;
        }
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #667eea;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-white bg-white">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-hands-helping me-2"></i>CommunityLink
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="contact.php">Contact Us</a>
                <a class="nav-link active" href="volunteer-signup.php">Volunteer Signup</a>
                <a class="nav-link" href="login.php">Login</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 mb-4">Join Our Volunteer Team</h1>
            <p class="lead mb-4">Make a difference in your community by volunteering with CommunityLink</p>
            <div class="row">
                <div class="col-md-4">
                    <i class="fas fa-heart feature-icon"></i>
                    <h5>Community Impact</h5>
                    <p>Help create positive change in your local community</p>
                </div>
                <div class="col-md-4">
                    <i class="fas fa-users feature-icon"></i>
                    <h5>Build Connections</h5>
                    <p>Meet like-minded people and build lasting friendships</p>
                </div>
                <div class="col-md-4">
                    <i class="fas fa-star feature-icon"></i>
                    <h5>Personal Growth</h5>
                    <p>Develop new skills and gain valuable experience</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Volunteer Signup Form -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="signup-form">
                        <h2 class="text-center mb-4">Volunteer Application Form</h2>
                        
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
                        
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="full_name" class="form-label">Full Name *</label>
                                        <input type="text" class="form-control" id="full_name" name="full_name" 
                                                value="<?php echo htmlspecialchars($full_name ?? ''); ?>" 
                                                maxlength="100" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address *</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                                value="<?php echo htmlspecialchars($email ?? ''); ?>" 
                                                maxlength="100" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone Number *</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                                value="<?php echo htmlspecialchars($phone ?? ''); ?>" 
                                                pattern="[0-9\s\-\+\(\)]+" 
                                                title="Please enter a valid phone number (numbers, spaces, hyphens, parentheses, and plus signs only)" 
                                                maxlength="20" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="skills" class="form-label">Skills & Experience *</label>
                                        <input type="text" class="form-control" id="skills" name="skills" 
                                                value="<?php echo htmlspecialchars($skills ?? ''); ?>" 
                                                maxlength="500" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="interests" class="form-label">Areas of Interest *</label>
                                <input type="text" class="form-control" id="interests" name="interests" 
                                    value="<?php echo htmlspecialchars($interests ?? ''); ?>" 
                                    maxlength="500" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="message" class="form-label">Why would you like to volunteer? *</label>
                                    <textarea class="form-control" id="message" name="message" rows="4" 
                                            maxlength="1000" required><?php echo htmlspecialchars($message_text ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="profile_picture" class="form-label">Profile Picture *<label>
                                <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*" required>
                                <small class="form-text text-muted">JPG, PNG, or GIF files only. Max size: 5MB. This helps us get to know you better.</small>
                            </div>
                            
                            <div class="text-center">
                                <button type="submit" class="btn btn-primary btn-lg px-5">
                                    <i class="fas fa-paper-plane me-2"></i>Submit Application
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4">
                            <p class="text-muted">
                                <i class="fas fa-info-circle me-2"></i>
                                We will review your application and contact you within 3-5 business days.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    

    <!-- Footer -->
    <footer class="footer">
        <div class="container text-center">
            <div class="row">
                <div class="col-md-4">
                    <h5>CommunityLink</h5>
                    <p>Connecting communities through meaningful volunteer opportunities.</p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-light">Home</a></li>
                        <li><a href="contact.php" class="text-light">Contact Us</a></li>
                        <li><a href="volunteer-signup.php" class="text-light">Volunteer Signup</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Get in Touch</h5>
                    <p><i class="fas fa-envelope me-2"></i>amy.tan@communitylink.com</p>
                    <p><i class="fas fa-phone me-2"></i>+61 400 000 000</p>
                </div>
            </div>
            <hr class="my-4">
            <p>&copy; 2025 CommunityLink. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
