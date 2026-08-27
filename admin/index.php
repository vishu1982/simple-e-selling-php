<?php
// admin/index.php
$pageTitle = "Dashboard Overview";
$pageHeading = "Dashboard Overview";
require_once __DIR__ . '/admin_header.php';

// Calculate Analytics
$revenueStmt = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status != 'Cancelled'");
$totalRevenue = $revenueStmt->fetchColumn() ?: 0;

$ordersCountStmt = $pdo->query("SELECT COUNT(*) FROM orders");
$totalOrders = $ordersCountStmt->fetchColumn() ?: 0;

$productsCountStmt = $pdo->query("SELECT COUNT(*) FROM products");
$totalProducts = $productsCountStmt->fetchColumn() ?: 0;

$usersCountStmt = $pdo->query("SELECT COUNT(*) FROM users");
$totalUsers = $usersCountStmt->fetchColumn() ?: 0;

$pendingStmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('Pending', 'Processing')");
$pendingOrders = $pendingStmt->fetchColumn() ?: 0;

// Fetch Recent 5 Orders
$recentOrdersStmt = $pdo->query("SELECT * FROM orders ORDER BY id DESC LIMIT 5");
$recentOrders = $recentOrdersStmt->fetchAll();

// Fetch Low Stock Products
$lowStockStmt = $pdo->query("SELECT * FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 5");
$lowStockProducts = $lowStockStmt->fetchAll();
?>

<!-- Statistics Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
    <!-- Card 1: Revenue -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Revenue</span>
            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs font-bold">
                <i class="fa-solid fa-indian-rupee-sign"></i>
            </div>
        </div>
        <div class="text-xl font-extrabold text-slate-900"><?= formatPrice($totalRevenue) ?></div>
        <p class="text-[10px] text-emerald-600 font-semibold mt-1">Excludes cancelled</p>
    </div>

    <!-- Card 2: Orders -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Orders</span>
            <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs font-bold">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>
        <div class="text-xl font-extrabold text-slate-900"><?= $totalOrders ?></div>
        <p class="text-[10px] text-slate-500 font-medium mt-1">Total placed</p>
    </div>

    <!-- Card 3: Products -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Products</span>
            <div class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-xs font-bold">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
        </div>
        <div class="text-xl font-extrabold text-slate-900"><?= $totalProducts ?></div>
        <p class="text-[10px] text-slate-500 font-medium mt-1">Active catalog items</p>
    </div>

    <!-- Card 4: Customers -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Customers</span>
            <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xs font-bold">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>
        <div class="text-xl font-extrabold text-slate-900"><?= $totalUsers ?></div>
        <p class="text-[10px] text-purple-600 font-semibold mt-1">Registered users</p>
    </div>

    <!-- Card 5: Pending Orders -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pending</span>
            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xs font-bold">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>
        <div class="text-xl font-extrabold text-slate-900"><?= $pendingOrders ?></div>
        <p class="text-[10px] text-amber-600 font-semibold mt-1">Need fulfillment</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Left 2 Cols: Recent Orders -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Recent Customer Orders</h3>
                <p class="text-[11px] text-slate-400">Latest activity from your shop</p>
            </div>
            <a href="orders.php" class="text-xs font-bold text-indigo-600 hover:underline">View All Orders &rarr;</a>
        </div>

        <?php if (empty($recentOrders)): ?>
            <p class="text-xs text-slate-400 py-8 text-center">No orders have been placed yet.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="text-slate-400 border-b border-slate-100 font-bold uppercase text-[10px]">
                            <th class="pb-2">Order</th>
                            <th class="pb-2">Customer</th>
                            <th class="pb-2">Total</th>
                            <th class="pb-2">Status</th>
                            <th class="pb-2 text-right">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <?php foreach ($recentOrders as $ro): ?>
                            <tr>
                                <td class="py-3 font-mono font-bold text-indigo-600">
                                    <a href="orders.php" class="hover:underline"><?= htmlspecialchars($ro['order_code']) ?></a>
                                </td>
                                <td class="py-3 font-semibold text-slate-900"><?= htmlspecialchars($ro['customer_name']) ?></td>
                                <td class="py-3 font-bold"><?= formatPrice($ro['total_amount']) ?></td>
                                <td class="py-3">
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold
                                        <?= $ro['status'] === 'Delivered' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($ro['status'] === 'Cancelled' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200') ?>">
                                        <?= htmlspecialchars($ro['status']) ?>
                                    </span>
                                </td>
                                <td class="py-3 text-right text-slate-400 text-[11px]"><?= date('M j, Y', strtotime($ro['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right 1 Col: Low Stock Warnings -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Low Stock Alert</h3>
                <p class="text-[11px] text-slate-400">Items with 5 or fewer units</p>
            </div>
            <i class="fa-solid fa-triangle-exclamation text-amber-500 text-sm"></i>
        </div>

        <?php if (empty($lowStockProducts)): ?>
            <div class="text-center py-8 text-xs text-slate-400">
                <i class="fa-solid fa-circle-check text-emerald-500 text-xl mb-2 block"></i>
                All products have healthy inventory levels.
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($lowStockProducts as $lp): ?>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center gap-3">
                            <img src="<?= htmlspecialchars($lp['image']) ?>" alt="" class="w-10 h-10 object-cover rounded-lg border border-slate-200">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 line-clamp-1"><?= htmlspecialchars($lp['name']) ?></h4>
                                <span class="text-[10px] text-slate-500"><?= formatPrice($lp['price']) ?></span>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold <?= $lp['stock'] == 0 ? 'text-rose-600 bg-rose-50 px-2 py-0.5 rounded' : 'text-amber-600 bg-amber-50 px-2 py-0.5 rounded' ?>">
                                <?= $lp['stock'] ?> left
                            </span>
                            <a href="product-form.php?id=<?= $lp['id'] ?>" class="block text-[10px] text-indigo-600 font-semibold mt-1 hover:underline">Restock</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

</main>
</div>
</body>
</html>
