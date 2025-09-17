<?php
// Dashboard page for CommunityLink admin
// This page shows statistics and quick links for the admin

require_once '../authentication/auth.php';
require_once '../connection/connection.php';

requireAdmin();

// Get dashboard statistics from database
try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Count total events
    $stmt = $db->query("SELECT COUNT(*) as event_count FROM events");
    $eventCount = $stmt->fetch()['event_count'];
    
    // Count total volunteers
    $stmt = $db->query("SELECT COUNT(*) as volunteer_count FROM volunteers");
    $volunteerCount = $stmt->fetch()['volunteer_count'];
    
    // Count total organizations
    $stmt = $db->query("SELECT COUNT(*) as org_count FROM organisations");
    $orgCount = $stmt->fetch()['org_count'];
    
    // Count unread contact messages (where is_replied = 0)
    $stmt = $db->query("SELECT COUNT(*) as message_count FROM contact_messages WHERE is_replied = 0");
    $messageCount = $stmt->fetch()['message_count'];
    
    // Count pending volunteer signups (where status = 'pending')
    $stmt = $db->query("SELECT COUNT(*) as signup_count FROM volunteer_signups WHERE status = 'pending'");
    $signupCount = $stmt->fetch()['signup_count'];

    // Count all volunteer signups (pending + declined + hired)
    $stmt = $db->query("SELECT COUNT(*) as total_signup_count FROM volunteer_signups");
    $totalSignupCount = $stmt->fetch()['total_signup_count'];
    
    // Count hired volunteer signups
    $stmt = $db->query("SELECT COUNT(*) as hired_signup_count FROM volunteer_signups WHERE status = 'hired'");
    $hiredSignupCount = $stmt->fetch()['hired_signup_count'];
    
    // Count declined volunteer signups
    $stmt = $db->query("SELECT COUNT(*) as declined_signup_count FROM volunteer_signups WHERE status = 'declined'");
    $declinedSignupCount = $stmt->fetch()['declined_signup_count'];
    
} catch (PDOException $e) {
    $eventCount = $volunteerCount = $orgCount = $messageCount = $signupCount = $totalSignupCount = $hiredSignupCount = $declinedSignupCount = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
        .stat-card {
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }
        .stat-card .card-body { min-height: 110px; }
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
                        <a class="nav-link active" href="dashboard.php">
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
                        <h1>Dashboard</h1>
                        </a>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="stats-grid mb-4">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title"><?php echo $eventCount; ?></h4>
                                        <p class="card-text">Total Events</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-calendar-alt fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title"><?php echo $volunteerCount; ?></h4>
                                        <p class="card-text">Total Volunteers</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title"><?php echo $orgCount; ?></h4>
                                        <p class="card-text">Organizations</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-handshake fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title"><?php echo $messageCount; ?></h4>
                                        <p class="card-text">Unread Messages</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-envelope fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title"><?php echo $totalSignupCount; ?></h4>
                                        <p class="card-text">Total Signups</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-clipboard-list fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title"><?php echo $signupCount; ?></h4>
                                        <p class="card-text">Pending Signups</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-user-plus fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title"><?php echo $hiredSignupCount; ?></h4>
                                        <p class="card-text">Hired Signups</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-user-check fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card stat-card bg-danger text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title"><?php echo $declinedSignupCount; ?></h4>
                                        <p class="card-text">Declined Signups</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-user-times fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Quick Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <a href="events.php?action=add" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i>Add New Event
                                        </a>
                                        <a href="volunteers.php?action=add" class="btn btn-success">
                                            <i class="fas fa-user-plus me-2"></i>Add New Volunteer
                                        </a>
                                        <a href="organisations.php?action=add" class="btn btn-info">
                                            <i class="fas fa-building me-2"></i>Add New Organization
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
