<?php
// order-success.php
require_once __DIR__ . '/config/db.php';

$orderCode = isset($_GET['code']) ? trim($_GET['code']) : '';
if (empty($orderCode)) {
    header("Location: index.php");
    exit;
}

// Fetch order details
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_code = ?");
$stmt->execute([$orderCode]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: index.php");
    exit;
}

// Fetch order items
$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll();

$isLoggedIn = isUserLoggedIn();

$pageTitle = "Order Confirmed #" . htmlspecialchars($order['order_code']) . " - NovaMart";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="flex-grow max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Success Banner -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-10 mb-8 text-center">
        <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl shadow-sm">
            <i class="fa-solid fa-check"></i>
        </div>
        <span class="inline-block bg-emerald-50 text-emerald-700 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider mb-2">
            Order Confirmed
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-2">Thank you for your order!</h1>
        <p class="text-slate-500 text-sm max-w-md mx-auto mb-6">
            We've received your order and have begun preparing your package. A confirmation copy has been registered.
        </p>

        <div class="inline-flex flex-col sm:flex-row items-center gap-3 bg-slate-50 border border-slate-200 rounded-2xl px-6 py-4">
            <div class="text-left">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Order Reference Number</span>
                <span class="font-mono text-xl font-extrabold text-brand-600 select-all"><?= htmlspecialchars($order['order_code']) ?></span>
            </div>
            <div class="h-8 w-px bg-slate-200 hidden sm:block"></div>
            <div class="text-left">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Current Status</span>
                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-600 bg-amber-50 px-2.5 py-1 rounded-md">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <?= htmlspecialchars($order['status']) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Printable Receipt Card -->
    <div id="printableReceipt" class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-8">
        
        <!-- Header Info -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center pb-6 border-b border-slate-100 gap-4">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Order Details</h3>
                <p class="text-xs text-slate-400">Placed on <?= date('F j, Y, g:i a', strtotime($order['created_at'])) ?></p>
            </div>
            <button onclick="window.print()" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 px-3.5 py-2 rounded-xl transition flex items-center gap-2 print:hidden">
                <i class="fa-solid fa-print"></i>
                <span>Print Receipt</span>
            </button>
        </div>

        <!-- Customer & Shipping Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs text-slate-600">
            <div class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                <h4 class="font-bold text-slate-900 uppercase tracking-wider text-[11px] mb-2 text-slate-400">Delivery Information</h4>
                <p class="font-bold text-slate-800 text-sm mb-1"><?= htmlspecialchars($order['customer_name']) ?></p>
                <p class="text-slate-600 leading-relaxed"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
                <p class="text-slate-500 mt-2"><i class="fa-solid fa-phone text-[10px] mr-1"></i> <?= htmlspecialchars($order['customer_phone']) ?></p>
                <p class="text-slate-500"><i class="fa-solid fa-envelope text-[10px] mr-1"></i> <?= htmlspecialchars($order['customer_email']) ?></p>
            </div>

            <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 flex flex-col justify-between">
                <div>
                    <h4 class="font-bold text-slate-900 uppercase tracking-wider text-[11px] mb-2 text-slate-400">Payment Information</h4>
                    <p class="font-semibold text-slate-800 mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-credit-card text-brand-600"></i>
                        <span><?= htmlspecialchars($order['payment_method']) ?></span>
                    </p>
                    <p class="text-slate-500">Payment Status: <span class="text-emerald-600 font-bold"><?= $order['payment_method'] === 'Cash on Delivery' ? 'Due on Delivery' : 'Paid & Processed' ?></span></p>
                </div>
                <div class="pt-4 mt-4 border-t border-slate-200/60">
                    <a href="track-order.php?code=<?= urlencode($order['order_code']) ?>&email=<?= urlencode($order['customer_email']) ?>" class="text-brand-600 font-bold text-xs hover:underline flex items-center gap-1">
                        <span>Check Live Tracking</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <div>
            <h4 class="font-bold text-slate-900 text-sm mb-3">Purchased Items</h4>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border border-slate-200 rounded-xl overflow-hidden">
                    <thead class="bg-slate-50 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="p-3">Product</th>
                            <th class="p-3 text-center">Unit Price</th>
                            <th class="p-3 text-center">Qty</th>
                            <th class="p-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="p-3 font-semibold text-slate-900"><?= htmlspecialchars($item['product_name']) ?></td>
                                <td class="p-3 text-center"><?= formatPrice($item['price']) ?></td>
                                <td class="p-3 text-center"><?= $item['quantity'] ?></td>
                                <td class="p-3 text-right font-bold text-slate-900"><?= formatPrice($item['subtotal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Totals Breakdown -->
        <div class="flex justify-end pt-2">
            <div class="w-full sm:w-64 space-y-2 text-xs text-slate-600">
                <?php if ($order['discount_amount'] > 0): ?>
                    <div class="flex justify-between text-emerald-600 font-semibold">
                        <span>Discount Applied:</span>
                        <span>-<?= formatPrice($order['discount_amount']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="flex justify-between text-sm font-extrabold text-slate-900 pt-2 border-t border-slate-200">
                    <span>Total Amount:</span>
                    <span class="text-brand-600 text-base"><?= formatPrice($order['total_amount']) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="flex flex-wrap items-center justify-center gap-4 mt-8 print:hidden">
        <?php if ($isLoggedIn): ?>
            <a href="my-orders.php" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-6 py-3 rounded-xl shadow-md transition flex items-center gap-2">
                <i class="fa-solid fa-receipt"></i>
                <span>View in My Orders</span>
            </a>
        <?php endif; ?>
        <a href="index.php" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-6 py-3 rounded-xl shadow-md transition">
            Continue Shopping
        </a>
        <a href="track-order.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs px-6 py-3 rounded-xl transition">
            Track Another Order
        </a>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
