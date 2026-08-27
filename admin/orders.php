<?php
// admin/orders.php
$pageTitle = "Customer Orders";
$pageHeading = "Customer Orders Management";
require_once __DIR__ . '/admin_header.php';

$message = '';

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $orderId = (int)$_POST['order_id'];
    $newStatus = trim($_POST['status']);
    $allowed = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

    if (in_array($newStatus, $allowed)) {
        $updateStmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $updateStmt->execute([$newStatus, $orderId]);
        $message = "Order #$orderId status updated to '$newStatus'.";
    }
}

// Filter by status
$statusFilter = trim($_GET['status'] ?? '');
if (!empty($statusFilter)) {
    $stmt = $pdo->prepare("
        SELECT o.*, u.name as registered_user_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.status = ? 
        ORDER BY o.id DESC
    ");
    $stmt->execute([$statusFilter]);
} else {
    $stmt = $pdo->query("
        SELECT o.*, u.name as registered_user_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.id DESC
    ");
}
$orders = $stmt->fetchAll();

// Pre-fetch items for each order
$orderItemsMap = [];
if (!empty($orders)) {
    $orderIds = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders)");
    $itemsStmt->execute($orderIds);
    $rawItems = $itemsStmt->fetchAll();

    foreach ($rawItems as $it) {
        $orderItemsMap[$it['order_id']][] = $it;
    }
}
?>

<?php if (!empty($message)): ?>
    <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs px-4 py-3 rounded-xl flex items-center justify-between">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span><?= htmlspecialchars($message) ?></span>
        </div>
    </div>
<?php endif; ?>

<!-- Orders Container -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    
    <!-- Filter Tabs -->
    <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-extrabold text-slate-900">Orders List (<?= count($orders) ?>)</h3>
            <p class="text-xs text-slate-400">View customer purchases, shipping addresses and update delivery status</p>
        </div>

        <!-- Status Filter Pills -->
        <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
            <a href="orders.php" class="px-3 py-1.5 rounded-lg transition <?= empty($statusFilter) ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                All
            </a>
            <?php foreach (['Processing', 'Shipped', 'Delivered', 'Cancelled'] as $st): ?>
                <a href="orders.php?status=<?= urlencode($st) ?>" class="px-3 py-1.5 rounded-lg transition <?= $statusFilter === $st ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    <?= $st ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Orders Table / List -->
    <?php if (empty($orders)): ?>
        <div class="p-12 text-center text-xs text-slate-400">
            No orders found for the selected status filter.
        </div>
    <?php else: ?>
        <div class="divide-y divide-slate-100">
            <?php foreach ($orders as $o): 
                $items = $orderItemsMap[$o['id']] ?? [];
            ?>
                <div class="p-6 hover:bg-slate-50/40 transition">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold shrink-0">
                                <i class="fa-solid fa-box-open"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-extrabold text-sm text-slate-900"><?= htmlspecialchars($o['order_code']) ?></span>
                                    <span class="text-xs text-slate-400">• <?= date('M d, Y h:i A', strtotime($o['created_at'])) ?></span>
                                    <?php if (!empty($o['user_id'])): ?>
                                        <span class="bg-indigo-50 text-indigo-700 text-[10px] font-bold px-2 py-0.5 rounded-full border border-indigo-200">
                                            <i class="fa-solid fa-user-check mr-1"></i>Registered User (#<?= $o['user_id'] ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="bg-slate-100 text-slate-600 text-[10px] font-semibold px-2 py-0.5 rounded-full">
                                            Guest Order
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-slate-600 font-semibold mt-0.5">
                                    Customer: <span class="text-slate-900"><?= htmlspecialchars($o['customer_name']) ?></span> (<?= htmlspecialchars($o['customer_email']) ?> • <?= htmlspecialchars($o['customer_phone']) ?>)
                                </p>
                            </div>
                        </div>

                        <!-- Status Update Form -->
                        <div class="flex items-center gap-3">
                            <form method="POST" action="orders.php<?= !empty($statusFilter) ? '?status=' . urlencode($statusFilter) : '' ?>" class="flex items-center gap-2">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <select name="status" onchange="this.form.submit()" class="text-xs font-bold rounded-xl px-3 py-1.5 border focus:outline-none focus:ring-2 focus:ring-indigo-500
                                    <?= $o['status'] === 'Delivered' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : ($o['status'] === 'Cancelled' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-amber-50 border-amber-200 text-amber-800') ?>">
                                    <option value="Pending" <?= $o['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="Processing" <?= $o['status'] === 'Processing' ? 'selected' : '' ?>>Processing</option>
                                    <option value="Shipped" <?= $o['status'] === 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                                    <option value="Delivered" <?= $o['status'] === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                                    <option value="Cancelled" <?= $o['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                            </form>

                            <a href="../order-success.php?code=<?= urlencode($o['order_code']) ?>" target="_blank" class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-3 py-1.5 rounded-xl transition flex items-center gap-1.5" title="Print Invoice">
                                <i class="fa-solid fa-print"></i>
                                <span>Invoice</span>
                            </a>
                        </div>
                    </div>

                    <!-- Details Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-4 text-xs">
                        <div class="md:col-span-2">
                            <span class="font-bold text-slate-400 uppercase tracking-wider text-[10px] block mb-2">Order Items:</span>
                            <div class="space-y-1.5 bg-slate-50 p-3 rounded-xl border border-slate-100">
                                <?php foreach ($items as $it): ?>
                                    <div class="flex justify-between items-center text-slate-700">
                                        <span><?= htmlspecialchars($it['product_name']) ?> <strong class="text-slate-500 font-normal">(× <?= $it['quantity'] ?> @ <?= formatPrice($it['price']) ?>)</strong></span>
                                        <span class="font-bold text-slate-900"><?= formatPrice($it['subtotal']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 flex flex-col justify-between">
                            <div>
                                <span class="font-bold text-slate-400 uppercase tracking-wider text-[10px] block mb-1">Delivery Address:</span>
                                <p class="text-slate-700 leading-relaxed"><?= nl2br(htmlspecialchars($o['shipping_address'])) ?></p>
                                <span class="block text-[11px] text-slate-500 mt-2 font-medium">Payment: <strong><?= htmlspecialchars($o['payment_method']) ?></strong></span>
                            </div>
                            <div class="pt-2 mt-2 border-t border-slate-200 flex justify-between items-baseline font-extrabold text-sm text-slate-900">
                                <span>Grand Total:</span>
                                <span class="text-indigo-600 text-base"><?= formatPrice($o['total_amount']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</main>
</div>
</body>
</html>
