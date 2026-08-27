<?php
// admin/users.php
$pageTitle = "Registered Customers";
$pageHeading = "Registered Customers Management";
require_once __DIR__ . '/admin_header.php';

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT u.*, 
           COUNT(o.id) AS total_orders, 
           COALESCE(SUM(o.total_amount), 0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id AND o.status != 'Cancelled'
";

if (!empty($search)) {
    $sql .= " WHERE u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?";
    $sql .= " GROUP BY u.id ORDER BY u.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
} else {
    $sql .= " GROUP BY u.id ORDER BY u.id DESC";
    $stmt = $pdo->query($sql);
}

$users = $stmt->fetchAll();
?>

<!-- Customers Container -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    
    <!-- Table Header Toolbar -->
    <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-extrabold text-slate-900">Registered Customers (<?= count($users) ?>)</h3>
            <p class="text-xs text-slate-400">View customer account profiles, order histories, and lifetime spending</p>
        </div>

        <form method="GET" action="users.php" class="relative">
            <input 
                type="text" 
                name="search" 
                value="<?= htmlspecialchars($search) ?>" 
                placeholder="Search name, email, phone..." 
                class="bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 w-56 sm:w-72"
            >
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
            <?php if (!empty($search)): ?>
                <a href="users.php" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs"><i class="fa-solid fa-xmark"></i></a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Table -->
    <?php if (empty($users)): ?>
        <div class="p-12 text-center text-xs text-slate-400">
            No registered customers found.
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px]">
                    <tr>
                        <th class="p-4">Customer</th>
                        <th class="p-4">Contact Info</th>
                        <th class="p-4">Saved Address</th>
                        <th class="p-4 text-center">Orders</th>
                        <th class="p-4 text-right">Total Spent</th>
                        <th class="p-4 text-right">Joined</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <?php if (!empty($u['photo'])): 
                                        $userImg = filter_var($u['photo'], FILTER_VALIDATE_URL) ? $u['photo'] : '../' . $u['photo'];
                                    ?>
                                        <img src="<?= htmlspecialchars($userImg) ?>" alt="" class="w-9 h-9 rounded-xl object-cover border border-slate-200 shrink-0">
                                    <?php else: ?>
                                        <div class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-xs shrink-0">
                                            <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h4 class="font-bold text-slate-900 text-xs"><?= htmlspecialchars($u['name']) ?></h4>
                                        <p class="text-[11px] text-slate-400">ID: #<?= $u['id'] ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="p-4">
                                <p class="font-semibold text-slate-800"><?= htmlspecialchars($u['email']) ?></p>
                                <p class="text-[11px] text-slate-400"><?= htmlspecialchars($u['phone'] ?: 'No phone added') ?></p>
                            </td>
                            <td class="p-4 max-w-xs">
                                <p class="text-[11px] text-slate-600 line-clamp-2"><?= htmlspecialchars($u['address'] ?: 'No address saved yet') ?></p>
                            </td>
                            <td class="p-4 text-center">
                                <span class="inline-block bg-slate-100 font-bold text-slate-800 px-2.5 py-1 rounded-md text-xs">
                                    <?= $u['total_orders'] ?> orders
                                </span>
                            </td>
                            <td class="p-4 text-right">
                                <span class="font-extrabold text-slate-900 text-xs"><?= formatPrice($u['total_spent']) ?></span>
                            </td>
                            <td class="p-4 text-right text-slate-400 text-[11px]">
                                <?= date('M d, Y', strtotime($u['created_at'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

</main>
</div>
</body>
</html>
