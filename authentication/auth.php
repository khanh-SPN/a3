<?php
// Authentication system for CommunityLink
// This file contains all the functions needed for user login/logout

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// Function to check if user is logged in
function isLoggedIn() {
	return !empty($_SESSION['user_id']);
}

// Get the correct path to login page
function resolveLoginPath() {
	// If we're in pages folder, go up one level to find login.php
	if (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) {
		return '../login.php';
	} else {
		return 'login.php';
	}
}

// Function to require login - redirect to login page if not logged in
function requireLogin() {
	if (!isLoggedIn()) {
		header('Location: ' . resolveLoginPath());
		exit();
	}

	// Check if user still exists in database (basic security check)
	$connPath = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../connection/connection.php' : 'connection/connection.php';
	if (file_exists($connPath)) {
		require_once $connPath;
		try {
			$db = (new Database())->getConnection();
			$stmt = $db->prepare('SELECT user_id, username, role, volunteer_id FROM users WHERE user_id = :id');
			$stmt->execute([':id' => $_SESSION['user_id']]);
			$user = $stmt->fetch();
			
			// If user not found, log them out
			if (!$user) {
				logout();
			}
			
			// Update session with current user info
			$_SESSION['username'] = $user['username'];
			$_SESSION['role'] = $user['role'];
			$_SESSION['volunteer_id'] = $user['volunteer_id'];
			
		} catch (Exception $e) {
			// If database error, just continue (don't break the page)
		}
	}
}

// Function to require admin access - only admins can access
function requireAdmin() {
	requireLogin(); // First check if user is logged in
	if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
		header('Location: ' . resolveLoginPath());
		exit();
	}
}

// Function to check if user is volunteer
function isVolunteer() {
	return isset($_SESSION['role']) && $_SESSION['role'] === 'volunteer';
}

// Function to log out user - clear session and redirect to login
function logout() {
	// Clear all session data
	$_SESSION = [];

	// Clear session cookie if it exists
	if (ini_get('session.use_cookies')) {
		$params = session_get_cookie_params();
		setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
	}

	// Destroy the session
	session_destroy();
	
	// Redirect to login page
	header('Location: ' . resolveLoginPath());
	exit();
}

// Function to hash password - use PHP's built-in password hashing
function hashPassword($password) {
	return password_hash($password, PASSWORD_DEFAULT);
}
?>
