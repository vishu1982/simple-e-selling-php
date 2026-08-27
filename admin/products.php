<?php
// admin/products.php
$pageTitle = "Manage Products";
$pageHeading = "Product Catalog Management";
require_once __DIR__ . '/admin_header.php';

$message = '';
$messageType = 'success';

// Handle Delete Product
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delId = (int)$_GET['id'];
    $delStmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $delStmt->execute([$delId]);
    $message = "Product #$delId has been deleted successfully.";
}

// Fetch all products
$search = trim($_GET['search'] ?? '');
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE name LIKE ? OR category LIKE ? ORDER BY id DESC");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
}
$products = $stmt->fetchAll();
?>

<?php if (!empty($message)): ?>
    <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs px-4 py-3 rounded-xl flex items-center justify-between">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span><?= htmlspecialchars($message) ?></span>
        </div>
    </div>
<?php endif; ?>

<!-- Products Table Container -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    
    <!-- Table Header Toolbar -->
    <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-extrabold text-slate-900">All Products (<?= count($products) ?>)</h3>
            <p class="text-xs text-slate-400">Manage pricing, inventory levels, and product descriptions</p>
        </div>

        <div class="flex items-center gap-3">
            <form method="GET" action="products.php" class="relative">
                <input 
                    type="text" 
                    name="search" 
                    value="<?= htmlspecialchars($search) ?>" 
                    placeholder="Search product or category..." 
                    class="bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 w-56 sm:w-64"
                >
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <?php if (!empty($search)): ?>
                    <a href="products.php" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs"><i class="fa-solid fa-xmark"></i></a>
                <?php endif; ?>
            </form>

            <a href="product-form.php" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition flex items-center gap-1.5 shrink-0">
                <i class="fa-solid fa-plus"></i>
                <span>Add Product</span>
            </a>
        </div>
    </div>

    <!-- Table -->
    <?php if (empty($products)): ?>
        <div class="p-12 text-center text-xs text-slate-400">
            No products found matching your criteria.
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px]">
                    <tr>
                        <th class="p-4">Product</th>
                        <th class="p-4">Category</th>
                        <th class="p-4">Price</th>
                        <th class="p-4 text-center">Stock</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php foreach ($products as $p): ?>
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <img 
                                        src="<?= htmlspecialchars($p['image']) ?>" 
                                        alt="" 
                                        class="w-12 h-12 rounded-xl object-cover border border-slate-200 bg-slate-100 shrink-0"
                                        onerror="this.src='https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&auto=format&fit=crop&q=80'"
                                    >
                                    <div>
                                        <h4 class="font-bold text-slate-900 text-xs line-clamp-1"><?= htmlspecialchars($p['name']) ?></h4>
                                        <p class="text-[11px] text-slate-400 line-clamp-1 max-w-xs"><?= htmlspecialchars($p['description']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="p-4">
                                <span class="bg-slate-100 text-slate-700 font-semibold px-2.5 py-1 rounded-md text-[11px]">
                                    <?= htmlspecialchars($p['category']) ?>
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="font-bold text-slate-900"><?= formatPrice($p['price']) ?></div>
                                <?php if (!empty($p['original_price']) && $p['original_price'] > $p['price']): ?>
                                    <div class="text-[10px] text-slate-400 line-through"><?= formatPrice($p['original_price']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 text-center">
                                <span class="font-bold text-xs <?= $p['stock'] <= 5 ? ($p['stock'] == 0 ? 'text-rose-600' : 'text-amber-600') : 'text-slate-700' ?>">
                                    <?= $p['stock'] ?>
                                </span>
                            </td>
                            <td class="p-4 text-center">
                                <?php if ($p['featured']): ?>
                                    <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded-full">
                                        Featured
                                    </span>
                                <?php else: ?>
                                    <span class="text-slate-400 text-[10px]">Standard</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 text-right space-x-2">
                                <a href="../product.php?id=<?= $p['id'] ?>" target="_blank" class="text-slate-400 hover:text-indigo-600 p-1.5 transition" title="Preview on Store">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                <a href="product-form.php?id=<?= $p['id'] ?>" class="text-slate-600 hover:text-indigo-600 font-semibold p-1.5 transition" title="Edit Product">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <a 
                                    href="products.php?action=delete&id=<?= $p['id'] ?>" 
                                    onclick="return confirm('Are you sure you want to delete this product?');" 
                                    class="text-slate-400 hover:text-rose-600 p-1.5 transition" 
                                    title="Delete Product"
                                >
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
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
