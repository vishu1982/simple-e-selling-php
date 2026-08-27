<?php
// cart.php
require_once __DIR__ . '/config/db.php';

$couponMessage = '';
$couponStatus = '';

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'update_qty') {
        $productId = (int)$_POST['product_id'];
        $qty = max(1, (int)$_POST['quantity']);
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] = $qty;
        }
    } elseif ($action === 'remove_item') {
        $productId = (int)$_POST['product_id'];
        unset($_SESSION['cart'][$productId]);
    } elseif ($action === 'clear_cart') {
        $_SESSION['cart'] = [];
        unset($_SESSION['coupon']);
    } elseif ($action === 'apply_coupon') {
        $code = strtoupper(trim($_POST['coupon_code']));
        if ($code === 'SAVE10') {
            $_SESSION['coupon'] = [
                'code' => 'SAVE10',
                'discount_percent' => 10
            ];
            $couponMessage = "Coupon 'SAVE10' applied! 10% discount added.";
            $couponStatus = 'success';
        } else {
            $couponMessage = "Invalid coupon code. Try 'SAVE10'.";
            $couponStatus = 'danger';
        }
    } elseif ($action === 'remove_coupon') {
        unset($_SESSION['coupon']);
        $couponMessage = "Coupon removed.";
        $couponStatus = 'info';
    }

    // Redirect to avoid form resubmission
    header("Location: cart.php");
    exit;
}

// Fetch products currently in cart
$cartItems = [];
$subtotal = 0;

if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $productIds = array_keys($_SESSION['cart']);
    if (!empty($productIds)) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
        $stmt->execute($productIds);
        $products = $stmt->fetchAll();

        foreach ($products as $p) {
            $qty = $_SESSION['cart'][$p['id']];
            $itemSubtotal = $p['price'] * $qty;
            $subtotal += $itemSubtotal;
            $cartItems[] = [
                'product' => $p,
                'quantity' => $qty,
                'subtotal' => $itemSubtotal
            ];
        }
    }
}

// Discount Calculation
$discount = 0;
if (isset($_SESSION['coupon'])) {
    $discount = ($subtotal * $_SESSION['coupon']['discount_percent']) / 100;
}

// Shipping calculation: Free over ₹499, otherwise ₹49 (if cart is not empty)
$shipping = ($subtotal > 0 && $subtotal < 499) ? 49.00 : 0.00;
$grandTotal = max(0, $subtotal - $discount + $shipping);

