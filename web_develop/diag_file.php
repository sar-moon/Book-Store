<?php
file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "Step 1: Before config.php\n");
require_once 'includes/config.php';
file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "Step 2: After config.php\n", FILE_APPEND);
file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "Step 3: DB connected? " . (isset($conn) ? 'YES' : 'NO') . "\n", FILE_APPEND);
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
file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "Step 4: Query built\n", FILE_APPEND);
try {
    $stmt = mysqli_prepare($conn, $query);
    file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "Step 5: Prepared\n", FILE_APPEND);
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "Step 6: Bound\n", FILE_APPEND);
    mysqli_stmt_execute($stmt);
    file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "Step 7: Executed\n", FILE_APPEND);
    $result = mysqli_stmt_get_result($stmt);
    file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "Step 8: Result got\n", FILE_APPEND);
    file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "Rows: " . mysqli_num_rows($result) . "\n", FILE_APPEND);
} catch (Exception $e) {
    file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
}
file_put_contents('c:/xampp/htdocs/web_develop/diag_log.txt', "Done.\n", FILE_APPEND);

