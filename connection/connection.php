<?php
// Database connection file for CommunityLink
// This file handles connecting to the MySQL database

$db_hostname = "localhost";
$db_username = "root";
$db_password = "";
$db_name = "communitylink";
$dsn = "mysql:host=$db_hostname;dbname=$db_name";

// Function to get database connection
function getConnection() {
    global $dsn, $db_username, $db_password;
    
    try {
        $dbh = new PDO($dsn, $db_username, $db_password);
        $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $dbh;
    } catch(PDOException $exception) {
        displayPDOError($exception);
        return null;
    }
}

// Function to display PDO errors
function displayPDOError(PDOException $exception): void {
    // Set appropriate headers and HTTP response to display error message
    header('HTTP/1.1 400 Bad Request');
    header('Content-Type:text/plain');
    // Show error messages of the exception when execution is failed
    echo "Connection error: " . $exception->getMessage();
}

// Keep the old class for backward compatibility
class Database {
    public function getConnection() {
        return getConnection();
    }
}
?>