$pageTitle = "Your Shopping Cart - NovaMart";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex items-center justify-between pb-6 mb-6 border-b border-slate-200">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Shopping Cart</h1>
            <p class="text-xs text-slate-500 mt-1">Review your selected products before checking out</p>
        </div>
        <?php if (!empty($cartItems)): ?>
            <form method="POST" action="cart.php" onsubmit="return confirm('Are you sure you want to empty your cart?');">
                <input type="hidden" name="action" value="clear_cart">
                <button type="submit" class="text-xs text-rose-600 hover:text-rose-700 font-semibold flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-rose-200 hover:bg-rose-50 transition">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Empty Cart</span>
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($cartItems)): ?>
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center shadow-sm max-w-xl mx-auto my-12">
            <div class="w-20 h-20 bg-brand-50 text-brand-500 rounded-full flex items-center justify-center mx-auto mb-5 text-3xl">
                <i class="fa-solid fa-cart-shopping"></i>
            </div>
            <h2 class="text-xl font-bold text-slate-800 mb-2">Your cart is currently empty</h2>
            <p class="text-slate-500 text-sm mb-6">Looks like you haven't added anything to your cart yet.</p>
            <a href="index.php" class="inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm px-6 py-3 rounded-xl shadow-md shadow-brand-500/20 transition">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Explore Products</span>
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            
            <!-- Left 2 Cols: Cart Item List -->
            <div class="lg:col-span-2 space-y-4">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm divide-y divide-slate-100 overflow-hidden">
                    <?php foreach ($cartItems as $item): 
                        $p = $item['product'];
                    ?>
                        <div class="p-4 sm:p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            <!-- Image + Title -->
                            <div class="flex items-center gap-4 flex-1">
                                <img 
                                    src="<?= htmlspecialchars($p['image']) ?>" 
                                    alt="<?= htmlspecialchars($p['name']) ?>" 
                                    class="w-20 h-20 object-cover rounded-xl border border-slate-100 bg-slate-50 shrink-0"
                                >
                                <div>
                                    <span class="text-[11px] font-semibold text-brand-600 uppercase tracking-wider"><?= htmlspecialchars($p['category']) ?></span>
                                    <h3 class="font-bold text-slate-900 text-sm hover:text-brand-600 transition line-clamp-1">
                                        <a href="product.php?id=<?= $p['id'] ?>">
                                            <?= htmlspecialchars($p['name']) ?>
                                        </a>
                                    </h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Unit Price: <?= formatPrice($p['price']) ?></p>
                                </div>
                            </div>

                            <!-- Qty + Subtotal + Delete -->
                            <div class="flex items-center justify-between sm:justify-end gap-6 w-full sm:w-auto pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                                <!-- Quantity controls -->
                                <form method="POST" action="cart.php" class="flex items-center border border-slate-200 rounded-lg overflow-hidden bg-slate-50">
                                    <input type="hidden" name="action" value="update_qty">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <input 
                                        type="number" 
                                        name="quantity" 
                                        value="<?= $item['quantity'] ?>" 
                                        min="1" 
                                        max="<?= $p['stock'] ?>" 
                                        onchange="this.form.submit()" 
                                        class="w-14 py-1 text-center bg-transparent text-xs font-bold text-slate-800 focus:outline-none"
                                    >
                                </form>

                                <div class="text-right">
                                    <span class="block font-extrabold text-slate-900 text-sm">
                                        <?= formatPrice($item['subtotal']) ?>
                                    </span>
                                </div>

                                <form method="POST" action="cart.php">
                                    <input type="hidden" name="action" value="remove_item">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="text-slate-400 hover:text-rose-600 transition p-1" title="Remove item">
                                        <i class="fa-solid fa-trash-can text-sm"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <a href="index.php" class="text-brand-600 hover:underline text-xs font-bold flex items-center gap-1.5">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Continue Shopping</span>
                    </a>
                </div>
            </div>

            <!-- Right 1 Col: Summary & Coupon -->
            <div class="space-y-6">
                <!-- Coupon Card -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <h3 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-ticket text-brand-600"></i>
                        <span>Have a Coupon Code?</span>
                    </h3>

                    <?php if (isset($_SESSION['coupon'])): ?>
                        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 flex items-center justify-between text-xs text-emerald-800">
                            <div>
                                <span class="font-mono font-bold"><?= htmlspecialchars($_SESSION['coupon']['code']) ?></span> (10% Discount Applied)
                            </div>
                            <form method="POST" action="cart.php">
                                <input type="hidden" name="action" value="remove_coupon">
                                <button type="submit" class="text-rose-600 hover:text-rose-800 font-bold ml-2">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="cart.php" class="flex gap-2">
                            <input type="hidden" name="action" value="apply_coupon">
                            <input 
                                type="text" 
                                name="coupon_code" 
                                placeholder="Try 'SAVE10'" 
                                class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs uppercase font-mono font-bold focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                                required
                            >
                            <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-4 py-2 rounded-xl transition">
                                Apply
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Order Summary Card -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <h3 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100">
                        Order Summary
                    </h3>

                    <div class="space-y-3 text-xs text-slate-600 pb-4 border-b border-slate-100">
                        <div class="flex justify-between">
                            <span>Subtotal (<?= getCartCount() ?> items)</span>
                            <span class="font-bold text-slate-900"><?= formatPrice($subtotal) ?></span>
                        </div>

                        <?php if ($discount > 0): ?>
                            <div class="flex justify-between text-emerald-600 font-semibold">
                                <span>Discount (10%)</span>
                                <span>-<?= formatPrice($discount) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="flex justify-between">
                            <span>Estimated Shipping</span>
                            <span class="font-bold text-slate-900">
                                <?= $shipping == 0 ? '<span class="text-emerald-600 uppercase font-bold text-[10px] bg-emerald-50 px-2 py-0.5 rounded">FREE</span>' : formatPrice($shipping) ?>
                            </span>
                        </div>
                        <?php if ($subtotal < 499 && $subtotal > 0): ?>
                            <p class="text-[11px] text-amber-600 bg-amber-50 p-2 rounded-lg">
                                💡 Add <?= formatPrice(499 - $subtotal) ?> more to get <strong>FREE Express Shipping</strong>!
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Grand Total -->
                    <div class="flex justify-between items-baseline pt-4 pb-6">
                        <span class="text-sm font-bold text-slate-900">Grand Total</span>
                        <span class="text-2xl font-extrabold text-slate-900"><?= formatPrice($grandTotal) ?></span>
                    </div>

                    <a href="checkout.php" class="w-full block text-center bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3.5 px-4 rounded-xl shadow-lg shadow-brand-500/25 transition">
                        <span>Proceed to Checkout</span>
                        <i class="fa-solid fa-arrow-right ml-2 text-xs"></i>
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
