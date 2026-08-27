<?php
// admin/admin_header.php
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . " - Admin" : "Admin Panel - NovaMart" ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            800: '#3730a3',
                            900: '#312e81',
                        }
                    }
                }
            }
        }
    </script>
    <!-- FontAwesome 6 CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col md:flex-row">

    <!-- Admin Sidebar -->
    <aside class="w-full md:w-64 bg-slate-900 text-slate-300 shrink-0 flex flex-col justify-between">
        <div>
            <!-- Brand -->
            <div class="h-16 px-6 flex items-center gap-3 border-b border-slate-800">
                <span class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center text-white text-sm font-bold shadow-md shadow-indigo-500/20">
                    <i class="fa-solid fa-store"></i>
                </span>
                <div>
                    <h1 class="text-white font-extrabold text-base tracking-tight leading-none">NovaMart</h1>
                    <span class="text-[10px] text-indigo-400 font-semibold tracking-wider uppercase">Management Hub</span>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="p-4 space-y-1.5 text-xs font-semibold">
                <a href="index.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $currentPage === 'index.php' ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-400' ?>">
                    <i class="fa-solid fa-chart-pie w-4 text-center"></i>
                    <span>Dashboard</span>
                </a>
                <a href="products.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= ($currentPage === 'products.php' || $currentPage === 'product-form.php') ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-400' ?>">
                    <i class="fa-solid fa-boxes-stacked w-4 text-center"></i>
                    <span>Product Catalog</span>
                </a>
                <a href="orders.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $currentPage === 'orders.php' ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-400' ?>">
                    <i class="fa-solid fa-receipt w-4 text-center"></i>
                    <span>Customer Orders</span>
                </a>
                <a href="users.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $currentPage === 'users.php' ? 'bg-indigo-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-400' ?>">
                    <i class="fa-solid fa-users w-4 text-center"></i>
                    <span>Registered Customers</span>
                </a>
                <div class="pt-4 mt-4 border-t border-slate-800">
                    <a href="../index.php" target="_blank" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition">
                        <i class="fa-solid fa-arrow-up-right-from-square w-4 text-center"></i>
                        <span>Live Storefront</span>
                    </a>
                </div>
            </nav>
        </div>

        <!-- Admin Profile Footer in Sidebar -->
        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center text-indigo-400 font-bold text-xs shrink-0">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div class="truncate">
                        <p class="text-xs font-bold text-white truncate"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></p>
                        <p class="text-[10px] text-slate-400 truncate">@<?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?></p>
                    </div>
                </div>
                <a href="logout.php" class="text-slate-400 hover:text-rose-400 text-xs p-1.5 hover:bg-slate-800 rounded-lg transition" title="Logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col overflow-y-auto">
        <!-- Top App Bar -->
        <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between shrink-0">
            <h2 class="text-lg font-bold text-slate-800">
                <?= isset($pageHeading) ? htmlspecialchars($pageHeading) : 'Overview' ?>
            </h2>
            <div class="flex items-center gap-3">
                <a href="product-form.php" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl shadow-sm transition flex items-center gap-1.5">
                    <i class="fa-solid fa-plus"></i>
                    <span>Add Product</span>
                </a>
            </div>
        </header>

        <!-- Page body content wrapper -->
        <main class="p-6 flex-1">
