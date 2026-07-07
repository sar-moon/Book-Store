<?php
require_once 'includes/config.php';

echo "DB Connected OK<br>";

$search = 'test';
$query = "SELECT b.*, c.name as category_name FROM books b LEFT JOIN categories c ON b.category_id = c.id WHERE 1=1";
$params = [];
$types = "";

if ($search) {
    $query .= " AND (b.title LIKE ? OR b.author LIKE ?)";
    $search_param = "%{$search}%";
    array_push($params, $search_param, $search_param);
    $types .= "ss";
}

$query .= " ORDER BY b.title";
echo "Query: $query<br>";
echo "Types: $types<br>";
echo "Params: " . print_r($params, true) . "<br>";

$stmt = mysqli_prepare($conn, $query);
if (!$stmt) {
    die("Prepare failed: " . mysqli_error($conn));
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result === false) {
    die("get_result failed");
}

echo "Rows found: " . mysqli_num_rows($result) . "<br>";

while ($book = mysqli_fetch_assoc($result)) {
    echo "Book: " . htmlspecialchars($book['title']) . "<br>";
}

echo "Done.";

