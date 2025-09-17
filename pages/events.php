<?php
// Events management page for CommunityLink admin
// This page allows admin to add, edit, delete, and view events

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
        $title = trim($_POST['title'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $date = $_POST['date'] ?? '';
        $organisation_id = $_POST['organisation_id'] ?? '';
        $volunteer_ids = $_POST['volunteer_ids'] ?? [];
        
        // Validate required fields - make sure all fields are filled
        if (empty($title) || empty($location) || empty($description) || empty($date)) {
            $error = 'Please fill in all required fields.';
        } elseif (strlen($title) > 200) {
            $error = 'Event title must be 200 characters or less.';
        } elseif (strlen($location) > 200) {
            $error = 'Location must be 200 characters or less.';
        } elseif (strlen($description) > 1000) {
            $error = 'Description must be 1000 characters or less.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $error = 'Please enter a valid date.';
        } elseif (strtotime($date) < strtotime('today')) {
            $error = 'Event date cannot be in the past.';
        } else {
            try {
                if ($action == 'add') {
                    $query = "INSERT INTO events (title, location, description, date, organisation_id) VALUES (:title, :location, :description, :date, :organisation_id)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':title', $title);
                    $stmt->bindParam(':location', $location);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':date', $date);
                    $org_id = $organisation_id ?: null;
                    $stmt->bindParam(':organisation_id', $org_id);
                    $stmt->execute();
                    
                    $event_id = $db->lastInsertId();
                    $message = 'Event added successfully!';
                    
                } else {
                    $event_id = $_POST['event_id'];
                    $query = "UPDATE events SET title = :title, location = :location, description = :description, date = :date, organisation_id = :organisation_id WHERE event_id = :event_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':title', $title);
                    $stmt->bindParam(':location', $location);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':date', $date);
                    $org_id = $organisation_id ?: null;
                    $stmt->bindParam(':organisation_id', $org_id);
                    $stmt->bindParam(':event_id', $event_id);
                    $stmt->execute();
                    
                    $message = 'Event updated successfully!';
                }
                
                // Handle volunteer assignments - always remove existing and add new ones
                // Remove existing assignments
                $delete_query = "DELETE FROM volunteer_event WHERE event_id = :event_id";
                $delete_stmt = $db->prepare($delete_query);
                $delete_stmt->bindParam(':event_id', $event_id);
                $delete_stmt->execute();

                // Add new assignments if any
                if (!empty($volunteer_ids)) {
                    $insert_query = "INSERT INTO volunteer_event (event_id, volunteer_id) VALUES (:event_id, :volunteer_id)";
                    $insert_stmt = $db->prepare($insert_query);
                    foreach ($volunteer_ids as $volunteer_id) {
                        $insert_stmt->bindParam(':event_id', $event_id);
                        $insert_stmt->bindParam(':volunteer_id', $volunteer_id);
                        $insert_stmt->execute();
                    }
                }
                
                if ($action == 'add') {
                    $action = 'list';
                }
                
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    } elseif ($action == 'delete') {
        $event_id = $_POST['event_id'] ?? '';
        if ($event_id) {
            try {
                // First delete volunteer assignments
                $delete_assignments = "DELETE FROM volunteer_event WHERE event_id = :event_id";
                $stmt_assignments = $db->prepare($delete_assignments);
                $stmt_assignments->bindParam(':event_id', $event_id);
                $stmt_assignments->execute();
                
                // Then delete the event               
                $query = "DELETE FROM events WHERE event_id = :event_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':event_id', $event_id);
                $stmt->execute();
                $message = 'Event deleted successfully!';
                $action = 'list';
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
    $search_where = "WHERE e.title LIKE :search OR e.location LIKE :search OR e.description LIKE :search";
    $search_params[':search'] = "%$search%";
}

// Get events list
$events = [];
try {
    $query = "SELECT e.*, o.org_name, 
              (SELECT COUNT(*) FROM volunteer_event ve WHERE ve.event_id = e.event_id) as volunteer_count
              FROM events e 
              LEFT JOIN organisations o ON e.organisation_id = o.organisation_id 
              $search_where 
              ORDER BY e.date DESC";
    $stmt = $db->prepare($query);
    foreach ($search_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Get organizations for dropdown
$organisations = [];
try {
    $stmt = $db->query("SELECT organisation_id, org_name FROM organisations ORDER BY org_name");
    $organisations = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Get volunteers for dropdown
$volunteers = [];
try {
    $stmt = $db->query("SELECT volunteer_id, full_name, status FROM volunteers ORDER BY full_name");
    $volunteers = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Get event details for editing/viewing
$event = null;
if (($action == 'edit' || $action == 'view') && isset($_GET['id'])) {
    try {
        $query = "SELECT e.*, o.org_name FROM events e 
        LEFT JOIN organisations o ON e.organisation_id = o.organisation_id 
        WHERE e.event_id = :event_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':event_id', $_GET['id']);
        $stmt->execute();
        $event = $stmt->fetch();
        
        if ($event) {
            // Get assigned volunteers
            $query = "SELECT volunteer_id FROM volunteer_event WHERE event_id = :event_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':event_id', $_GET['id']);
            $stmt->execute();
            $event['assigned_volunteers'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $error = 'Event not found.';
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
    <title>Events Management - CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 181vh;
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
                        <a class="nav-link active" href="events.php">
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
                        <h1>Events Management</h1>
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
                        <!-- Events List -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Events</h5>
                                <a href="?action=add" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add New Event
                                </a>
                            </div>
                            <div class="card-body">
                                <!-- Search -->
                                <form class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="search" class="visually-hidden">Search events</label>
                                        <input type="text" class="form-control" id="search" name="search" placeholder="Search events..." value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-outline-primary">Search</button>
                                        <?php if ($search): ?>
                                            <a href="events.php" class="btn btn-outline-secondary ms-2">Clear</a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                                
                                <?php if (empty($events)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                        <h5>No events found</h5>
                                        <p class="text-muted"><?php echo $search ? 'Try adjusting your search terms.' : 'Get started by adding your first event.'; ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped" id="eventsTable">
                                            <thead>
                                                <tr>
                                                    <th>Title</th>
                                                    <th>Date</th>
                                                    <th>Location</th>
                                                    <th>Organization</th>
                                                    <th>Volunteers</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($events as $event): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars(substr($event['description'], 0, 100)) . (strlen($event['description']) > 100 ? '...' : ''); ?></small>
                                                        </td>
                                                        <td><?php echo date('M j, Y', strtotime($event['date'])); ?></td>
                                                        <td><?php echo htmlspecialchars($event['location']); ?></td>
                                                        <td><?php echo htmlspecialchars($event['org_name'] ?? 'N/A'); ?></td>
                                                        <td>
                                                            <span class="badge bg-info"><?php echo $event['volunteer_count']; ?> volunteers</span>
                                                        </td>
                                                        <td>
                                                            <div class="btn-group" role="group">
                                                                <a href="?action=view&id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                                <a href="?action=edit&id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-warning">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                        onclick="confirmDelete(<?php echo $event['event_id']; ?>, '<?php echo htmlspecialchars(addslashes($event['title'])); ?>')">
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
                        <!-- Add/Edit Event Form -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><?php echo $action == 'add' ? 'Add New Event' : 'Edit Event'; ?></h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="?action=<?php echo $action; ?>">
                                    <?php if ($action == 'edit'): ?>
                                        <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
                                    <?php endif; ?>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="title" class="form-label">Event Title *</label>
                                                <input type="text" class="form-control" id="title" name="title" 
                                                        value="<?php echo htmlspecialchars($event['title'] ?? ''); ?>" 
                                                        maxlength="200" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="date" class="form-label">Event Date *</label>
                                                <input type="date" class="form-control" id="date" name="date" 
                                                       value="<?php echo $event['date'] ?? ''; ?>" 
                                                       min="<?php echo date('Y-m-d'); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="location" class="form-label">Location *</label>
                                        <input type="text" class="form-control" id="location" name="location" 
                                                value="<?php echo htmlspecialchars($event['location'] ?? ''); ?>" 
                                                maxlength="200" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description *</label>
                                        <textarea class="form-control" id="description" name="description" rows="4" 
                                                  maxlength="1000" required><?php echo htmlspecialchars($event['description'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="organisation_id" class="form-label">Organization</label>
                                        <select class="form-select" id="organisation_id" name="organisation_id">
                                            <option value="">Select Organization</option>
                                            <?php foreach ($organisations as $org): ?>
                                                <option value="<?php echo $org['organisation_id']; ?>" 
                                                        <?php echo ($event['organisation_id'] ?? '') == $org['organisation_id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($org['org_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Assign Volunteers</label>
                                        <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                            <?php foreach ($volunteers as $volunteer): ?>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" 
                                                           name="volunteer_ids[]" 
                                                           value="<?php echo $volunteer['volunteer_id']; ?>"
                                                           id="volunteer_<?php echo $volunteer['volunteer_id']; ?>"
                                                           <?php echo in_array($volunteer['volunteer_id'], $event['assigned_volunteers'] ?? []) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="volunteer_<?php echo $volunteer['volunteer_id']; ?>">
                                                        <?php echo htmlspecialchars($volunteer['full_name']); ?>
                                                        <span class="badge bg-<?php echo $volunteer['status'] == 'active' ? 'success' : ($volunteer['status'] == 'hired' ? 'primary' : 'secondary'); ?> ms-2">
                                                            <?php echo ucfirst($volunteer['status']); ?>
                                                        </span>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <small class="form-text text-muted">Select volunteers to assign to this event</small>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i><?php echo $action == 'add' ? 'Add Event' : 'Update Event'; ?>
                                        </button>
                                        <a href="events.php" class="btn btn-secondary">Cancel</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                    <?php elseif ($action == 'view'): ?>
                        <!-- View Event Details -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Event Details</h5>
                                <div>
                                    <a href="?action=edit&id=<?php echo $event['event_id']; ?>" class="btn btn-warning">
                                        <i class="fas fa-edit me-2"></i>Edit
                                    </a>
                                    <a href="events.php" class="btn btn-secondary">Back to List</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <h3><?php echo htmlspecialchars($event['title']); ?></h3>
                                        <p class="text-muted">
                                            <i class="fas fa-calendar me-2"></i><?php echo date('l, F j, Y', strtotime($event['date'])); ?>
                                        </p>
                                        <p class="text-muted">
                                            <i class="fas fa-map-marker-alt me-2"></i><?php echo htmlspecialchars($event['location']); ?>
                                        </p>
                                        <?php if ($event['org_name']): ?>
                                            <p class="text-muted">
                                                <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($event['org_name']); ?>
                                            </p>
                                        <?php endif; ?>
                                        
                                        <h5>Description</h5>
                                        <p><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Assigned Volunteers</h6>
                                            </div>
                                            <div class="card-body">
                                                <?php if (!empty($event['assigned_volunteers'])): ?>
                                                    <ul class="list-unstyled">
                                                        <?php foreach ($event['assigned_volunteers'] as $volunteer_id): ?>
                                                            <?php 
                                                            $volunteer = array_filter($volunteers, function($v) use ($volunteer_id) {
                                                                return $v['volunteer_id'] == $volunteer_id;
                                                            });
                                                            $volunteer = reset($volunteer);
                                                            if ($volunteer): ?>
                                                            <li class="mb-2">
                                                                <i class="fas fa-user me-2"></i>
                                                                <?php echo htmlspecialchars($volunteer['full_name']); ?>
                                                                <span class="badge bg-<?php echo $volunteer['status'] == 'active' ? 'success' : ($volunteer['status'] == 'hired' ? 'primary' : 'secondary'); ?> ms-2">
                                                                    <?php echo ucfirst($volunteer['status']); ?>
                                                                </span>
                                                            </li>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                <?php else: ?>
                                                    <p class="text-muted">No volunteers assigned</p>
                                                <?php endif; ?>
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
                    <p>Are you sure you want to delete the event "<span id="eventTitle"></span>"?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="?action=delete" style="display: inline;">
                        <input type="hidden" name="event_id" id="deleteEventId">
                        <button type="submit" class="btn btn-danger">Delete Event</button>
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
            $('#eventsTable').DataTable({
                pageLength: 10,
                order: [[1, 'desc']],
                dom: 'rtip' // Remove search and length controls
            });
        });
        
        function confirmDelete(eventId, eventTitle) {
            document.getElementById('eventTitle').textContent = eventTitle;
            document.getElementById('deleteEventId').value = eventId;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
</body>
</html>
