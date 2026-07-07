<?php
require_once '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Check if book ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Error: No book ID specified.");
}

$book_id = (int)$_GET['id'];

// Fetch book file path
$query = "SELECT title, file_url FROM books WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

if (!$book || empty($book['file_url'])) {
    die("Error: No file specified for this book.");
}

// Since file_url is stored relative to root (assets/...), 
// we add ../ to reach it from the admin folder
$file_path = '../' . $book['file_url'];

// Check if file exists on disk
if (!file_exists($file_path)) {
    die("Error: File not found on server at: " . $file_path);
}

// Serve the file
$mime_type = mime_content_type($file_path);
header("Content-Type: " . $mime_type);
readfile($file_path);
exit();