<?php
// checkout.php
require_once __DIR__ . '/config/db.php';

// If cart is empty, redirect to cart
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$currentUser = getCurrentUser($pdo);
$isLoggedIn = ($currentUser !== null);

// Fetch Cart Products
$productIds = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($productIds), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($productIds);
$products = $stmt->fetchAll();

$cartItems = [];
$subtotal = 0;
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

$discount = 0;
if (isset($_SESSION['coupon'])) {
    $discount = ($subtotal * $_SESSION['coupon']['discount_percent']) / 100;
}
$shipping = ($subtotal > 0 && $subtotal < 499) ? 49.00 : 0.00;
$grandTotal = max(0, $subtotal - $discount + $shipping);

$error = '';

// Pre-fill fields if logged in or from previous POST
$customerName = $_POST['customer_name'] ?? ($currentUser['name'] ?? '');
$customerEmail = $_POST['customer_email'] ?? ($currentUser['email'] ?? '');
$customerPhone = $_POST['customer_phone'] ?? ($currentUser['phone'] ?? '');
$shippingAddress = $_POST['shipping_address'] ?? ($currentUser['address'] ?? '');

// Handle Order Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['customer_email'] ?? '');
    $phone = trim($_POST['customer_phone'] ?? '');
    $address = trim($_POST['shipping_address'] ?? '');
    $paymentMethod = trim($_POST['payment_method'] ?? 'Cash on Delivery');
    $createAccount = isset($_POST['create_account']) && !$isLoggedIn;
    $accountPassword = $_POST['account_password'] ?? '';

    if (empty($name) || empty($email) || empty($phone) || empty($address)) {
        $error = "Please fill in all required shipping and contact details.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($createAccount && strlen($accountPassword) < 6) {
        $error = "Password must be at least 6 characters to create an account.";
    } else {
        try {
            $pdo->beginTransaction();

            $userId = $isLoggedIn ? $currentUser['id'] : null;

            // Handle optional instant registration during checkout
            if ($createAccount) {
                // Check if user already exists
                $userCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $userCheck->execute([$email]);
                $existingUser = $userCheck->fetch();

                if ($existingUser) {
                    $userId = $existingUser['id'];
                } else {
                    $passHash = password_hash($accountPassword, PASSWORD_DEFAULT);
                    $insUser = $pdo->prepare("INSERT INTO users (name, email, password, phone, address) VALUES (?, ?, ?, ?, ?)");
                    $insUser->execute([$name, $email, $passHash, $phone, $address]);
                    $userId = $pdo->lastInsertId();

                    // Log in newly created user
                    $_SESSION['user_logged_in'] = true;
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                }
            }

            // Verify stock again before final commit
            foreach ($cartItems as $item) {
                $checkStmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
                $checkStmt->execute([$item['product']['id']]);
                $currStock = $checkStmt->fetchColumn();
                if ($currStock < $item['quantity']) {
                    throw new Exception("Product '" . $item['product']['name'] . "' only has " . $currStock . " item(s) left in stock.");
                }
            }

            // Generate Order Code: NM-XXXXXX
            $orderCode = 'NM-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));

            // Insert into orders table with user_id
            $orderStmt = $pdo->prepare("
                INSERT INTO orders (user_id, order_code, customer_name, customer_email, customer_phone, shipping_address, payment_method, discount_amount, total_amount, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Processing')
            ");
            $orderStmt->execute([
                $userId,
                $orderCode,
                $name,
                $email,
                $phone,
                $address,
                $paymentMethod,
                $discount,
                $grandTotal
            ]);
            $orderId = $pdo->lastInsertId();

            // Insert order items & reduce product stock
            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $updateStockStmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

            foreach ($cartItems as $item) {
                $itemStmt->execute([
                    $orderId,
                    $item['product']['id'],
                    $item['product']['name'],
                    $item['product']['price'],
                    $item['quantity'],
                    $item['subtotal']
                ]);

                $updateStockStmt->execute([
                    $item['quantity'],
                    $item['product']['id']
                ]);
            }

            $pdo->commit();

            // Clear session cart
            $_SESSION['cart'] = [];
            unset($_SESSION['coupon']);

            // Redirect to success confirmation
            header("Location: order-success.php?code=" . urlencode($orderCode));
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

$pageTitle = "Secure Checkout - NovaMart";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Secure Checkout</h1>
        <p class="text-xs text-slate-500 mt-1">Complete your shipping and payment information</p>
    </div>

    <!-- Login reminder banner for guests -->
    <?php if (!$isLoggedIn): ?>
        <div class="mb-6 bg-brand-50 border border-brand-200 text-brand-900 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-user-circle text-brand-600 text-2xl"></i>
                <div class="text-xs">
                    <span class="font-bold">Already have a customer account?</span>
                    <p class="text-brand-700">Sign in to auto-fill your shipping address and link this purchase to your profile.</p>
                </div>
            </div>
            <a href="login.php?redirect=checkout.php" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-4 py-2 rounded-xl transition text-center shrink-0">
                Sign In &rarr;
            </a>
        </div>
    <?php else: ?>
        <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-900 rounded-2xl p-4 flex items-center justify-between text-xs">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
                <span>Logged in as <strong><?= htmlspecialchars($currentUser['name']) ?></strong> (<?= htmlspecialchars($currentUser['email']) ?>). Your saved details have been loaded.</span>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-800 text-xs px-4 py-3 rounded-xl flex items-center gap-3">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm"></i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php" class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Left 2 Cols: Customer & Shipping Information -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Contact & Shipping Details Card -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8">
                <h2 class="text-base font-bold text-slate-900 mb-6 flex items-center gap-2 pb-3 border-b border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center text-xs font-bold">1</span>
                    <span>Shipping & Contact Information</span>
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Full Name *</label>
                        <input 
                            type="text" 
                            name="customer_name" 
                            value="<?= htmlspecialchars($customerName) ?>" 
                            placeholder="John Doe" 
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                            required
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Email Address *</label>
                        <input 
                            type="email" 
                            name="customer_email" 
                            value="<?= htmlspecialchars($customerEmail) ?>" 
                            placeholder="john@example.com" 
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                            required
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Phone Number *</label>
                        <input 
                            type="tel" 
                            name="customer_phone" 
                            value="<?= htmlspecialchars($customerPhone) ?>" 
                            placeholder="+1 (555) 000-0000" 
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                            required
                        >
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Complete Delivery Address *</label>
                        <textarea 
                            name="shipping_address" 
                            rows="3" 
                            placeholder="Apartment, street address, city, state, zip code..." 
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                            required
                        ><?= htmlspecialchars($shippingAddress) ?></textarea>
                    </div>

                    <!-- Create account during checkout option (if guest) -->
                    <?php if (!$isLoggedIn): ?>
                        <div class="sm:col-span-2 pt-2 border-t border-slate-100">
                            <label class="flex items-center gap-2 cursor-pointer mb-2">
                                <input type="checkbox" name="create_account" id="createAccountCheck" value="1" class="rounded text-brand-600 focus:ring-brand-500" onchange="togglePasswordField()">
                                <span class="text-xs font-bold text-slate-800">Create a customer account with this email for tracking</span>
                            </label>
                            <div id="passwordFieldContainer" class="hidden mt-2">
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Create Account Password *</label>
                                <input 
                                    type="password" 
                                    name="account_password" 
                                    placeholder="Choose password (min 6 characters)" 
                                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                                >
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Payment Method Card -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8">
                <h2 class="text-base font-bold text-slate-900 mb-6 flex items-center gap-2 pb-3 border-b border-slate-100">
                    <span class="w-6 h-6 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center text-xs font-bold">2</span>
                    <span>Payment Method</span>
                </h2>

                <div class="space-y-3">
                    <label class="flex items-center gap-4 p-4 border border-slate-200 rounded-2xl cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/40">
                        <input type="radio" name="payment_method" value="Cash on Delivery" checked class="text-brand-600 focus:ring-brand-500">
                        <div class="flex-1 flex items-center justify-between">
                            <div>
                                <span class="block text-sm font-bold text-slate-900">Cash on Delivery (COD)</span>
                                <span class="text-xs text-slate-500">Pay in cash upon arrival at your doorstep</span>
                            </div>
                            <i class="fa-solid fa-hand-holding-dollar text-slate-400 text-lg"></i>
                        </div>
                    </label>

                    <label class="flex items-center gap-4 p-4 border border-slate-200 rounded-2xl cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/40">
                        <input type="radio" name="payment_method" value="Credit / Debit Card" class="text-brand-600 focus:ring-brand-500">
                        <div class="flex-1 flex items-center justify-between">
                            <div>
                                <span class="block text-sm font-bold text-slate-900">Credit / Debit Card</span>
                                <span class="text-xs text-slate-500">Fast & simulated test payment gateway</span>
                            </div>
                            <div class="flex gap-1.5 text-slate-400 text-lg">
                                <i class="fa-brands fa-cc-visa"></i>
                                <i class="fa-brands fa-cc-mastercard"></i>
                            </div>
                        </div>
                    </label>

                    <label class="flex items-center gap-4 p-4 border border-slate-200 rounded-2xl cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/40">
                        <input type="radio" name="payment_method" value="Online UPI / Wallet" class="text-brand-600 focus:ring-brand-500">
                        <div class="flex-1 flex items-center justify-between">
                            <div>
                                <span class="block text-sm font-bold text-slate-900">Online UPI / Digital Wallet</span>
                                <span class="text-xs text-slate-500">Direct instant transfer simulation</span>
                            </div>
                            <i class="fa-solid fa-qrcode text-slate-400 text-lg"></i>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Right 1 Col: Items Review & Place Order Button -->
        <div class="space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
                <h3 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100">
                    Order Summary (<?= count($cartItems) ?> items)
                </h3>

                <!-- Product thumbnails list -->
                <div class="space-y-3 max-h-64 overflow-y-auto pr-1 divide-y divide-slate-100 pb-4 border-b border-slate-100">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="flex items-center gap-3 pt-2">
                            <img 
                                src="<?= htmlspecialchars($item['product']['image']) ?>" 
                                alt="" 
                                class="w-12 h-12 object-cover rounded-xl border border-slate-100 shrink-0"
                            >
                            <div class="flex-1 min-w-0">
                                <h4 class="text-xs font-semibold text-slate-800 truncate"><?= htmlspecialchars($item['product']['name']) ?></h4>
                                <p class="text-[11px] text-slate-400">Qty: <?= $item['quantity'] ?> × <?= formatPrice($item['product']['price']) ?></p>
                            </div>
                            <span class="text-xs font-bold text-slate-900 shrink-0"><?= formatPrice($item['subtotal']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Price summary -->
                <div class="space-y-2 text-xs text-slate-600 py-4 border-b border-slate-100">
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <span class="font-bold text-slate-900"><?= formatPrice($subtotal) ?></span>
                    </div>
                    <?php if ($discount > 0): ?>
                        <div class="flex justify-between text-emerald-600 font-semibold">
                            <span>Discount (<?= htmlspecialchars($_SESSION['coupon']['code'] ?? '') ?>)</span>
                            <span>-<?= formatPrice($discount) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="flex justify-between">
                        <span>Shipping</span>
                        <span class="font-bold text-slate-900">
                            <?= $shipping == 0 ? '<span class="text-emerald-600 font-bold uppercase text-[10px]">FREE</span>' : formatPrice($shipping) ?>
                        </span>
                    </div>
                </div>

                <div class="flex justify-between items-baseline pt-4 pb-6">
                    <span class="text-sm font-bold text-slate-900">Total to Pay</span>
                    <span class="text-2xl font-extrabold text-brand-600"><?= formatPrice($grandTotal) ?></span>
                </div>

                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-4 px-4 rounded-xl shadow-lg shadow-brand-500/25 transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-lock"></i>
                    <span>Place Order Now</span>
                </button>

                <p class="text-center text-[11px] text-slate-400 mt-4 flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-shield-check text-emerald-500"></i>
                    <span>Safe & Encrypted 256-Bit Checkout</span>
                </p>
            </div>
        </div>
    </form>
</main>

<script>
function togglePasswordField() {
    const check = document.getElementById('createAccountCheck');
    const container = document.getElementById('passwordFieldContainer');
    if (check && container) {
        if (check.checked) {
            container.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
        }
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
