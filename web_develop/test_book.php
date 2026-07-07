<?php
require_once 'includes/config.php';

// First, make sure file_url column exists
$column_check = mysqli_query($conn, "SHOW COLUMNS FROM books LIKE 'file_url'");
if (mysqli_num_rows($column_check) == 0) {
    // Add the column
    mysqli_query($conn, "ALTER TABLE books ADD COLUMN file_url VARCHAR(255) AFTER image_url");
    echo "Added file_url column to database.<br>";
}

// Add a test book with a sample file (you can replace this with actual file path)
$title = "Test Book for Open Button";
$author = "Test Author";
$description = "This is a test book to demonstrate the Open Book button";
$price = 10.00;
$file_url = "assets/files/books/sample.pdf"; // You'll need to upload an actual file

// Check if test book already exists
$check = mysqli_query($conn, "SELECT id FROM books WHERE title = '$title'");
if (mysqli_num_rows($check) == 0) {
    $query = "INSERT INTO books (title, author, description, price, file_url) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "sssds", $title, $author, $description, $price, $file_url);
    mysqli_stmt_execute($stmt);
    echo "Added test book with file URL.<br>";
} else {
    echo "Test book already exists.<br>";
}

echo "<h3>Current Books:</h3>";
$result = mysqli_query($conn, "SELECT id, title, file_url FROM books ORDER BY id DESC LIMIT 5");
while($book = mysqli_fetch_assoc($result)) {
    $has_file = !empty($book['file_url']) ? "✅ Has File" : "❌ No File";
    echo "ID: " . $book['id'] . " - " . $book['title'] . " - " . $has_file . "<br>";
}

echo "<br><a href='books.php'>Go to Books Page</a>";
?>
