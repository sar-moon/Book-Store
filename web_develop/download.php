<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

if ($book_id <= 0) {
    die("Error: Invalid book ID.");
}

// Security Check: Has the user purchased this book? (Admins bypass this)
if (!isAdmin()) {
    $has_access = false;
    $has_pending_payment = false;

    // Check for direct access (via user_books table) or completed order
    $access_check_query = "SELECT 1 FROM books b 
                           LEFT JOIN user_books ub ON b.id = ub.book_id AND ub.user_id = ?
                           LEFT JOIN order_items oi ON b.id = oi.book_id
                           LEFT JOIN orders o ON oi.order_id = o.id AND o.user_id = ? AND o.status = 'completed'
                           WHERE b.id = ? AND (ub.id IS NOT NULL OR o.id IS NOT NULL)";
    
    $access_stmt = mysqli_prepare($conn, $access_check_query);
    mysqli_stmt_bind_param($access_stmt, "iii", $user_id, $user_id, $book_id);
    mysqli_stmt_execute($access_stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($access_stmt)) > 0) {
        $has_access = true;
    }
    mysqli_stmt_close($access_stmt);

    // If no access yet, check if there's a pending order for this book
    if (!$has_access) {
        $pending_check_query = "SELECT 1 FROM order_items oi 
                                JOIN orders o ON oi.order_id = o.id 
                                WHERE oi.book_id = ? AND o.user_id = ? AND o.status = 'pending'";
        $pending_stmt = mysqli_prepare($conn, $pending_check_query);
        mysqli_stmt_bind_param($pending_stmt, "ii", $book_id, $user_id);
        mysqli_stmt_execute($pending_stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($pending_stmt)) > 0) {
            $has_pending_payment = true;
        }
        mysqli_stmt_close($pending_stmt);
    }

    if (!$has_access) { // If after all checks, user still doesn't have access
        if ($has_pending_payment) {
            die("Error: Payment pending. Please wait for admin confirmation.");
        } else {
            die("Error: Access denied. Please purchase this book.");
        }
    }
}

// Fetch book details
$query = "SELECT title, file_url FROM books WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

if (!$book || empty($book['file_url'])) {
    die("Error: File not found.");
}

$file_path = __DIR__ . '/' . $book['file_url'];

if (!file_exists($file_path)) {
    die("Error: File not found on server.");
}

// Get file info
$file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
$file_size = filesize($file_path);

// Set appropriate content type based on file extension
switch ($file_extension) {
    case 'pdf':
        $content_type = 'application/pdf';
        break;
    case 'ppt':
        $content_type = 'application/vnd.ms-powerpoint';
        break;
    case 'pptx':
        $content_type = 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
        break;
    default:
        $content_type = 'application/octet-stream';
}

// Clean book name for filename
$safe_book_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $book['title']);
$filename = $safe_book_name . '.' . $file_extension;

// Set headers for download
header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . $file_size);
header('Cache-Control: private, no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Clear output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Read and output file
readfile($file_path);
exit;
?>
