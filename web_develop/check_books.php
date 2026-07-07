<?php
require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('login.php');
}

// Check if file_url column exists
$column_check = mysqli_query($conn, "SHOW COLUMNS FROM books LIKE 'file_url'");
$column_exists = mysqli_num_rows($column_check) > 0;

echo "File URL column exists: " . ($column_exists ? "YES" : "NO") . "<br>";

// Show some sample books with file_url data
if ($column_exists) {
    $query = "SELECT id, title, file_url FROM books LIMIT 5";
    $result = mysqli_query($conn, $query);
    
    echo "<h3>Sample Books:</h3>";
    while($book = mysqli_fetch_assoc($result)) {
        echo "ID: " . $book['id'] . " - Title: " . $book['title'] . " - File URL: " . ($book['file_url'] ?: "NULL") . "<br>";
    }
} else {
    echo "<h3>Need to add file_url column first!</h3>";
    echo '<a href="update_database.php">Click here to update database</a>';
}
?>
