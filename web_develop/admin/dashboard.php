<?php
require_once '../includes/config.php';

// Check if user is admin
if (!isAdmin()) {
    redirect('../login.php');
}

$page_title = 'Admin Dashboard';

function tableExists($conn, $table_name) {
    $table_name = preg_replace('/[^a-zA-Z0-9_]/', '', $table_name);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '{$table_name}'");
    return $result && mysqli_num_rows($result) > 0;
}

function getCount($conn, $table, $condition = '1=1') {
    if (!tableExists($conn, $table)) {
        return 0;
    }

    $result = mysqli_query($conn, "SELECT COUNT(*) AS count FROM {$table} WHERE {$condition}");
    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int)($row['count'] ?? 0);
}

function getSum($conn, $table, $column, $condition = '1=1') {
    if (!tableExists($conn, $table)) {
        return 0;
    }

    $result = mysqli_query($conn, "SELECT SUM({$column}) AS total FROM {$table} WHERE {$condition}");
    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (float)($row['total'] ?? 0);
}

$total_books = getCount($conn, 'books');
$total_users = getCount($conn, 'users');
$total_orders = getCount($conn, 'orders');
$total_categories = getCount($conn, 'categories');
$low_stock_books = getCount($conn, 'books', 'stock_quantity <= 5');
$out_of_stock_books = getCount($conn, 'books', 'stock_quantity = 0');
$total_revenue = getSum($conn, 'orders', 'total_amount', "LOWER(status)='completed'");
$pending_orders = getCount($conn, 'orders', "status='pending'");
$completed_orders = getCount($conn, 'orders', "status='completed'");

$recent_books = tableExists($conn, 'books')
    ? mysqli_query($conn, "SELECT * FROM books ORDER BY id DESC LIMIT 5")
    : false;

$recent_orders = tableExists($conn, 'orders')
    ? mysqli_query($conn, "SELECT o.*, u.name as user_name, u.email as user_email FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.id DESC LIMIT 5")
    : false;

include '../includes/header.php';
?>

