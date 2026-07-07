<?php
echo "Step 1: Before config.php\n";
require_once 'includes/config.php';
echo "Step 2: After config.php\n";
echo "Step 3: DB connected? " . (isset($conn) ? 'YES' : 'NO') . "\n";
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
echo "Step 4: Query built\n";
$stmt = mysqli_prepare($conn, $query);
echo "Step 5: Prepared\n";
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
echo "Step 6: Bound\n";
mysqli_stmt_execute($stmt);
echo "Step 7: Executed\n";
$result = mysqli_stmt_get_result($stmt);
echo "Step 8: Result got\n";
echo "Rows: " . mysqli_num_rows($result) . "\n";
echo "Done.\n";

