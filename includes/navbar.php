<?php
// includes/navbar.php
$cartCount = getCartCount();
$currentSearch = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';
$currentCategory = isset($_GET['category']) ? $_GET['category'] : '';
$isLoggedIn = isUserLoggedIn();
$userName = $isLoggedIn ? htmlspecialchars($_SESSION['user_name'] ?? 'User') : '';
$userPhoto = $isLoggedIn ? ($_SESSION['user_photo'] ?? null) : null;
?>
<header class="bg-white border-b border-slate-200 sticky top-0 z-40 shadow-sm">
    <!-- Top Announcement Bar -->
    <div class="bg-brand-900 text-slate-200 text-xs py-2 px-4 text-center font-medium">
        <span>✨ Special Offer: Use coupon code <span class="bg-brand-800 text-amber-300 px-2 py-0.5 rounded font-mono font-bold tracking-wider">SAVE10</span> for 10% OFF your order!</span>
    </div>

    <!-- Main Navigation Bar -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 gap-4">
            
            <!-- Logo -->
            <div class="flex items-center gap-2">
                <a href="index.php" class="flex items-center gap-2 text-2xl font-extrabold text-slate-900 tracking-tight hover:opacity-95 transition">
                    <span class="w-10 h-10 rounded-xl bg-gradient-to-tr from-brand-600 to-indigo-500 flex items-center justify-center text-white shadow-md shadow-brand-500/20">
                        <i class="fa-solid fa-bag-shopping text-lg"></i>
                    </span>
                    <span>Nova<span class="text-brand-600">Mart</span></span>
                </a>
            </div>

            <!-- Search Form -->
            <div class="flex-1 max-w-lg hidden sm:block">
                <form action="index.php" method="GET" class="relative">
                    <?php if (!empty($currentCategory)): ?>
                        <input type="hidden" name="category" value="<?= htmlspecialchars($currentCategory) ?>">
                    <?php endif; ?>
                    <input 
                        type="text" 
                        name="search" 
                        value="<?= $currentSearch ?>" 
                        placeholder="Search products, electronics, fashion..." 
                        class="w-full bg-slate-100 border border-slate-200 rounded-full pl-10 pr-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition"
                    >
                    <button type="submit" class="absolute left-3.5 top-2.5 text-slate-400 hover:text-brand-600">
                        <i class="fa-solid fa-magnifying-glass text-sm"></i>
                    </button>
                    <?php if (!empty($currentSearch)): ?>
                        <a href="index.php<?= !empty($currentCategory) ? '?category=' . urlencode($currentCategory) : '' ?>" class="absolute right-3.5 top-2.5 text-slate-400 hover:text-slate-600 text-xs">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Actions Right -->
            <div class="flex items-center gap-3">
                <a href="track-order.php" class="text-slate-600 hover:text-brand-600 font-medium text-sm hidden lg:flex items-center gap-1.5 px-3 py-2 rounded-lg hover:bg-slate-100 transition">
                    <i class="fa-solid fa-truck-fast"></i>
                    <span>Track Order</span>
                </a>

                <!-- Cart Button -->
                <a href="cart.php" class="relative flex items-center gap-2 bg-slate-100 hover:bg-brand-50 hover:text-brand-600 px-3.5 py-2 rounded-xl text-slate-700 font-medium text-sm transition group">
                    <i class="fa-solid fa-cart-shopping text-base group-hover:scale-110 transition-transform"></i>
                    <span class="hidden sm:inline">Cart</span>
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white bg-brand-600 rounded-full shadow-sm">
                        <?= $cartCount ?>
                    </span>
                </a>

                <!-- User Account Section -->
                <?php if ($isLoggedIn): ?>
                    <div class="relative group">
                        <button type="button" class="flex items-center gap-2 bg-brand-50 hover:bg-brand-100 text-brand-700 font-bold text-xs px-2.5 py-1.5 rounded-xl border border-brand-200 transition">
                            <?php if (!empty($userPhoto)): ?>
                                <img src="<?= htmlspecialchars($userPhoto) ?>" alt="" class="w-7 h-7 rounded-lg object-cover border border-brand-300">
                            <?php else: ?>
                                <div class="w-7 h-7 rounded-lg bg-brand-600 text-white flex items-center justify-center text-xs font-bold">
                                    <?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <span class="hidden sm:inline max-w-[100px] truncate"><?= $userName ?></span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-brand-500"></i>
                        </button>
                        <!-- Dropdown Menu -->
                        <div class="absolute right-0 mt-1 w-52 bg-white border border-slate-200 rounded-2xl shadow-xl py-2 hidden group-hover:block transition z-50">
                            <div class="px-4 py-2.5 border-b border-slate-100 flex items-center gap-3">
                                <?php if (!empty($userPhoto)): ?>
                                    <img src="<?= htmlspecialchars($userPhoto) ?>" alt="" class="w-9 h-9 rounded-xl object-cover border border-slate-200 shrink-0">
                                <?php endif; ?>
                                <div class="truncate">
                                    <p class="text-xs font-bold text-slate-900 truncate"><?= $userName ?></p>
                                    <p class="text-[10px] text-slate-400 truncate"><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></p>
                                </div>
                            </div>
                            <a href="my-orders.php" class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-brand-600 transition">
                                <i class="fa-solid fa-receipt text-slate-400 w-4 text-center"></i>
                                <span>My Orders</span>
                            </a>
                            <a href="profile.php" class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-brand-600 transition">
                                <i class="fa-solid fa-user-gear text-slate-400 w-4 text-center"></i>
                                <span>Profile Settings</span>
                            </a>
                            <div class="border-t border-slate-100 my-1"></div>
                            <a href="logout.php" class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                                <span>Sign Out</span>
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="flex items-center gap-2">
                        <a href="login.php" class="text-xs font-bold text-slate-700 hover:text-brand-600 px-3 py-2 rounded-xl hover:bg-slate-100 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-arrow-right-to-bracket text-slate-400"></i>
                            <span>Sign In</span>
                        </a>
                        <a href="register.php" class="text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white px-3.5 py-2 rounded-xl transition hidden sm:inline-flex items-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-user-plus text-[11px]"></i>
                            <span>Register</span>
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Admin Link -->
                <a href="admin/login.php" class="text-slate-400 hover:text-slate-700 text-sm font-medium p-2 rounded-lg hover:bg-slate-100 transition" title="Admin Portal">
                    <i class="fa-solid fa-lock text-xs"></i>
                </a>
            </div>
        </div>

        <!-- Mobile Search Bar -->
        <div class="pb-3 sm:hidden">
            <form action="index.php" method="GET" class="relative">
                <input 
                    type="text" 
                    name="search" 
                    value="<?= $currentSearch ?>" 
                    placeholder="Search products..." 
                    class="w-full bg-slate-100 border border-slate-200 rounded-lg pl-9 pr-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                >
                <button type="submit" class="absolute left-3 top-2.5 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </button>
            </form>
        </div>
    </div>
</header>
