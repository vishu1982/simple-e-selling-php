<?php
// product.php
require_once __DIR__ . '/config/db.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($productId <= 0) {
    header("Location: index.php");
    exit;
}

// Fetch product details
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: index.php");
    exit;
}

$alertMessage = '';
$alertType = 'success';

// Handle Add to Cart / Buy Now
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $qty = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;

    if ($product['stock'] >= $qty) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] += $qty;
        } else {
            $_SESSION['cart'][$productId] = $qty;
        }

        if ($_POST['action'] === 'buy_now') {
            header("Location: checkout.php");
            exit;
        } else {
            $alertMessage = "Successfully added " . $qty . " item(s) to your cart!";
        }
    } else {
        $alertMessage = "Sorry, only " . $product['stock'] . " items available.";
        $alertType = 'danger';
    }
}

// Fetch Related Products (same category, excluding current)
$relStmt = $pdo->prepare("SELECT * FROM products WHERE category = ? AND id != ? LIMIT 4");
$relStmt->execute([$product['category'], $productId]);
$relatedProducts = $relStmt->fetchAll();

$discount = 0;
if (!empty($product['original_price']) && $product['original_price'] > $product['price']) {
    $discount = round((($product['original_price'] - $product['price']) / $product['original_price']) * 100);
}

$pageTitle = htmlspecialchars($product['name']) . " - NovaMart";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6">
        <a href="index.php" class="hover:text-brand-600">Home</a>
        <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
        <a href="index.php?category=<?= urlencode($product['category']) ?>" class="hover:text-brand-600"><?= htmlspecialchars($product['category']) ?></a>
        <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
        <span class="text-slate-800 font-semibold truncate max-w-xs"><?= htmlspecialchars($product['name']) ?></span>
    </nav>

    <!-- Flash Alert -->
    <?php if (!empty($alertMessage)): ?>
        <div class="mb-6">
            <div class="<?= $alertType === 'success' ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-rose-50 border-rose-300 text-rose-800' ?> border px-4 py-3 rounded-xl flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-3">
                    <i class="fa-solid <?= $alertType === 'success' ? 'fa-circle-check text-emerald-600' : 'fa-circle-exclamation text-rose-600' ?> text-lg"></i>
                    <span class="text-sm font-medium"><?= $alertMessage ?></span>
                </div>
                <a href="cart.php" class="text-xs font-bold underline hover:opacity-80">View Cart &rarr;</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Product Showcase -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-10 mb-12">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-12 items-start">
            
            <!-- Left: Product Image -->
            <div class="space-y-4">
                <div class="relative bg-slate-100 rounded-2xl overflow-hidden aspect-square border border-slate-200">
                    <img 
                        src="<?= htmlspecialchars($product['image']) ?>" 
                        alt="<?= htmlspecialchars($product['name']) ?>" 
                        class="w-full h-full object-cover object-center"
                        onerror="this.src='https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&auto=format&fit=crop&q=80'"
                    >
                    <?php if ($discount > 0): ?>
                        <span class="absolute top-4 left-4 bg-rose-500 text-white font-bold text-xs uppercase px-3 py-1 rounded-lg shadow-md">
                            Save <?= $discount ?>%
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right: Product Info & Purchase Form -->
            <div class="flex flex-col">
                <div class="flex items-center gap-2 mb-2">
                    <span class="bg-brand-50 text-brand-700 text-xs font-semibold px-2.5 py-1 rounded-md border border-brand-100">
                        <?= htmlspecialchars($product['category']) ?>
                    </span>
                    <div class="flex items-center gap-1 text-amber-400 text-xs">
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star"></i>
                        <i class="fa-solid fa-star-half-stroke"></i>
                        <span class="text-slate-500 font-medium ml-1">(4.8 / 5.0 • 120 reviews)</span>
                    </div>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight mb-4">
                    <?= htmlspecialchars($product['name']) ?>
                </h1>

                <!-- Price Row -->
                <div class="flex items-baseline gap-3 p-4 bg-slate-50 rounded-2xl border border-slate-100 mb-6">
                    <span class="text-3xl font-extrabold text-slate-900"><?= formatPrice($product['price']) ?></span>
                    <?php if (!empty($product['original_price']) && $product['original_price'] > $product['price']): ?>
                        <span class="text-base text-slate-400 line-through"><?= formatPrice($product['original_price']) ?></span>
                        <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded">
                            You save <?= formatPrice($product['original_price'] - $product['price']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Stock Status -->
                <div class="flex items-center gap-2 mb-6 text-xs font-medium">
                    <?php if ($product['stock'] > 0): ?>
                        <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-emerald-700 font-semibold">In Stock (<?= $product['stock'] ?> units remaining)</span>
                    <?php else: ?>
                        <span class="inline-block w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                        <span class="text-rose-700 font-semibold">Currently Out of Stock</span>
                    <?php endif; ?>
                </div>

                <!-- Description -->
                <div class="prose prose-sm text-slate-600 mb-8 leading-relaxed">
                    <h3 class="text-xs uppercase font-bold tracking-wider text-slate-400 mb-2">Description</h3>
                    <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                </div>

                <!-- Action Form -->
                <?php if ($product['stock'] > 0): ?>
                    <form method="POST" action="product.php?id=<?= $product['id'] ?>" class="space-y-4 pt-4 border-t border-slate-100">
                        <div class="flex items-center gap-4">
                            <label class="text-xs font-bold text-slate-700 uppercase tracking-wider">Quantity:</label>
                            <div class="flex items-center border border-slate-200 rounded-xl overflow-hidden bg-slate-50">
                                <button type="button" onclick="decrementQty()" class="px-3 py-2 text-slate-600 hover:bg-slate-200 transition">
                                    <i class="fa-solid fa-minus text-xs"></i>
                                </button>
                                <input 
                                    type="number" 
                                    id="qtyInput" 
                                    name="quantity" 
                                    value="1" 
                                    min="1" 
                                    max="<?= $product['stock'] ?>" 
                                    class="w-14 text-center bg-transparent text-sm font-bold text-slate-800 focus:outline-none"
                                >
                                <button type="button" onclick="incrementQty()" class="px-3 py-2 text-slate-600 hover:bg-slate-200 transition">
                                    <i class="fa-solid fa-plus text-xs"></i>
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3 pt-2">
                            <button 
                                type="submit" 
                                name="action" 
                                value="add_to_cart" 
                                class="flex-1 bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 px-6 rounded-xl shadow-md shadow-brand-500/20 transition flex items-center justify-center gap-2"
                            >
                                <i class="fa-solid fa-cart-plus"></i>
                                <span>Add to Cart</span>
                            </button>
                            <button 
                                type="submit" 
                                name="action" 
                                value="buy_now" 
                                class="flex-1 bg-slate-900 hover:bg-slate-800 text-white font-bold py-3.5 px-6 rounded-xl shadow-md transition flex items-center justify-center gap-2"
                            >
                                <i class="fa-solid fa-bolt"></i>
                                <span>Buy Now</span>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="p-4 bg-slate-100 text-slate-600 rounded-xl text-center text-sm font-semibold">
                        This item is currently sold out. Please check back later!
                    </div>
                <?php endif; ?>

                <!-- Perks List -->
                <div class="grid grid-cols-2 gap-4 mt-8 pt-6 border-t border-slate-100 text-xs text-slate-500">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-truck-ramp-box text-brand-600 text-sm"></i>
                        <span>Dispatched within 24 hours</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-shield-check text-emerald-600 text-sm"></i>
                        <span>1-Year Official Warranty</span>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
        <section class="mb-12">
            <h2 class="text-xl font-extrabold text-slate-900 mb-6">You May Also Like</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($relatedProducts as $rel): ?>
                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow transition group flex flex-col justify-between">
                        <a href="product.php?id=<?= $rel['id'] ?>" class="block relative aspect-square bg-slate-100 overflow-hidden">
                            <img 
                                src="<?= htmlspecialchars($rel['image']) ?>" 
                                alt="<?= htmlspecialchars($rel['name']) ?>" 
                                class="w-full h-full object-cover group-hover:scale-105 transition"
                            >
                        </a>
                        <div class="p-4">
                            <span class="text-[11px] font-semibold text-brand-600"><?= htmlspecialchars($rel['category']) ?></span>
                            <h4 class="font-bold text-slate-900 text-xs truncate mt-1">
                                <a href="product.php?id=<?= $rel['id'] ?>" class="hover:text-brand-600">
                                    <?= htmlspecialchars($rel['name']) ?>
                                </a>
                            </h4>
                            <div class="flex items-center justify-between mt-3">
                                <span class="font-extrabold text-sm text-slate-900"><?= formatPrice($rel['price']) ?></span>
                                <a href="product.php?id=<?= $rel['id'] ?>" class="text-xs bg-slate-100 hover:bg-brand-50 hover:text-brand-600 font-semibold px-2.5 py-1 rounded-lg transition">
                                    View
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<script>
function incrementQty() {
    const input = document.getElementById('qtyInput');
    const max = parseInt(input.getAttribute('max')) || 99;
    let val = parseInt(input.value) || 1;
    if (val < max) {
        input.value = val + 1;
    }
}
function decrementQty() {
    const input = document.getElementById('qtyInput');
    let val = parseInt(input.value) || 1;
    if (val > 1) {
        input.value = val - 1;
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
