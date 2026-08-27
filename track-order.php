<?php
// track-order.php
require_once __DIR__ . '/config/db.php';

$orderCode = trim($_GET['code'] ?? $_POST['code'] ?? '');
$email = trim($_GET['email'] ?? $_POST['email'] ?? '');

$order = null;
$items = [];
$searched = false;
$error = '';

if (!empty($orderCode)) {
    $searched = true;
    if (!empty($email)) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_code = ? AND customer_email = ?");
        $stmt->execute([$orderCode, $email]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_code = ?");
        $stmt->execute([$orderCode]);
    }
    $order = $stmt->fetch();

    if ($order) {
        $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $itemsStmt->execute([$order['id']]);
        $items = $itemsStmt->fetchAll();
    } else {
        $error = "No matching order found with Reference Code: " . htmlspecialchars($orderCode);
    }
}

// Progress Steps logic
$statusSteps = ['Pending', 'Processing', 'Shipped', 'Delivered'];
$currentStatus = $order ? $order['status'] : '';
$currentStepIndex = array_search($currentStatus, $statusSteps);
if ($currentStepIndex === false) {
    $currentStepIndex = ($currentStatus === 'Cancelled') ? -1 : 1;
}

$pageTitle = "Track Order - NovaMart";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="flex-grow max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="text-center mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Track Your Order</h1>
        <p class="text-xs text-slate-500 mt-1">Enter your Order Reference Code to check real-time shipment status</p>
    </div>

    <!-- Search Card -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 mb-8">
        <form method="POST" action="track-order.php" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Order Reference *</label>
                <input 
                    type="text" 
                    name="code" 
                    value="<?= htmlspecialchars($orderCode) ?>" 
                    placeholder="e.g. NM-A1B2C3D4" 
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-mono font-bold focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                    required
                >
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Email (Optional)</label>
                <input 
                    type="email" 
                    name="email" 
                    value="<?= htmlspecialchars($email) ?>" 
                    placeholder="Associated email" 
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                >
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs py-3 px-4 rounded-xl shadow-md transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>Track Status</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Error state -->
    <?php if (!empty($error)): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 text-xs px-4 py-3 rounded-2xl flex items-center gap-3 mb-8">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-base"></i>
            <span><?= $error ?></span>
        </div>
    <?php endif; ?>

    <!-- Result Display -->
    <?php if ($order): ?>
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-8">
            
            <!-- Order Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pb-6 border-b border-slate-100">
                <div>
                    <span class="text-[11px] font-bold text-brand-600 uppercase tracking-wider">Order Reference</span>
                    <h2 class="text-xl font-mono font-extrabold text-slate-900"><?= htmlspecialchars($order['order_code']) ?></h2>
                    <p class="text-xs text-slate-400">Placed on <?= date('M d, Y • h:i A', strtotime($order['created_at'])) ?></p>
                </div>
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold 
                        <?= $order['status'] === 'Delivered' ? 'bg-emerald-100 text-emerald-800' : ($order['status'] === 'Cancelled' ? 'bg-rose-100 text-rose-800' : 'bg-brand-100 text-brand-800') ?>">
                        <span class="w-2 h-2 rounded-full <?= $order['status'] === 'Delivered' ? 'bg-emerald-600' : ($order['status'] === 'Cancelled' ? 'bg-rose-600' : 'bg-brand-600') ?>"></span>
                        <?= htmlspecialchars($order['status']) ?>
                    </span>
                </div>
            </div>

            <!-- Visual Progress Tracker -->
            <?php if ($order['status'] !== 'Cancelled'): ?>
                <div>
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-6">Delivery Timeline</h3>
                    <div class="grid grid-cols-4 relative gap-2 text-center">
                        <?php 
                        $stepLabels = ['Ordered', 'Processing', 'Shipped', 'Delivered'];
                        $stepIcons = ['fa-cart-check', 'fa-box-open', 'fa-truck-fast', 'fa-house-circle-check'];
                        foreach ($stepLabels as $idx => $label): 
                            $isDone = ($currentStepIndex >= $idx);
                            $isCurrent = ($currentStepIndex === $idx);
                        ?>
                            <div class="flex flex-col items-center">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold mb-2 transition
                                    <?= $isDone ? 'bg-brand-600 text-white shadow-md shadow-brand-500/30' : 'bg-slate-100 text-slate-400' ?>
                                    <?= $isCurrent ? 'ring-4 ring-brand-100' : '' ?>">
                                    <i class="fa-solid <?= $stepIcons[$idx] ?>"></i>
                                </div>
                                <span class="text-xs font-bold <?= $isDone ? 'text-slate-900' : 'text-slate-400' ?>"><?= $label ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-800 text-xs text-center font-bold">
                    This order has been marked as Cancelled.
                </div>
            <?php endif; ?>

            <!-- Shipping Summary & Items -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-6 border-t border-slate-100 text-xs">
                <div>
                    <h4 class="font-bold text-slate-400 uppercase tracking-wider mb-2">Recipient</h4>
                    <p class="font-bold text-slate-800"><?= htmlspecialchars($order['customer_name']) ?></p>
                    <p class="text-slate-600 leading-relaxed mt-1"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
                </div>
                <div>
                    <h4 class="font-bold text-slate-400 uppercase tracking-wider mb-2">Items Summary</h4>
                    <ul class="space-y-1.5 text-slate-700">
                        <?php foreach ($items as $it): ?>
                            <li class="flex justify-between">
                                <span><?= htmlspecialchars($it['product_name']) ?> <strong class="text-slate-500">× <?= $it['quantity'] ?></strong></span>
                                <span class="font-bold"><?= formatPrice($it['subtotal']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="pt-3 mt-3 border-t border-slate-200/60 flex justify-between font-extrabold text-sm text-slate-900">
                        <span>Total Paid:</span>
                        <span class="text-brand-600"><?= formatPrice($order['total_amount']) ?></span>
                    </div>
                </div>
            </div>

        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