<style>
    .admin-dashboard {
        padding: 40px 0 80px;
    }

    .admin-hero {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(10px);
        border-radius: 18px;
        padding: 28px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        margin-bottom: 24px;
        border: 1px solid rgba(255, 255, 255, 0.5);
    }

    .admin-hero h2 {
        margin: 0 0 10px;
        font-size: 1.5rem;
        color: #111827;
    }

    .admin-hero p {
        margin: 0;
        color: #6b7280;
        line-height: 1.6;
    }

    .admin-actions {
        display: flex;
        flex-wrap: nowrap;
        gap: 12px;
        margin-top: 22px;
        overflow-x: auto;
        padding-bottom: 10px;
    }

    .admin-actions .btn,
    .dashboard-link-btn {
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 14px;
        font-size: 0.7rem;
        white-space: nowrap;
        border-radius: 10px;
        font-weight: 600;
    }

    .dashboard-link-btn {
        background: #eef2ff;
        color: #3730a3;
    }

    .dashboard-link-btn:hover {
        background: #dbeafe;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 18px;
        margin-bottom: 24px;
    }

    .stat-card {
        border-radius: 18px;
        padding: 22px;
        color: #fff;
        box-shadow: 0 18px 35px rgba(0, 0, 0, 0.16);
        position: relative;
        overflow: hidden;
    }

    .stat-card::after {
        content: '';
        position: absolute;
        inset: auto -20px -25px auto;
        width: 110px;
        height: 110px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.12);
    }

    .stat-card h3 {
        margin: 0 0 12px;
        font-size: 0.85rem;
        font-weight: 600;
    }

    .stat-value {
        font-size: 1.6rem;
        font-weight: 700;
        margin: 0;
    }

    .stat-meta {
        margin-top: 10px;
        font-size: 0.95rem;
        opacity: 0.92;
    }

    .bg-blue { background: linear-gradient(135deg, #2563eb, #1d4ed8); }
    .bg-green { background: linear-gradient(135deg, #0891b2, #0e7490); } /* Tech Cyan */
    .bg-red { background: linear-gradient(135deg, #dc2626, #b91c1c); }
    .bg-orange { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .bg-purple { background: linear-gradient(135deg, #7c3aed, #6d28d9); }
    .bg-slate { background: linear-gradient(135deg, #475569, #334155); }

    .dashboard-grid {
        display: grid;
        grid-template-columns: 1.3fr 1fr;
        gap: 24px;
    }

    .dashboard-panel {
        background: rgba(255, 255, 255, 0.96);
        border-radius: 18px;
        padding: 24px;
        box-shadow: 0 16px 35px rgba(0, 0, 0, 0.12);
    }

    .dashboard-panel h3 {
        margin-top: 0;
        margin-bottom: 18px;
        color: #111827;
    }

    .summary-list {
        display: grid;
        gap: 14px;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 14px 16px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #e5e7eb;
    }

    .summary-item strong {
        color: #111827;
        display: block;
        margin-bottom: 4px;
    }

    .summary-item span {
        color: #6b7280;
        font-size: 0.92rem;
    }

    .summary-badge {
        min-width: 56px;
        text-align: center;
        padding: 10px 14px;
        border-radius: 999px;
        font-weight: 700;
        background: #e0e7ff;
        color: #3730a3;
    }

    .table-wrap {
        overflow-x: auto;
    }

    .dashboard-table {
        width: 100%;
        border-collapse: collapse;
    }

    .dashboard-table th,
    .dashboard-table td {
        padding: 12px 10px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
        vertical-align: top;
    }

    .dashboard-table th {
        color: #374151;
        background: #f8fafc;
        font-size: 0.95rem;
    }

    .dashboard-table td {
        color: #4b5563;
    }

    .dashboard-table a {
        color: #2563eb;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.75rem;
    }

    .dashboard-table a:hover {
        text-decoration: underline;
    }

    .status-pill {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: 0.82rem;
        font-weight: 700;
        text-transform: capitalize;
    }

    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-completed {
        background: #e0f2fe;
        color: #0369a1;
    }

    .status-default {
        background: #e5e7eb;
        color: #374151;
    }

    .empty-state {
        margin: 0;
        padding: 18px;
        border-radius: 12px;
        background: #f8fafc;
        color: #6b7280;
    }

    @media (max-width: 900px) {
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .admin-hero,
        .dashboard-panel,
        .stat-card {
            padding: 18px;
        }

        .admin-hero h2 {
            font-size: 1.6rem;
        }

        .stat-value {
            font-size: 1.7rem;
        }
    }
</style>

<div class="container admin-dashboard">
    <div class="admin-hero">
        <h2>Admin Dashboard</h2>
        <p>
            Monitor your bookstore performance, manage inventory, and keep track of recent activity
            from one place.
        </p>

        <div class="admin-actions">
            <a href="<?php echo SITE_URL; ?>/add-book.php" class="btn btn-primary">Add Book</a>
            <a href="<?php echo SITE_URL; ?>/admin/manage-books.php" class="dashboard-link-btn">Modify/Delete Book</a>
            <a href="<?php echo SITE_URL; ?>/profile.php" class="dashboard-link-btn">Profile</a>
            <a href="<?php echo SITE_URL; ?>/cart.php" class="dashboard-link-btn">Cart</a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card bg-blue">
            <h3>Total Books</h3>
            <p class="stat-value"><?php echo $total_books; ?></p>
            <div class="stat-meta"><?php echo $total_categories; ?> categories available</div>
        </div>

        <div class="stat-card bg-green">
            <h3>Total Users</h3>
            <p class="stat-value"><?php echo $total_users; ?></p>
            <div class="stat-meta">Registered customer accounts</div>
        </div>

        <div class="stat-card bg-red">
            <h3>Total Orders</h3>
            <p class="stat-value"><?php echo $total_orders; ?></p>
            <div class="stat-meta"><?php echo $pending_orders; ?> pending / <?php echo $completed_orders; ?> completed</div>
        </div>

        <div class="stat-card bg-orange">
            <h3>Total Revenue</h3>
            <p class="stat-value">$<?php echo number_format($total_revenue, 2); ?></p>
            <div class="stat-meta">From completed orders</div>
        </div>

        <div class="stat-card bg-purple">
            <h3>Low Stock Books</h3>
            <p class="stat-value"><?php echo $low_stock_books; ?></p>
            <div class="stat-meta">Books with 5 or fewer in stock</div>
        </div>

        <div class="stat-card bg-slate">
            <h3>Out of Stock</h3>
            <p class="stat-value"><?php echo $out_of_stock_books; ?></p>
            <div class="stat-meta">Books that need immediate restock</div>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="dashboard-panel">
            <h3>Recent Books</h3>

            <?php if ($recent_books && mysqli_num_rows($recent_books) > 0): ?>
                <div class="table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($book = mysqli_fetch_assoc($recent_books)): ?>
                                <tr>
                                    <td><?php echo $book['id']; ?></td>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                                    <td>$<?php echo number_format((float)$book['price'], 2); ?></td>
                                    <td><?php echo (int)$book['stock_quantity']; ?></td>
                                    <td>
                                        <?php if (!empty($book['file_url'])): ?>
                                            <a href="../view-book.php?id=<?php echo $book['id']; ?>" target="_blank">Open</a>
                                            |
                                        <?php endif; ?>
                                        <a href="edit-book.php?id=<?php echo $book['id']; ?>">Edit</a>
                                        |
                                        <a href="javascript:void(0)" onclick="showDeleteModal('delete-book.php?id=<?php echo $book['id']; ?>')">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="empty-state">No books found yet. Start by adding your first book.</p>
            <?php endif; ?>
        </div>

        <div class="dashboard-panel">
            <h3>Store Summary</h3>

            <div class="summary-list">
                <div class="summary-item">
                    <div>
                        <strong>Inventory Health</strong>
                        <span>Books currently available in your catalog</span>
                    </div>
                    <div class="summary-badge"><?php echo $total_books; ?></div>
                </div>

                <div class="summary-item">
                    <div>
                        <strong>Pending Orders</strong>
                        <span>Orders waiting for processing</span>
                    </div>
                    <div class="summary-badge"><?php echo $pending_orders; ?></div>
                </div>

                <div class="summary-item">
                    <div>
                        <strong>Completed Orders</strong>
                        <span>Successfully finished sales</span>
                    </div>
                    <div class="summary-badge"><?php echo $completed_orders; ?></div>
                </div>

                <div class="summary-item">
                    <div>
                        <strong>Users</strong>
                        <span>Total registered accounts</span>
                    </div>
                    <div class="summary-badge"><?php echo $total_users; ?></div>
                </div>
            </div>

            <h3 style="margin-top: 26px;">Recent Orders</h3>

            <?php if ($recent_orders && mysqli_num_rows($recent_orders) > 0): ?>
                <div class="table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Payment Proof</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($order = mysqli_fetch_assoc($recent_orders)): ?>
                                <?php
                                $status = strtolower($order['status'] ?? 'unknown');
                                $status_class = 'status-default';
                                if ($status === 'pending') {
                                    $status_class = 'status-pending';
                                } elseif ($status === 'completed') {
                                    $status_class = 'status-completed';
                                }
                                ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($order['user_name']); ?></strong><br>
                                        <small style="font-size: 0.75rem; color: #6b7280;"><?php echo htmlspecialchars($order['user_email']); ?></small>
                                    </td>
                                    <td>$<?php echo number_format((float)($order['total_amount'] ?? 0), 2); ?></td>
                                    <td>
                                        <?php if (!empty($order['payment_screenshot'])): ?>
                                            <a href="../<?php echo $order['payment_screenshot']; ?>" target="_blank" title="View Full Screenshot">
                                                <img src="../<?php echo $order['payment_screenshot']; ?>" style="width: 45px; height: 45px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb; cursor: zoom-in;">
                                            </a>
                                        <?php else: ?>
                                            <span style="color: #9ca3af; font-size: 0.75rem;">No proof</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-pill <?php echo $status_class; ?>">
                                            <?php echo htmlspecialchars($order['status'] ?? 'Unknown'); ?>
                                        </span>
                                        <?php if ($status === 'pending'): ?>
                                            | 
                                            <a href="javascript:void(0)" onclick="showPaymentModal('complete-order.php?id=<?php echo $order['id']; ?>')" style="font-size: 0.7rem; color: #0ea5e9; font-weight: bold;">Confirm Payment</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="empty-state">No recent orders found in the system.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Custom Delete Confirmation Modal -->
<div id="deleteModal" class="modal-overlay">
    <div class="modal-content-delete">
        <p>Are you sure you want to delete this book?</p>
        <div class="modal-footer-delete">
            <button type="button" onclick="confirmDeleteAction()" class="btn-confirm-yes"><i class="fas fa-exclamation-triangle"></i> Yes, Delete</button>
            <button type="button" onclick="closeDeleteModal()" class="btn-confirm-no">No</button>
        </div>
    </div>
</div>

<!-- Custom Payment Confirmation Modal -->
<div id="paymentModal" class="modal-overlay">
    <div class="modal-content-payment">
        <div style="font-size: 3rem; color: #27ae60; margin-bottom: 15px;"><i class="fas fa-money-check-alt"></i></div>
        <p>Confirm payment received? <br><small style="font-weight: normal; color: #666;">User will get digital access to the books.</small></p>
        <div class="modal-footer-delete" style="display: flex; gap: 15px; justify-content: center;">
            <button type="button" onclick="confirmPaymentAction()" class="btn-payment-yes"><i class="fas fa-check-circle"></i> Yes, Confirmed</button>
            <button type="button" onclick="closePaymentModal()" class="btn-payment-no"><i class="fas fa-times-circle"></i> No, Cancel</button>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
