<?php
// setup_database.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$config_path = __DIR__ . '/includes/config.php';
$sql_path = __DIR__ . '/updated_database.sql';

if (!file_exists($config_path)) die("Config file missing.");
if (!file_exists($sql_path)) die("SQL file missing.");

// Extract credentials manually to avoid including the crashing config file
$config_content = file_get_contents($config_path);

function get_conf($name, $content) {
    if (preg_match("/define\(['\"]{$name}['\"]\s*,\s*['\"](.*?)['\"]\)/", $content, $m)) return $m[1];
    if (preg_match("/define\(['\"]{$name}['\"]\s*,\s*([0-9]+)\)/", $content, $m)) return $m[1];
    return '';
}

$host = get_conf('DB_HOST', $config_content) ?: '127.0.0.1';
$user = get_conf('DB_USER', $config_content) ?: 'root';
$pass = get_conf('DB_PASS', $config_content);
$port = get_conf('DB_PORT', $config_content) ?: 3306;

echo "<h3>Bookstore Database Setup</h3>";
echo "Connecting to MySQL server at $host:$port...<br>";

// Connect without DB name
try {
    $conn = new mysqli($host, $user, $pass, "", (int)$port);
} catch (Exception $e) {
    die("Connection failed: " . $e->getMessage() . "<br>Please check username/password in includes/config.php");
}

echo "Reading database.sql...<br>";
$sql = file_get_contents($sql_path);

echo "Creating database and tables...<br>";
if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) $res->free();
    } while ($conn->more_results() && $conn->next_result());
    echo "<h3 style='color:green'>Success! Database created.</h3>";
    echo "<a href='index.php'>Click here to go to the Home Page</a>";
} else {
    echo "<h3 style='color:red'>Error: " . $conn->error . "</h3>";
}
$conn->close();
?>