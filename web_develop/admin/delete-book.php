<?php
require_once '../includes/config.php';

// Check if user is admin
if (!isAdmin()) {
    redirect('../login.php');
}

// Check if book ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "No book ID provided!";
    redirect('manage-books.php');
}

$book_id = (int)$_GET['id'];

// Maintenance: Ensure is_deleted column exists for soft delete
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM books LIKE 'is_deleted'");
if (mysqli_num_rows($col_check) == 0) {
    mysqli_query($conn, "ALTER TABLE books ADD COLUMN is_deleted TINYINT(1) DEFAULT 0");
}

// First, check if book exists and get image URL
$query = "SELECT image_url, file_url FROM books WHERE id = $book_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    $_SESSION['error'] = "Book not found!";
    redirect('manage-books.php');
}

$book = mysqli_fetch_assoc($result);

// Check if book is in any orders
$check_orders = "SELECT id FROM order_items WHERE book_id = $book_id LIMIT 1";
$orders_result = mysqli_query($conn, $check_orders);

if (mysqli_num_rows($orders_result) > 0) {
    // Perform Soft Delete instead
    mysqli_query($conn, "UPDATE books SET is_deleted = 1 WHERE id = $book_id");
    $_SESSION['message'] = "Book has sales history. It has been archived and removed from the shop.";
    redirect('manage-books.php');
    exit();
}

// Delete the book
$delete_query = "DELETE FROM books WHERE id = $book_id";

if (mysqli_query($conn, $delete_query)) {
    // Delete image file if exists
    if (!empty($book['image_url'])) {
        $image_path = "../" . $book['image_url'];
        if (file_exists($image_path)) {
            unlink($image_path); // Delete the image file
        }
    }
    // Delete digital file if exists
    if (!empty($book['file_url'])) {
        $file_path = "../" . $book['file_url'];
        if (file_exists($file_path)) {
            unlink($file_path); // Delete the PDF/PPT file
        }
    }
    $_SESSION['message'] = "Book deleted successfully!";
} else {
    $_SESSION['error'] = "Error deleting book: " . mysqli_error($conn);
}

// Redirect back to manage books page
redirect('manage-books.php');
?>