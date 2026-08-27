<?php
// includes/footer.php
?>
<footer class="bg-slate-900 text-slate-400 mt-auto pt-12 pb-8 border-t border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Trust Badges -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 pb-10 border-b border-slate-800 text-center md:text-left">
            <div class="flex items-center gap-3 justify-center md:justify-start">
                <div class="w-10 h-10 rounded-full bg-slate-800 text-brand-400 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-truck-fast text-lg"></i>
                </div>
                <div>
                    <h4 class="text-white font-semibold text-sm">Free Express Shipping</h4>
                    <p class="text-xs text-slate-400">On all orders over ₹499</p>
                </div>
            </div>
            <div class="flex items-center gap-3 justify-center md:justify-start">
                <div class="w-10 h-10 rounded-full bg-slate-800 text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-shield-halved text-lg"></i>
                </div>
                <div>
                    <h4 class="text-white font-semibold text-sm">Secure Payment</h4>
                    <p class="text-xs text-slate-400">100% encrypted & protected</p>
                </div>
            </div>
            <div class="flex items-center gap-3 justify-center md:justify-start">
                <div class="w-10 h-10 rounded-full bg-slate-800 text-amber-400 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-rotate-left text-lg"></i>
                </div>
                <div>
                    <h4 class="text-white font-semibold text-sm">30-Day Easy Return</h4>
                    <p class="text-xs text-slate-400">Hassle-free guarantee</p>
                </div>
            </div>
            <div class="flex items-center gap-3 justify-center md:justify-start">
                <div class="w-10 h-10 rounded-full bg-slate-800 text-indigo-400 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-headset text-lg"></i>
                </div>
                <div>
                    <h4 class="text-white font-semibold text-sm">24/7 Dedicated Support</h4>
                    <p class="text-xs text-slate-400">Ready to assist anytime</p>
                </div>
            </div>
        </div>

        <!-- Links Grid -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 py-10">
            <div>
                <div class="flex items-center gap-2 text-white font-extrabold text-xl mb-3">
                    <span class="w-8 h-8 rounded-lg bg-brand-600 flex items-center justify-center text-white text-sm">
                        <i class="fa-solid fa-bag-shopping"></i>
                    </span>
                    <span>Nova<span class="text-brand-400">Mart</span></span>
                </div>
                <p class="text-xs leading-relaxed text-slate-400 mb-4">
                    Your premier online shopping destination for premium electronics, modern fashion, and home essentials.
                </p>
                <div class="flex gap-3 text-slate-400">
                    <a href="#" class="hover:text-white transition"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#" class="hover:text-white transition"><i class="fa-brands fa-twitter"></i></a>
                    <a href="#" class="hover:text-white transition"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" class="hover:text-white transition"><i class="fa-brands fa-github"></i></a>
                </div>
            </div>

            <div>
                <h5 class="text-white font-semibold text-sm mb-3">Shop Categories</h5>
                <ul class="space-y-2 text-xs">
                    <li><a href="index.php?category=Electronics" class="hover:text-white transition">Electronics</a></li>
                    <li><a href="index.php?category=Fashion" class="hover:text-white transition">Fashion & Apparel</a></li>
                    <li><a href="index.php?category=Home+%26+Kitchen" class="hover:text-white transition">Home & Kitchen</a></li>
                    <li><a href="index.php?category=Sports+%26+Outdoors" class="hover:text-white transition">Sports & Outdoors</a></li>
                </ul>
            </div>

            <div>
                <h5 class="text-white font-semibold text-sm mb-3">Customer Care</h5>
                <ul class="space-y-2 text-xs">
                    <li><a href="track-order.php" class="hover:text-white transition">Track Your Order</a></li>
                    <li><a href="cart.php" class="hover:text-white transition">View Shopping Cart</a></li>
                    <li><a href="#" class="hover:text-white transition">Shipping Policy</a></li>
                    <li><a href="#" class="hover:text-white transition">Terms & Conditions</a></li>
                </ul>
            </div>

            <div>
                <h5 class="text-white font-semibold text-sm mb-3">Store Admin</h5>
                <p class="text-xs text-slate-400 mb-3">Manage inventory, orders, and view sales performance.</p>
                <a href="admin/login.php" class="inline-flex items-center gap-2 bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold px-3 py-2 rounded-lg border border-slate-700 transition">
                    <i class="fa-solid fa-lock text-brand-400"></i>
                    Admin Portal (admin / admin123)
                </a>
            </div>
        </div>

        <!-- Bottom Copyright -->
        <div class="pt-6 border-t border-slate-800 text-center text-xs text-slate-400">
            <p>&copy; <?= date('Y') ?> NovaMart E-Selling Store. All rights reserved. Built with PHP & SQLite.</p>
        </div>
    </div>
</footer>
</body>
</html>
