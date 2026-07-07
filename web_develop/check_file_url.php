<?php
require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('login.php');
}

$check = mysqli_query($conn, "SHOW COLUMNS FROM books LIKE 'file_url'");
if (mysqli_num_rows($check) > 0) {
    echo "✅ file_url column EXISTS in books table\n";
    
    // Check if any books have file_url set
    $result = mysqli_query($conn, "SELECT id, title, file_url FROM books WHERE file_url IS NOT NULL AND file_url != '' LIMIT 5");
    if (mysqli_num_rows($result) > 0) {
        echo "✅ Found books with file_url:\n";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "- Book ID {$row['id']}: {$row['title']} -> {$row['file_url']}\n";
        }
    } else {
        echo "⚠️ No books have file_url set (all are NULL/empty)\n";
    }
} else {
    echo "❌ file_url column MISSING from books table\n";
    echo "Please run: http://localhost/web_develop/update_database.php\n";
}
?>
