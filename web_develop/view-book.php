<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'] ?? 0;

if ($book_id <= 0) {
    die("Error: Invalid book ID.");
}

// Security Check: Admin, Manual access, or COMPLETED order required
if (!isAdmin()) {
    $check_query = "SELECT 1 FROM books b 
                    LEFT JOIN user_books ub ON b.id = ub.book_id AND ub.user_id = ?
                    LEFT JOIN order_items oi ON b.id = oi.book_id
                    LEFT JOIN orders o ON oi.order_id = o.id AND o.user_id = ? AND o.status = 'completed'
                    WHERE b.id = ? AND (ub.id IS NOT NULL OR o.id IS NOT NULL)";
    
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, "iii", $user_id, $user_id, $book_id);
    mysqli_stmt_execute($check_stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($check_stmt)) === 0) {
        die("Error: Digital access denied. Access is granted only after payment confirmation.");
    }
}

// Fetch book file path
$query = "SELECT file_url FROM books WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

if (!$book || empty($book['file_url'])) {
    die("Error: No file specified for this book.");
}

$file_path = __DIR__ . '/' . $book['file_url'];

if (!file_exists($file_path)) {
    die("Error: File not found on server.");
}

// Get file info
$file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
$file_size = filesize($file_path);

// Set appropriate content type for inline viewing (not download)
switch ($file_extension) {
    case 'pdf':
        $content_type = 'application/pdf';
        break;
    case 'ppt':
        $content_type = 'application/vnd.ms-powerpoint';
        break;
    case 'pptx':
        $content_type = 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
        break;
    default:
        $content_type = 'application/octet-stream';
}

// Set headers for INLINE viewing (not download)
header('Content-Type: ' . $content_type);
header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
header('Accept-Ranges: bytes');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Disable output compression for binary streaming (helps PDF rendering)
@ini_set('zlib.output_compression', 'Off');

// Clear output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Stream file with Range support (required by some PDF viewers)
$fp = fopen($file_path, 'rb');
if ($fp === false) {
    echo "Error: Unable to open file.";
    exit;
}

$start = 0;
$end = $file_size - 1;
$length = $file_size;

if (isset($_SERVER['HTTP_RANGE'])) {
    if (preg_match('/bytes=\s*(\d*)-(\d*)/i', $_SERVER['HTTP_RANGE'], $matches)) {
        if ($matches[1] !== '') {
            $start = (int)$matches[1];
        }
        if ($matches[2] !== '') {
            $end = (int)$matches[2];
        }
        if ($start > $end || $start >= $file_size) {
            header('HTTP/1.1 416 Range Not Satisfiable');
            header("Content-Range: bytes */{$file_size}");
            fclose($fp);
            exit;
        }
        $end = min($end, $file_size - 1);
        $length = ($end - $start) + 1;

        header('HTTP/1.1 206 Partial Content');
        header("Content-Range: bytes {$start}-{$end}/{$file_size}");
    }
}

header('Content-Length: ' . $length);

fseek($fp, $start);

$buffer = 8192;
while (!feof($fp) && $length > 0) {
    $read = ($length > $buffer) ? $buffer : $length;
    $data = fread($fp, $read);
    if ($data === false) {
        break;
    }
    echo $data;
    flush();
    $length -= strlen($data);
}

fclose($fp);
exit;
?>
