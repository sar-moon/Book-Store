<?php
require_once 'includes/config.php';

echo "<h2>Admin Account Recovery Tool</h2>";

// First, check if the users table even exists
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if (mysqli_num_rows($table_check) == 0) {
    echo "<div style='color:red; border: 2px solid red; padding: 15px;'>";
    echo "<h3>❌ Error: The 'users' table does not exist.</h3>";
    echo "Please run the database setup first: <a href='setup_database.php'>setup_database.php</a>";
    echo "</div>";
    exit;
}

// Ensure the role column exists in the users table
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'role'");
if (mysqli_num_rows($check_column) == 0) {
    echo "Adding 'role' column to users table...<br>";
    if (mysqli_query($conn, "ALTER TABLE users ADD COLUMN role VARCHAR(20) DEFAULT 'customer' AFTER password")) {
        echo "✅ Column added successfully.<br>";
    } else {
        die("❌ Error adding column: " . mysqli_error($conn));
    }
}

$email = 'yadetamiru@gmail.com';
$password = '@1234@ab';
$name = 'Admin User';
$role = 'admin'; // Must be exactly 'admin'

// Hash the password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Check if user already exists
$check_user = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
mysqli_stmt_bind_param($check_user, "s", $email);
mysqli_stmt_execute($check_user);
$result = mysqli_stmt_get_result($check_user);

if (mysqli_num_rows($result) > 0) {
    // Update existing user to ensure they are an admin
    echo "User exists ($email). Resetting password and ensuring Admin status...<br>";
    $stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, role = 'admin', name = ? WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "sss", $hashed_password, $name, $email);
} else {
   
    echo "Creating new Admin user ($email)...<br>";
    $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
    mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hashed_password);
}

if (mysqli_stmt_execute($stmt)) {
    echo "<div style='color:green; border: 2px solid green; padding: 20px; margin-top: 20px;'>";
    echo "<h3>✅ Success! Admin account is ready.</h3>";
    echo "Email: <b>$email</b><br>";
    echo "Password: <b>$password</b><br>";
    echo "<br><a href='login.php' style='padding: 10px; background: #27ae60; color: white; text-decoration: none; border-radius: 5px;'>Proceed to Login</a>";
    echo "</div>";
} else {
    echo "<h3 style='color:red;'>❌ Error: " . mysqli_error($conn) . "</h3>";
}
?>