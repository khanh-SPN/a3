<?php
// Contact form page for CommunityLink
// This page allows visitors to send messages to the organization

require_once 'connection/connection.php';

$message = '';
$error = '';

// Handle form submissions (POST requests)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data and clean it
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message_text = trim($_POST['message'] ?? '');
    
    // Server-side validation
    if (empty($name) || empty($email) || empty($phone) || empty($message_text)) {
        $error = 'Please fill in all fields.';   
    } elseif (strlen($name) > 100) {
        $error = 'Name must be 100 characters or less.';    
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($phone) > 20) {
        $error = 'Phone number must be 20 characters or less.';
    } elseif (!preg_match('/^[0-9\s\-+()]+$/', $phone) || preg_match('/[a-zA-Z]/', $phone)) {
        $error = 'Please enter a valid phone number (numbers, spaces, hyphens, parentheses, and plus signs only).';
    } elseif (strlen($message_text) > 1000) {
        $error = 'Message must be 1000 characters or less.'; 
    } else {
        try {
            // Connect to database
            $database = new Database();
            $db = $database->getConnection();
            
            // Insert new contact message into database
            $query = "INSERT INTO contact_messages (name, email, phone, message) VALUES (:name, :email, :phone, :message)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':message', $message_text);
            $stmt->execute();
            
            // Send email notification to admin
            $to = 'amy.tan@communitylink.com';
            $subject = 'New Contact Form Submission - CommunityLink';
            
            $email_body = "A new contact form has been submitted:\n\n";
            $email_body .= "Name: " . $name . "\n";
            $email_body .= "Email: " . $email . "\n";
            $email_body .= "Phone: " . $phone . "\n";
            $email_body .= "Message:\n" . $message_text . "\n\n";
            $email_body .= "Submitted on: " . date('Y-m-d H:i:s') . "\n";
            $email_body .= "This message was sent from the CommunityLink website contact form.";
            
            $headers = "From: noreply@communitylink.com\r\n";
            $headers .= "Reply-To: " . $email . "\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            
            if (mail($to, $subject, $email_body, $headers)) {
                $message = 'Thank you for your message! We will get back to you soon.';
                // Clear form data
                $name = $email = $phone = $message_text = '';
            } else {
                $error = 'Your message was saved but there was an issue sending the email notification. We will still receive your message.';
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
    <title>Contact Us - CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0;
        }
        .contact-form {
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
                <a class="nav-link active" href="contact.php">Contact Us</a>
                <a class="nav-link" href="volunteer-signup.php">Volunteer Signup</a>
                <a class="nav-link" href="login.php">Login</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 mb-4">Contact Us</h1>
            <p class="lead">Have a question or want to get involved? We'd love to hear from you!</p>
        </div>
    </section>

    <!-- Contact Form Section -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="contact-form">
                        <h2 class="text-center mb-4">Send us a Message</h2>
                        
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
                        
                        <form method="POST" action="contact.php">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Full Name *</label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                                value="<?php echo htmlspecialchars($name ?? ''); ?>" 
                                                maxlength="100" required>
                                    </div>
                                </div>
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
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                        value="<?php echo htmlspecialchars($email ?? ''); ?>" 
                                        maxlength="100" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="message" class="form-label">Message *</label>
                                <textarea class="form-control" id="message" name="message" rows="5" 
                                        placeholder="Tell us about your inquiry, volunteer interest, or any questions you have..." 
                                        maxlength="1000" required><?php echo htmlspecialchars($message_text ?? ''); ?></textarea>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Send Message
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Contact Information -->
            <div class="row mt-5">
                <div class="col-md-4 text-center">
                    <div class="card h-100">
                        <div class="card-body">
                            <i class="fas fa-envelope fa-3x text-primary mb-3"></i>
                            <h5>Email Us</h5>
                            <p class="card-text">amy.tan@communitylink.com</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="card h-100">
                        <div class="card-body">
                            <i class="fas fa-map-marker-alt fa-3x text-success mb-3"></i>
                            <h5>Visit Us</h5>
                            <p class="card-text">Local Community Center<br>Central Park Area</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="card h-100">
                        <div class="card-body">
                            <i class="fas fa-clock fa-3x text-info mb-3"></i>
                            <h5>Office Hours</h5>
                            <p class="card-text">Monday - Friday<br>9:00 AM - 5:00 PM</p>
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
