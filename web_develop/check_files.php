<?php
require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('login.php');
}

echo "<h2>Current Books Status:</h2>";

// Check all books
$result = mysqli_query($conn, "SELECT id, title, author, file_url FROM books ORDER BY id DESC");

if (mysqli_num_rows($result) > 0) {
    while($book = mysqli_fetch_assoc($result)) {
        $has_file = !empty($book['file_url']) ? "✅ Has File" : "❌ No File";
        $file_path = $book['file_url'] ?: "None";
        echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0;'>";
        echo "<strong>ID: {$book['id']}</strong> - {$book['title']} by {$book['author']}<br>";
        echo "Status: $has_file<br>";
        echo "File: $file_path<br>";
        echo "</div>";
    }
} else {
    echo "No books found in database.";
}

echo "<br><h3>Solution:</h3>";
echo "<p>To see the Open Book button work with real content:</p>";
echo "<ol>";
echo "<li>Go to <a href='add-book.php'>Add Book</a></li>";
echo "<li>Fill in book details (title, author, price)</li>";
echo "<li><strong>Upload a real PDF or PPT file</strong> in the 'Book File' field</li>";
echo "<li>Click 'Register Book'</li>";
echo "<li>Go to <a href='books.php'>Books Page</a> to see the Open Book button</li>";
echo "</ol>";

// Add a quick test book form
echo "<br><h3>Quick Test - Add Book with File:</h3>";
echo "<form method='POST' action='add-book.php' enctype='multipart/form-data'>";
echo "<input type='text' name='title' placeholder='Book Title' required style='margin: 5px; padding: 5px;'><br>";
echo "<input type='text' name='author' placeholder='Author' required style='margin: 5px; padding: 5px;'><br>";
echo "<input type='number' name='price' step='0.01' min='0' placeholder='Price' required style='margin: 5px; padding: 5px;'><br>";
echo "<input type='file' name='book_file' accept='.pdf,.ppt,.pptx' required style='margin: 5px;'><br>";
echo "<button type='submit' style='margin: 5px; padding: 10px; background: #27ae60; color: white;'>Add Book with File</button>";
echo "</form>";
?>
