<?php
// index.php
require_once __DIR__ . '/config/db.php';

// Handle Add to Cart action
$alertMessage = '';
$alertType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    $productId = (int)$_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;

    // Check if product exists and has stock
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $prod = $stmt->fetch();

    if ($prod) {
        if ($prod['stock'] >= $quantity) {
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            if (isset($_SESSION['cart'][$productId])) {
                $_SESSION['cart'][$productId] += $quantity;
            } else {
                $_SESSION['cart'][$productId] = $quantity;
            }
            $alertMessage = "Added <strong>" . htmlspecialchars($prod['name']) . "</strong> to your cart!";
        } else {
            $alertMessage = "Sorry, only " . $prod['stock'] . " items left in stock.";
            $alertType = 'danger';
        }
    }
}

// Fetch categories for filtering
$catStmt = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category ASC");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

// Build search & filter query
$selectedCategory = isset($_GET['category']) ? trim($_GET['category']) : '';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$sortOption = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';

$sql = "SELECT * FROM products WHERE 1=1";
$params = [];

if (!empty($selectedCategory)) {
    $sql .= " AND category = ?";
    $params[] = $selectedCategory;
}

if (!empty($searchQuery)) {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

switch ($sortOption) {
    case 'price_asc':
        $sql .= " ORDER BY price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY price DESC";
        break;
    case 'name_asc':
        $sql .= " ORDER BY name ASC";
        break;
    case 'newest':
    default:
        $sql .= " ORDER BY id DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = "NovaMart - Discover Best Deals & Products";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Main Content -->
<main class="flex-grow">
    <!-- Flash Alert -->
    <?php if (!empty($alertMessage)): ?>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="<?= $alertType === 'success' ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-rose-50 border-rose-300 text-rose-800' ?> border px-4 py-3 rounded-xl flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-3">
                    <i class="fa-solid <?= $alertType === 'success' ? 'fa-circle-check text-emerald-600' : 'fa-circle-exclamation text-rose-600' ?> text-lg"></i>
                    <span class="text-sm"><?= $alertMessage ?></span>
                </div>
                <div class="flex items-center gap-3">
                    <a href="cart.php" class="text-xs font-bold underline hover:opacity-80">View Cart &rarr;</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Hero Banner (Only shown if not searching) -->
    <?php if (empty($searchQuery) && empty($selectedCategory)): ?>
    <section class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white py-12 lg:py-16 relative overflow-hidden border-b border-indigo-900/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
                <div>
                    <span class="inline-block bg-brand-500/20 text-brand-300 border border-brand-500/30 text-xs font-semibold px-3 py-1 rounded-full uppercase tracking-wider mb-4">
                        ⚡ Spring Mega Sale • Up to 40% Off
                    </span>
                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight text-white mb-4">
                        Upgrade Your Lifestyle with Handpicked Tech & Essentials.
                    </h1>
                    <p class="text-slate-300 text-base mb-6 max-w-lg leading-relaxed">
                        Explore our curated selection of high-performance gadgets, modern fashion, and premium home goods with fast checkout.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <a href="#products-section" class="bg-brand-600 hover:bg-brand-500 text-white font-semibold px-6 py-3 rounded-xl shadow-lg shadow-brand-600/30 transition flex items-center gap-2">
                            <span>Browse Catalog</span>
                            <i class="fa-solid fa-arrow-down text-xs"></i>
                        </a>
                        <a href="index.php?category=Electronics" class="bg-slate-800/80 hover:bg-slate-800 text-slate-200 border border-slate-700 font-semibold px-6 py-3 rounded-xl transition">
                            Explore Electronics
                        </a>
                    </div>
                </div>

                <div class="hidden lg:block relative">
                    <div class="w-full h-80 rounded-2xl bg-gradient-to-tr from-brand-600/20 to-pink-500/20 border border-white/10 p-6 flex items-center justify-center backdrop-blur-sm">
                        <div class="text-center">
                            <div class="inline-flex p-4 rounded-2xl bg-white/10 backdrop-blur-md mb-4 shadow-inner text-amber-300 text-4xl">
                                <i class="fa-solid fa-gift"></i>
                            </div>
                            <h3 class="text-2xl font-bold text-white mb-2">Instant Discount Code</h3>
                            <p class="text-slate-300 text-sm mb-4">Apply code during checkout for instant savings</p>
                            <span class="bg-white/15 border border-white/20 px-4 py-2 rounded-lg font-mono font-bold tracking-widest text-lg text-amber-300 select-all">
                                SAVE10
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Catalog Section -->
    <section id="products-section" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        
        <!-- Filter and Search Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-slate-200">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-900">
                    <?php 
                    if (!empty($selectedCategory)) {
                        echo htmlspecialchars($selectedCategory);
                    } elseif (!empty($searchQuery)) {
                        echo "Search Results for \"" . htmlspecialchars($searchQuery) . "\"";
                    } else {
                        echo "All Products";
                    }
                    ?>
                </h2>
                <p class="text-xs text-slate-500 mt-1">Showing <?= count($products) ?> available items</p>
            </div>

            <!-- Sort and Filter Controls -->
            <div class="flex flex-wrap items-center gap-3">
                <!-- Category Select -->
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-slate-500">Category:</span>
                    <div class="flex flex-wrap gap-1.5">
                        <a href="index.php<?= !empty($searchQuery) ? '?search=' . urlencode($searchQuery) : '' ?>" class="text-xs px-3 py-1.5 rounded-lg font-medium transition <?= empty($selectedCategory) ? 'bg-brand-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' ?>">
                            All
                        </a>
                        <?php foreach ($categories as $cat): ?>
                            <a href="index.php?category=<?= urlencode($cat) ?><?= !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : '' ?>" class="text-xs px-3 py-1.5 rounded-lg font-medium transition <?= $selectedCategory === $cat ? 'bg-brand-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' ?>">
                                <?= htmlspecialchars($cat) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Sort dropdown -->
                <form action="index.php" method="GET" class="flex items-center gap-2">
                    <?php if (!empty($selectedCategory)): ?>
                        <input type="hidden" name="category" value="<?= htmlspecialchars($selectedCategory) ?>">
                    <?php endif; ?>
                    <?php if (!empty($searchQuery)): ?>
                        <input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>">
                    <?php endif; ?>
                    <select name="sort" onchange="this.form.submit()" class="bg-white border border-slate-200 text-xs font-semibold text-slate-700 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        <option value="newest" <?= $sortOption === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                        <option value="price_asc" <?= $sortOption === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_desc" <?= $sortOption === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="name_asc" <?= $sortOption === 'name_asc' ? 'selected' : '' ?>>Name: A to Z</option>
                    </select>
                </form>
            </div>
        </div>

        <!-- Active Filter Badge -->
        <?php if (!empty($selectedCategory) || !empty($searchQuery)): ?>
            <div class="flex items-center gap-2 mt-4 text-xs">
                <span class="text-slate-500 font-medium">Active filters:</span>
                <?php if (!empty($selectedCategory)): ?>
                    <span class="bg-brand-50 text-brand-700 border border-brand-200 px-2.5 py-1 rounded-full font-medium flex items-center gap-1.5">
                        Category: <?= htmlspecialchars($selectedCategory) ?>
                        <a href="index.php<?= !empty($searchQuery) ? '?search=' . urlencode($searchQuery) : '' ?>" class="hover:text-brand-900"><i class="fa-solid fa-xmark"></i></a>
                    </span>
                <?php endif; ?>
                <?php if (!empty($searchQuery)): ?>
                    <span class="bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 rounded-full font-medium flex items-center gap-1.5">
                        Query: "<?= htmlspecialchars($searchQuery) ?>"
                        <a href="index.php<?= !empty($selectedCategory) ? '?category=' . urlencode($selectedCategory) : '' ?>" class="hover:text-slate-900"><i class="fa-solid fa-xmark"></i></a>
                    </span>
                <?php endif; ?>
                <a href="index.php" class="text-rose-600 hover:underline font-semibold ml-2">Clear All</a>
            </div>
        <?php endif; ?>

        <!-- Products Grid -->
        <?php if (empty($products)): ?>
            <div class="text-center py-16 bg-white rounded-2xl border border-slate-200 mt-6 shadow-sm">
                <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400 text-2xl">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 mb-1">No products found</h3>
                <p class="text-slate-500 text-sm mb-4">Try clearing filters or searching for something else.</p>
                <a href="index.php" class="inline-flex items-center gap-2 bg-brand-600 text-white text-xs font-semibold px-4 py-2 rounded-lg hover:bg-brand-700 transition">
                    View All Products
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 mt-8">
                <?php foreach ($products as $prod): 
                    $discount = 0;
                    if (!empty($prod['original_price']) && $prod['original_price'] > $prod['price']) {
                        $discount = round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100);
                    }
                ?>
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition duration-200 flex flex-col overflow-hidden group">
                        
                        <!-- Image Container -->
                        <div class="relative bg-slate-100 aspect-square overflow-hidden">
                            <a href="product.php?id=<?= $prod['id'] ?>" class="block w-full h-full">
                                <img 
                                    src="<?= htmlspecialchars($prod['image']) ?>" 
                                    alt="<?= htmlspecialchars($prod['name']) ?>" 
                                    class="w-full h-full object-cover object-center group-hover:scale-105 transition duration-300"
                                    onerror="this.src='https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&auto=format&fit=crop&q=80'"
                                >
                            </a>

                            <!-- Badges -->
                            <div class="absolute top-3 left-3 flex flex-col gap-1.5">
                                <?php if ($discount > 0): ?>
                                    <span class="bg-rose-500 text-white font-bold text-[10px] uppercase px-2 py-0.5 rounded-md shadow-sm">
                                        -<?= $discount ?>% OFF
                                    </span>
                                <?php endif; ?>
                                <?php if ($prod['featured']): ?>
                                    <span class="bg-amber-500 text-white font-bold text-[10px] uppercase px-2 py-0.5 rounded-md shadow-sm">
                                        Featured
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Stock indicator badge -->
                            <div class="absolute top-3 right-3">
                                <?php if ($prod['stock'] <= 0): ?>
                                    <span class="bg-slate-900/80 backdrop-blur-sm text-rose-300 font-semibold text-[10px] px-2 py-0.5 rounded-md">
                                        Out of stock
                                    </span>
                                <?php elseif ($prod['stock'] <= 5): ?>
                                    <span class="bg-amber-500/90 text-white font-semibold text-[10px] px-2 py-0.5 rounded-md">
                                        Only <?= $prod['stock'] ?> left
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Details Body -->
                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between text-xs text-slate-400 mb-1">
                                    <span class="font-medium text-brand-600"><?= htmlspecialchars($prod['category']) ?></span>
                                    <span class="flex items-center gap-1 text-amber-400">
                                        <i class="fa-solid fa-star"></i>
                                        <span class="text-slate-600 font-semibold">4.8</span>
                                    </span>
                                </div>
                                <h3 class="font-bold text-slate-900 text-sm line-clamp-2 hover:text-brand-600 transition mb-2">
                                    <a href="product.php?id=<?= $prod['id'] ?>">
                                        <?= htmlspecialchars($prod['name']) ?>
                                    </a>
                                </h3>
                            </div>

                            <div>
                                <!-- Price -->
                                <div class="flex items-baseline gap-2 mb-3">
                                    <span class="text-lg font-extrabold text-slate-900"><?= formatPrice($prod['price']) ?></span>
                                    <?php if (!empty($prod['original_price']) && $prod['original_price'] > $prod['price']): ?>
                                        <span class="text-xs text-slate-400 line-through"><?= formatPrice($prod['original_price']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <!-- Add to Cart Button -->
                                <div class="flex items-center gap-2">
                                    <a href="product.php?id=<?= $prod['id'] ?>" class="flex-1 text-center bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold py-2 px-3 rounded-xl transition">
                                        View Details
                                    </a>
                                    <?php if ($prod['stock'] > 0): ?>
                                        <form method="POST" action="index.php" class="inline">
                                            <input type="hidden" name="action" value="add_to_cart">
                                            <input type="hidden" name="product_id" value="<?= $prod['id'] ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold py-2 px-3 rounded-xl shadow-sm hover:shadow transition flex items-center gap-1.5" title="Add to Cart">
                                                <i class="fa-solid fa-cart-plus"></i>
                                                <span class="hidden sm:inline">Add</span>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button disabled class="bg-slate-200 text-slate-400 text-xs font-semibold py-2 px-3 rounded-xl cursor-not-allowed">
                                            Sold Out
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
