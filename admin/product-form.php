<?php
// admin/product-form.php
$pageHeading = "Product Editor";
require_once __DIR__ . '/admin_header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = ($id > 0);

$name = '';
$description = '';
$price = '';
$original_price = '';
$category = 'Electronics';
$image = '';
$stock = 10;
$featured = 0;
$error = '';
$success = '';

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if ($product) {
        $name = $product['name'];
        $description = $product['description'];
        $price = $product['price'];
        $original_price = $product['original_price'];
        $category = $product['category'];
        $image = $product['image'];
        $stock = $product['stock'];
        $featured = $product['featured'];
        $pageHeading = "Edit: " . htmlspecialchars($product['name']);
    } else {
        header("Location: products.php");
        exit;
    }
} else {
    $pageHeading = "Create New Product";
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $original_price = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : null;
    $category = trim($_POST['category'] ?? 'Electronics');
    $image = trim($_POST['image'] ?? '');
    $stock = (int)($_POST['stock'] ?? 0);
    $featured = isset($_POST['featured']) ? 1 : 0;

    if (empty($image)) {
        $image = 'https://images.unsplash.com/photo-1526170375885-4d8ecf77b99f?w=600&auto=format&fit=crop&q=80';
    }

    if (empty($name) || $price <= 0) {
        $error = "Please provide a valid product name and positive price.";
    } else {
        if ($isEdit) {
            $stmt = $pdo->prepare("
                UPDATE products 
                SET name = ?, description = ?, price = ?, original_price = ?, category = ?, image = ?, stock = ?, featured = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $price, $original_price, $category, $image, $stock, $featured, $id]);
            $success = "Product updated successfully!";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO products (name, description, price, original_price, category, image, stock, featured)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $description, $price, $original_price, $category, $image, $stock, $featured]);
            $newId = $pdo->lastInsertId();
            header("Location: product-form.php?id=$newId&created=1");
            exit;
        }
    }
}

if (isset($_GET['created'])) {
    $success = "Product created successfully!";
}

$pageTitle = $isEdit ? "Edit Product" : "Add Product";
?>

<div class="max-w-4xl mx-auto">
    <!-- Breadcrumb & Back -->
    <div class="flex items-center justify-between mb-6">
        <a href="products.php" class="text-xs font-semibold text-slate-500 hover:text-slate-900 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Products</span>
        </a>
        <?php if ($isEdit): ?>
            <a href="../product.php?id=<?= $id ?>" target="_blank" class="text-xs font-semibold text-indigo-600 hover:underline flex items-center gap-1">
                <span>View on Storefront</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
        <?php endif; ?>
    </div>

    <?php if (!empty($error)): ?>
        <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-800 text-xs px-4 py-3 rounded-xl flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs px-4 py-3 rounded-xl flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <!-- Form Card -->
    <form method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            
            <!-- Product Title -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Product Title *</label>
                <input 
                    type="text" 
                    name="name" 
                    value="<?= htmlspecialchars($name) ?>" 
                    placeholder="e.g. Wireless Noise-Canceling Headphones" 
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white"
                    required
                >
            </div>

            <!-- Category -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Category *</label>
                <input 
                    type="text" 
                    name="category" 
                    value="<?= htmlspecialchars($category) ?>" 
                    list="categoryList"
                    placeholder="e.g. Electronics, Fashion, Home..." 
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white"
                    required
                >
                <datalist id="categoryList">
                    <option value="Electronics">
                    <option value="Fashion">
                    <option value="Home & Kitchen">
                    <option value="Sports & Outdoors">
                    <option value="Beauty & Personal Care">
                </datalist>
            </div>

            <!-- Stock Count -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Stock Quantity *</label>
                <input 
                    type="number" 
                    name="stock" 
                    value="<?= $stock ?>" 
                    min="0" 
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white"
                    required
                >
            </div>

            <!-- Selling Price -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Selling Price (₹) *</label>
                <input 
                    type="number" 
                    step="0.01" 
                    name="price" 
                    value="<?= htmlspecialchars($price) ?>" 
                    placeholder="1499.00" 
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white"
                    required
                >
            </div>

            <!-- Original Price (Strike-through) -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Original Price (₹) (Optional for Discount)</label>
                <input 
                    type="number" 
                    step="0.01" 
                    name="original_price" 
                    value="<?= htmlspecialchars($original_price ?? '') ?>" 
                    placeholder="1999.00" 
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white"
                >
            </div>

            <!-- Image URL -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Product Image URL</label>
                <input 
                    type="url" 
                    name="image" 
                    value="<?= htmlspecialchars($image) ?>" 
                    placeholder="https://images.unsplash.com/..." 
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white font-mono text-xs"
                >
                <p class="text-[11px] text-slate-400 mt-1">Leave empty to use high quality demo placeholder</p>
            </div>

            <!-- Description -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Description & Specifications</label>
                <textarea 
                    name="description" 
                    rows="5" 
                    placeholder="Describe product highlights, dimensions, materials, and benefits..." 
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white leading-relaxed"
                ><?= htmlspecialchars($description) ?></textarea>
            </div>

            <!-- Featured Checkbox -->
            <div class="sm:col-span-2">
                <label class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-100/60 transition">
                    <input type="checkbox" name="featured" value="1" <?= $featured ? 'checked' : '' ?> class="rounded text-indigo-600 focus:ring-indigo-500 w-4 h-4">
                    <div>
                        <span class="block text-xs font-bold text-slate-800">Feature this product</span>
                        <span class="text-[11px] text-slate-500">Show special badge and highlight in showcase</span>
                    </div>
                </label>
            </div>

        </div>

        <!-- Submit Buttons -->
        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="products.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold px-5 py-2.5 rounded-xl transition">
                Cancel
            </a>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-6 py-2.5 rounded-xl shadow-md shadow-indigo-600/20 transition flex items-center gap-2">
                <i class="fa-solid fa-floppy-disk"></i>
                <span><?= $isEdit ? 'Save Changes' : 'Publish Product' ?></span>
            </button>
        </div>
    </form>
</div>

</main>
</div>
</body>
</html>
