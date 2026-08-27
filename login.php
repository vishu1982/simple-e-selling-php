<?php
// login.php
require_once __DIR__ . '/config/db.php';

$redirect = isset($_GET['redirect']) ? trim($_GET['redirect']) : (isset($_POST['redirect']) ? trim($_POST['redirect']) : 'index.php');

if (isUserLoggedIn()) {
    header("Location: " . ($redirect === 'checkout' ? 'checkout.php' : 'profile.php'));
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_photo'] = $user['photo'] ?? null;

            if ($redirect === 'checkout' || $redirect === 'checkout.php') {
                header("Location: checkout.php");
            } else {
                header("Location: profile.php");
            }
            exit;
        } else {
            $error = "Invalid email or password. Please try again.";
        }
    }
}

$pageTitle = "Customer Login - NovaMart";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="flex-grow flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full">
        
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-brand-600 to-indigo-500 flex items-center justify-center text-white text-2xl mx-auto mb-3 shadow-lg shadow-brand-500/25">
                <i class="fa-solid fa-arrow-right-to-bracket"></i>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Welcome Back</h1>
            <p class="text-xs text-slate-500 mt-1">Sign in to your account to continue shopping & track orders</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <?php if (!empty($error)): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-800 text-xs px-4 py-3 rounded-xl mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="space-y-4">
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Email Address</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-3 text-slate-400"><i class="fa-solid fa-envelope text-xs"></i></span>
                        <input 
                            type="email" 
                            name="email" 
                            value="<?= htmlspecialchars($email) ?>" 
                            placeholder="john@example.com" 
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition"
                            required
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Password</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-3 text-slate-400"><i class="fa-solid fa-lock text-xs"></i></span>
                        <input 
                            type="password" 
                            name="password" 
                            placeholder="••••••••" 
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition"
                            required
                        >
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3.5 px-4 rounded-xl shadow-lg shadow-brand-500/25 transition flex items-center justify-center gap-2">
                        <span>Sign In</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-6 border-t border-slate-100 text-center">
                <p class="text-xs text-slate-500 mb-4">
                    Don't have an account yet? 
                    <a href="register.php<?= !empty($redirect) ? '?redirect=' . urlencode($redirect) : '' ?>" class="text-brand-600 hover:underline font-bold">
                        Create Account &rarr;
                    </a>
                </p>

                <!-- Demo Account Notice -->
                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-left text-xs text-slate-600">
                    <span class="font-bold text-slate-800 block mb-1">💡 Demo Customer Account:</span>
                    <p>Email: <code class="font-mono text-brand-600 font-semibold select-all">john@example.com</code></p>
                    <p>Password: <code class="font-mono text-brand-600 font-semibold select-all">user123</code></p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
