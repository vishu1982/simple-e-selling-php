<?php
// my-orders.php
require_once __DIR__ . '/config/db.php';

if (!isUserLoggedIn()) {
    header("Location: login.php?redirect=my-orders.php");
    exit;
}

$user = getCurrentUser($pdo);
if (!$user) {
    header("Location: logout.php");
    exit;
}

// Fetch all orders for this user (by user_id OR matching email)
$ordersStmt = $pdo->prepare("
    SELECT * FROM orders 
    WHERE user_id = ? OR customer_email = ? 
    ORDER BY id DESC
");
$ordersStmt->execute([$user['id'], $user['email']]);
$orders = $ordersStmt->fetchAll();

// Fetch items for all orders
$orderItemsMap = [];
if (!empty($orders)) {
    $orderIds = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders)");
    $itemsStmt->execute($orderIds);
    $allOrderItems = $itemsStmt->fetchAll();

    foreach ($allOrderItems as $it) {
        $orderItemsMap[$it['order_id']][] = $it;
    }
}

$pageTitle = "My Orders - NovaMart";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="flex-grow max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 mb-8 border-b border-slate-200">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">My Order History</h1>
            <p class="text-xs text-slate-500 mt-1">Review all your previous purchases and track live shipments</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="profile.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl border border-slate-200 transition flex items-center gap-2">
                <i class="fa-solid fa-user-gear"></i>
                <span>Profile Settings</span>
            </a>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center shadow-sm max-w-xl mx-auto my-10">
            <div class="w-16 h-16 bg-brand-50 text-brand-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-800 mb-1">No orders yet</h3>
            <p class="text-slate-500 text-xs mb-6">You haven't placed any orders yet. Discover our latest products and start shopping!</p>
            <a href="index.php" class="inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-6 py-3 rounded-xl shadow-md transition">
                <span>Browse Products</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    <?php else: ?>
        <div class="space-y-6">
            <?php foreach ($orders as $order): 
                $items = $orderItemsMap[$order['id']] ?? [];
            ?>
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden transition hover:border-slate-300">
                    <!-- Order Header -->
                    <div class="p-6 bg-slate-50/70 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex flex-wrap items-center gap-4 sm:gap-6 text-xs">
                            <div>
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Order Placed</span>
                                <span class="font-bold text-slate-800"><?= date('M d, Y', strtotime($order['created_at'])) ?></span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Reference Code</span>
                                <span class="font-mono font-bold text-brand-600 select-all"><?= htmlspecialchars($order['order_code']) ?></span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Amount</span>
                                <span class="font-extrabold text-slate-900"><?= formatPrice($order['total_amount']) ?></span>
                            </div>
                        </div>

                        <!-- Status Badge & Actions -->
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold 
                                <?= $order['status'] === 'Delivered' ? 'bg-emerald-100 text-emerald-800' : ($order['status'] === 'Cancelled' ? 'bg-rose-100 text-rose-800' : 'bg-brand-100 text-brand-800') ?>">
                                <span class="w-2 h-2 rounded-full <?= $order['status'] === 'Delivered' ? 'bg-emerald-600' : ($order['status'] === 'Cancelled' ? 'bg-rose-600' : 'bg-brand-600') ?>"></span>
                                <?= htmlspecialchars($order['status']) ?>
                            </span>

                            <a href="order-success.php?code=<?= urlencode($order['order_code']) ?>" class="bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold px-3 py-1.5 rounded-xl border border-slate-200 shadow-sm transition flex items-center gap-1.5" title="Print Invoice">
                                <i class="fa-solid fa-print text-[11px]"></i>
                                <span class="hidden sm:inline">Receipt</span>
                            </a>

                            <a href="track-order.php?code=<?= urlencode($order['order_code']) ?>" class="bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold px-3 py-1.5 rounded-xl shadow-sm transition flex items-center gap-1.5">
                                <i class="fa-solid fa-truck-fast text-[11px]"></i>
                                <span>Track</span>
                            </a>
                        </div>
                    </div>

                    <!-- Line Items List -->
                    <div class="p-6">
                        <div class="divide-y divide-slate-100">
                            <?php foreach ($items as $it): ?>
                                <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-4 text-xs">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center font-bold text-xs shrink-0">
                                            <i class="fa-solid fa-box"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-slate-900"><?= htmlspecialchars($it['product_name']) ?></h4>
                                            <p class="text-slate-400 text-[11px]">Quantity: <?= $it['quantity'] ?> × <?= formatPrice($it['price']) ?></p>
                                        </div>
                                    </div>
                                    <span class="font-bold text-slate-900"><?= formatPrice($it['subtotal']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Footer details -->
                        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between text-[11px] text-slate-500 gap-2">
                            <div>
                                <span class="font-semibold text-slate-700">Shipping to:</span>
                                <span><?= htmlspecialchars($order['shipping_address']) ?></span>
                            </div>
                            <div>
                                <span class="font-semibold text-slate-700">Payment:</span>
                                <span><?= htmlspecialchars($order['payment_method']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
