<?php
require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('login.php');
}

try {
    // Add file_url column to books table if it doesn't exist
    $check = mysqli_query($conn, "SHOW COLUMNS FROM books LIKE 'file_url'");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "ALTER TABLE books ADD COLUMN file_url VARCHAR(255) AFTER image_url");
        echo "✅ Added file_url column to books table.<br>";
    }

    // Create user_books table if it doesn't exist
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS user_books (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        book_id INT NOT NULL,
        purchase_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_purchase (user_id, book_id)
    )");
    echo "✅ user_books table is ready.<br>";

    // Create notifications table if it doesn't exist
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS notifications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    echo "✅ notifications table is ready.<br>";

    // Add columns to orders table for shipping and payment proof
    $order_columns = [
        'shipping_address' => "ALTER TABLE orders ADD COLUMN shipping_address TEXT AFTER total_amount",
        'shipping_city' => "ALTER TABLE orders ADD COLUMN shipping_city VARCHAR(100) AFTER shipping_address",
        'shipping_zip' => "ALTER TABLE orders ADD COLUMN shipping_zip VARCHAR(20) AFTER shipping_city",
        'shipping_country' => "ALTER TABLE orders ADD COLUMN shipping_country VARCHAR(100) AFTER shipping_zip",
        'payment_method' => "ALTER TABLE orders ADD COLUMN payment_method VARCHAR(50) AFTER shipping_country",
        'payment_screenshot' => "ALTER TABLE orders ADD COLUMN payment_screenshot VARCHAR(255) AFTER payment_method"
    ];

    foreach ($order_columns as $col => $sql) {
        $check = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE '$col'");
        if (mysqli_num_rows($check) == 0) {
            mysqli_query($conn, $sql);
            echo "✅ Added $col column to orders table.<br>";
        }
    }

    echo "<strong>Database update completed successfully!</strong>";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
