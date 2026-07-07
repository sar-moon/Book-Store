<?php
require_once '../includes/config.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$page_title = 'Manage Inventory';

// Maintenance: Ensure is_deleted column exists for soft delete
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM books LIKE 'is_deleted'");
if (mysqli_num_rows($col_check) == 0) {
    mysqli_query($conn, "ALTER TABLE books ADD COLUMN is_deleted TINYINT(1) DEFAULT 0");
}

// Fetch all books with categories
$query = "SELECT b.*, c.name as category_name 
          FROM books b 
          LEFT JOIN categories c ON b.category_id = c.id 
          WHERE (b.is_deleted = 0 OR b.is_deleted IS NULL)
          ORDER BY b.id DESC";
$result = mysqli_query($conn, $query);

include '../includes/header.php';
?>

<style>
    body {
        background:
            radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px),
            linear-gradient(0deg, rgba(255,255,255,0.05) 1px, transparent 1px),
            linear-gradient(to bottom, #075985 0%, #0ea5e9 100%);
        background-size: 30px 30px, 30px 30px, 30px 30px, 100% 100%;
        background-attachment: fixed;
    }
    .manage-panel {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(10px);
        border-radius: 18px;
        padding: 30px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        margin: 40px 0;
        border: 1px solid rgba(255, 255, 255, 0.5);
    }
    .btn-sm {
        padding: 6px 12px;
        font-size: 0.85rem;
        text-decoration: none;
        border-radius: 6px;
        font-weight: 600;
        margin-right: 5px;
    }
    .btn-edit { background: #dbeafe; color: #1e40af; }
    .btn-delete { background: #fee2e2; color: #991b1b; }
    .dashboard-table {
        width: 100%;
        border-collapse: collapse;
        background: white;
        border: 1px solid #cbd5e1;
    }
    .dashboard-table th, .dashboard-table td {
        border: 1px solid #cbd5e1;
        padding: 12px 15px;
        text-align: left;
    }
    .dashboard-table th {
        background-color: #f1f5f9;
        color: #334155;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.85rem;
    }
    .dashboard-table tr:hover {
        background-color: #f8fafc;
    }
    .btn-upload { background: #fef3c7; color: #92400e; }
</style>

<div class="container">
    <div class="manage-panel">
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error" style="margin-bottom: 20px;"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success" style="margin-bottom: 20px;"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
        <?php endif; ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <h2 style="margin: 0; color: #111827;">Inventory Management</h2>
            <a href="<?php echo SITE_URL; ?>/add-book.php" class="btn btn-primary" style="padding: 12px 25px; font-size: 1.1rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3); border: none; background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); transition: all 0.3s ease;"><i class="fas fa-plus-circle" style="margin-right: 8px;"></i>Add New Book</a>
        </div>

        <div class="table-wrap">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($book = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td>#<?php echo $book['id']; ?></td>
                            <td style="font-weight: 700; color: #111827;"><?php echo htmlspecialchars($book['title']); ?></td>
                            <td style="color: #6b7280;"><?php echo htmlspecialchars($book['author']); ?></td>
                            <td><?php echo htmlspecialchars($book['category_name'] ?? 'Uncategorized'); ?></td>
                            <td>$<?php echo number_format((float)$book['price'], 2); ?></td>
                            <td><?php echo (int)$book['stock_quantity']; ?></td>
                            <td>
                                <?php if (!empty($book['file_url'])): ?>
                                    <a href="../view-book.php?id=<?php echo $book['id']; ?>" class="btn-sm btn-edit" target="_blank">Open</a>
                                <?php endif; ?>
                                <a href="edit-book.php?id=<?php echo $book['id']; ?>" class="btn-sm btn-edit">Edit</a>
                                <a href="javascript:void(0)" class="btn-sm btn-delete" onclick="showDeleteModal('delete-book.php?id=<?php echo $book['id']; ?>')">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top: 20px;">
            <a href="dashboard.php" style="color: #6b7280; text-decoration: none;">&larr; Back to Dashboard</a>
        </div>
    </div>
</div>

<!-- Custom Delete Confirmation Modal -->
<div id="deleteModal" class="modal-overlay">
    <div class="modal-content-delete">
        <p>Are you sure you want to delete this book?</p>
        <div class="modal-footer-delete">
            <button onclick="confirmDeleteAction()" class="btn-confirm-yes"><i class="fas fa-exclamation-triangle"></i> Yes</button>
            <button onclick="closeDeleteModal()" class="btn-confirm-no">No</button>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>