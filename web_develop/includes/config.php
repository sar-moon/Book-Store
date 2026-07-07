<?php
// Database configuration
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '@yadetan'); 
define('DB_NAME', 'bookstore_db');
define('DB_PORT', 3306); // Reverting to default 3306. Change back to 3307 ONLY if XAMPP confirms it.

// Set mysqli to throw exceptions for better error handling
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Create connection
try {
    $conn = mysqli_init();
    // Increase timeout slightly to allow for slower handshakes on some systems
    mysqli_options($conn, MYSQLI_OPT_CONNECT_TIMEOUT, 10); 
    if (!mysqli_real_connect($conn, DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT)) {
        throw new Exception(mysqli_connect_error());
    }
} catch (mysqli_sql_exception $e) {
    // Check if error is "Unknown database"
    if (strpos($e->getMessage(), "Unknown database") !== false) {
        // The path is relative to the web root. Adjust '/web_develop/' if your project is in a different folder or at the root.
        $setup_path = '/web_develop/setup_database.php';
        die("<strong>Error:</strong> Database '" . DB_NAME . "' does not exist.<br>Please run <a href='{$setup_path}'>setup_database.php</a> to create it.");
    }
    // Other connection errors
    die("<strong>Connection failed:</strong> " . $e->getMessage() . "<br><br><strong>To fix this:</strong><br>1. Open <strong>XAMPP Control Panel</strong> and click 'Start' next to MySQL.<br>2. Check the 'Port' column in XAMPP. If it's not 3306, update DB_PORT in this file.<br>3. Verify your database password.");
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Site settings
define('SITE_NAME', 'Bookstore');
// The URL to the project root. Adjust '/web_develop' if your project is in a different folder or at the root.
define('SITE_URL', 'http://localhost/web_develop');

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && strtolower(trim($_SESSION['user_role'])) === 'admin';
}

// Function to check if user is seller
function isSeller() {
    return isset($_SESSION['user_role']) && strtolower(trim($_SESSION['user_role'])) === 'seller';
}

// Function to redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Function to sanitize input.
// NOTE: This is not a secure way to prevent SQL injection.
// You should use prepared statements instead.
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}

/**
 * Sends a notification to the admin mobile number (+251924365157) for order events.
 * @param int $order_id The ID of the order.
 * @param float $total_amount The total amount of the order.
 * @param string $status The status of the order (e.g., 'placed', 'delivered').
 */
function sendOrderNotification($order_id, $total_amount, $status = 'placed') {
    // Telegram Credentials
    $bot_token = "8744331963:AAEL0Fvlw2o1y5-owtt-1LxvuO-9yyN0N58"; // API Token @BotFather irraa argatte
    $chat_id = "5309554712"; // Chat ID kee @userinfobot irraa argatte
    $customer_name = $_SESSION['user_name'] ?? 'Customer';

    if ($status === 'delivered') {
        $message = "✅ *Bookstore Update*\n\nOrder #$order_id has been *DELIVERED*.\nTotal Amount: $$total_amount.";
    } else {
        $message = "🔔 *New Order Alert!*\n\nCustomer: *$customer_name*\nOrder: #$order_id\nTotal: *$$total_amount*\n\nPlease check the admin dashboard for details.";
    }

    $url = "https://api.telegram.org/bot$bot_token/sendMessage";
    
    $data = [
        'chat_id' => $chat_id,
        'text' => $message,
        'parse_mode' => 'Markdown'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    
    if ($response === false) {
        $error_msg = curl_error($ch);
        error_log("Telegram Notification Error: " . $error_msg);
    }
    
    curl_close($ch);
    return $response;
}

/**
 * Gets the count of pending orders for admin notifications.
 * @return int The number of pending orders.
 */
function getPendingOrderCount() {
    global $conn;
    if (!isAdmin()) {
        return 0;
    }
    // Check if orders table exists before querying
    $table_exists_query = "SHOW TABLES LIKE 'orders'";
    $result = mysqli_query($conn, $table_exists_query);
    if (!$result || mysqli_num_rows($result) == 0) {
        return 0; // Table doesn't exist
    }

    $query = "SELECT COUNT(*) AS count FROM orders WHERE status = 'pending'";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        error_log("Failed to prepare statement for pending order count: " . mysqli_error($conn));
        return 0;
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    return (int)($row['count'] ?? 0);
}

/**
 * Adds a notification for a specific user.
 */
function addNotification($user_id, $message) {
    global $conn;

    // Check if notifications table exists to avoid breaking transactions
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'notifications'");
    if (mysqli_num_rows($table_check) == 0) {
        return false;
    }

    $query = "INSERT INTO notifications (user_id, message) VALUES (?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "is", $user_id, $message);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

/**
 * Gets the count of unread notifications for a user from the notifications table.
 */
function getUserNotificationCount($user_id) {
    global $conn;

    // Check if notifications table exists to avoid fatal error if database is not updated
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'notifications'");
    if (mysqli_num_rows($table_check) == 0) {
        return 0;
    }

    $query = "SELECT COUNT(*) AS count FROM notifications WHERE user_id = ? AND is_read = 0";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    return (int)($row['count'] ?? 0);
}
?>
