<?php
// register.php
require_once __DIR__ . '/config/db.php';

$redirect = isset($_GET['redirect']) ? trim($_GET['redirect']) : (isset($_POST['redirect']) ? trim($_POST['redirect']) : 'index.php');

// If already logged in, redirect
if (isUserLoggedIn()) {
    header("Location: " . ($redirect === 'checkout' ? 'checkout.php' : 'profile.php'));
    exit;
}

$error = '';
$name = '';
$email = '';
$phone = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields (Name, Email, Password).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            $error = "An account with this email address already exists. Please log in.";
        } else {
            // Create user
            $passHash = password_hash($password, PASSWORD_DEFAULT);
            $insStmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, address) VALUES (?, ?, ?, ?, ?)");
            $insStmt->execute([$name, $email, $passHash, $phone, $address]);
            $userId = $pdo->lastInsertId();

            // Auto-login newly registered user
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;

            // Redirect appropriately
            if ($redirect === 'checkout' || $redirect === 'checkout.php') {
                header("Location: checkout.php");
            } else {
                header("Location: profile.php?registered=1");
            }
            exit;
        }
    }
}

$pageTitle = "Create Customer Account - NovaMart";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="flex-grow flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-lg w-full">
        
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-brand-600 to-indigo-500 flex items-center justify-center text-white text-2xl mx-auto mb-3 shadow-lg shadow-brand-500/25">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Create your account</h1>
            <p class="text-xs text-slate-500 mt-1">Join NovaMart to track orders, save shipping info, and enjoy fast checkout</p>
        </div>

        <!-- Registration Card -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <?php if (!empty($error)): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-800 text-xs px-4 py-3 rounded-xl mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" class="space-y-4">
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Full Name *</label>
                    <input 
                        type="text" 
                        name="name" 
                        value="<?= htmlspecialchars($name) ?>" 
                        placeholder="John Doe" 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition"
                        required
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Email Address *</label>
                    <input 
                        type="email" 
                        name="email" 
                        value="<?= htmlspecialchars($email) ?>" 
                        placeholder="john@example.com" 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition"
                        required
                    >
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Password *</label>
                        <input 
                            type="password" 
                            name="password" 
                            placeholder="Min. 6 characters" 
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition"
                            required
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Confirm Password *</label>
                        <input 
                            type="password" 
                            name="confirm_password" 
                            placeholder="Repeat password" 
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition"
                            required
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Phone Number (Optional)</label>
                    <input 
                        type="tel" 
                        name="phone" 
                        value="<?= htmlspecialchars($phone) ?>" 
                        placeholder="+1 (555) 000-0000" 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Default Shipping Address (Optional)</label>
                    <textarea 
                        name="address" 
                        rows="2" 
                        placeholder="Street, City, State, ZIP code..." 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition"
                    ><?= htmlspecialchars($address) ?></textarea>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3.5 px-4 rounded-xl shadow-lg shadow-brand-500/25 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-user-check"></i>
                        <span>Register & Continue</span>
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-6 border-t border-slate-100 text-center">
                <p class="text-xs text-slate-500">
                    Already have an account? 
                    <a href="login.php<?= !empty($redirect) ? '?redirect=' . urlencode($redirect) : '' ?>" class="text-brand-600 hover:underline font-bold">
                        Sign In here &rarr;
                    </a>
                </p>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
