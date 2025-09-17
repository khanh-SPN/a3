<?php
// Messages management page for CommunityLink admin
// This page allows admin to view, reply to, and delete contact form messages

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
    if ($action == 'update') {
        // Get form data and clean it
        $message_id = $_POST['message_id'] ?? '';
        $is_replied = $_POST['is_replied'] ?? 0;
        
        if ($message_id) {
            try {
                $query = "UPDATE contact_messages SET is_replied = :is_replied WHERE message_id = :message_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':is_replied', $is_replied);
                $stmt->bindParam(':message_id', $message_id);
                $stmt->execute();
                
                $message = 'Message status updated successfully!';
                $_GET['id'] = $message_id; // Set the ID for the view action
                
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    } elseif ($action == 'delete') {
        $message_id = $_POST['message_id'] ?? '';
        if ($message_id) {
            try {
                $query = "DELETE FROM contact_messages WHERE message_id = :message_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':message_id', $message_id);
                $stmt->execute();
                
                $message = 'Message deleted successfully!';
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
        $conditions[] = "(cm.name LIKE :search OR cm.email LIKE :search OR cm.message LIKE :search)";
        $search_params[':search'] = "%$search%";
    }
    if (!empty($status_filter)) {
        $conditions[] = "cm.is_replied = :status";
        $search_params[':status'] = $status_filter === 'replied' ? 1 : 0;
    }
    $search_where = "WHERE " . implode(' AND ', $conditions);
}

// Get messages list
$messages = [];
try {
    $query = "SELECT * FROM contact_messages cm $search_where ORDER BY cm.created_at DESC";
    $stmt = $db->prepare($query);
    foreach ($search_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $messages = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Get message details for viewing and editing
$contact_message = null;
if (($action == 'view' || $action == 'edit') && isset($_GET['id'])) {
    try {
        $query = "SELECT * FROM contact_messages WHERE message_id = :message_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':message_id', $_GET['id']);
        $stmt->execute();
        $contact_message = $stmt->fetch();
        if (!$contact_message) {
            $error = 'Message not found.';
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
    <title>Messages Management - CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 145vh;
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
        .message-preview {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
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
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-user-cog"></i>Users
                        </a>
                        <a class="nav-link active" href="messages.php">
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
                        <h1>Messages Management</h1>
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
                        <!-- Messages List -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Contact Form Messages</h5>
                            </div>
                            <div class="card-body">
                                <!-- Search and Filters -->
                                <form class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <label for="search" class="visually-hidden">Search messages</label>
                                        <input type="text" class="form-control" id="search" name="search" placeholder="Search messages..." value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label for="status" class="visually-hidden">Filter by status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="">All Messages</option>
                                            <option value="unreplied" <?php echo $status_filter === 'unreplied' ? 'selected' : ''; ?>>Unreplied</option>
                                            <option value="replied" <?php echo $status_filter === 'replied' ? 'selected' : ''; ?>>Replied</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-outline-primary">Filter</button>
                                        <?php if ($search || $status_filter): ?>
                                            <a href="messages.php" class="btn btn-outline-secondary ms-2">Clear</a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                                
                                <?php if (empty($messages)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-envelope fa-3x text-muted mb-3"></i>
                                        <h5>No messages found</h5>
                                        <p class="text-muted"><?php echo ($search || $status_filter) ? 'Try adjusting your search terms.' : 'No contact form submissions yet.'; ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped" id="messagesTable">
                                            <thead>
                                                <tr>
                                                    <th>From</th>
                                                    <th>Contact Info</th>
                                                    <th>Message Preview</th>
                                                    <th>Status</th>
                                                    <th>Date</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($messages as $msg): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($msg['name']); ?></strong>
                                                        </td>
                                                        <td>
                                                            <div><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($msg['email']); ?></div>
                                                            <div><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($msg['phone']); ?></div>
                                                        </td>
                                                        <td>
                                                            <div class="message-preview" title="<?php echo htmlspecialchars($msg['message']); ?>">
                                                                <?php echo htmlspecialchars(substr($msg['message'], 0, 100)) . (strlen($msg['message']) > 100 ? '...' : ''); ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <?php if ($msg['is_replied']): ?>
                                                                <span class="badge bg-success">Replied</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-warning">Unreplied</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?php echo date('M j, Y H:i', strtotime($msg['created_at'])); ?></td>
                                                        <td>
                                                            <div class="btn-group" role="group">
                                                                <a href="?action=view&id=<?php echo $msg['message_id']; ?>" class="btn btn-sm btn-outline-primary" title="View">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                                <a href="?action=edit&id=<?php echo $msg['message_id']; ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                        onclick="confirmDelete(<?php echo $msg['message_id']; ?>, '<?php echo htmlspecialchars(addslashes($msg['name'])); ?>')" title="Delete">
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
                        <!-- View Message Details -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Message Details</h5>
                                <div>
                                    <a href="?action=edit&id=<?php echo $contact_message['message_id']; ?>" class="btn btn-warning me-2">
                                        <i class="fas fa-edit me-2"></i>Edit
                                    </a>
                                    <a href="messages.php" class="btn btn-secondary">Back to List</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <h3>Message from <?php echo htmlspecialchars($contact_message['name']); ?></h3>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-envelope me-2"></i>Email</h6>
                                                <p><?php echo htmlspecialchars($contact_message['email']); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-phone me-2"></i>Phone</h6>
                                                <p><?php echo htmlspecialchars($contact_message['phone']); ?></p>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <h6><i class="fas fa-calendar me-2"></i>Received</h6>
                                            <p><?php echo date('l, F j, Y \a\t g:i A', strtotime($contact_message['created_at'])); ?></p>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <h6><i class="fas fa-comment me-2"></i>Message</h6>
                                            <div class="border rounded p-3 bg-light">
                                                <?php echo nl2br(htmlspecialchars($contact_message['message'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Message Status</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Current Status</label>
                                                    <div>
                                                        <?php if ($contact_message['is_replied']): ?>
                                                            <span class="badge bg-success">Replied</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning">Unreplied</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    <?php elseif ($action == 'edit'): ?>
                        <!-- Edit Message Status -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Edit Message Status</h5>
                                <div>
                                    <a href="?action=view&id=<?php echo $contact_message['message_id']; ?>" class="btn btn-secondary">Back to View</a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <h3>Message from <?php echo htmlspecialchars($contact_message['name']); ?></h3>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-envelope me-2"></i>Email</h6>
                                                <p><?php echo htmlspecialchars($contact_message['email']); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-phone me-2"></i>Phone</h6>
                                                <p><?php echo htmlspecialchars($contact_message['phone']); ?></p>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <h6><i class="fas fa-calendar me-2"></i>Received</h6>
                                            <p><?php echo date('l, F j, Y \a\t g:i A', strtotime($contact_message['created_at'])); ?></p>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <h6><i class="fas fa-comment me-2"></i>Message</h6>
                                            <div class="border rounded p-3 bg-light">
                                                <?php echo nl2br(htmlspecialchars($contact_message['message'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Update Status</h6>
                                            </div>
                                            <div class="card-body">
                                                <form method="POST" action="?action=update">
                                                    <input type="hidden" name="message_id" value="<?php echo $contact_message['message_id']; ?>">
                                                    <div class="mb-3">
                                                        <label for="is_replied" class="form-label">Status</label>
                                                        <select class="form-select" id="is_replied" name="is_replied">
                                                            <option value="0" <?php echo !$contact_message['is_replied'] ? 'selected' : ''; ?>>Unreplied</option>
                                                            <option value="1" <?php echo $contact_message['is_replied'] ? 'selected' : ''; ?>>Replied</option>
                                                        </select>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fas fa-save me-2"></i>Update Status
                                                    </button>
                                                </form>
                                                
                                                <hr>
                                                
                                                <div class="text-center">
                                                    <a href="mailto:<?php echo htmlspecialchars($contact_message['email']); ?>?subject=Re: Your message to CommunityLink&body=Dear <?php echo htmlspecialchars($contact_message['name']); ?>,%0A%0A[Your reply message here]%0A%0ABest regards,%0AAmy Tan%0ACommunityLink Coordinator" class="btn btn-outline-primary">
                                                        <i class="fas fa-reply me-2"></i>Reply via Email
                                                    </a>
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
                    <p>Are you sure you want to delete the message from "<span id="senderName"></span>"?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="?action=delete" style="display: inline;">
                        <input type="hidden" name="message_id" id="deleteMessageId">
                        <button type="submit" class="btn btn-danger">Delete Message</button>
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
            $('#messagesTable').DataTable({
                pageLength: 10,
                order: [[4, 'desc']],
                dom: 'rtip' // Remove search and length controls
            });
        });
        
        function confirmDelete(messageId, senderName) {
            document.getElementById('senderName').textContent = senderName;
            document.getElementById('deleteMessageId').value = messageId;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
</body>
</html>
