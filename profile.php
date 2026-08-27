<?php
// profile.php
require_once __DIR__ . '/config/db.php';

if (!isUserLoggedIn()) {
    header("Location: login.php");
    exit;
}

$user = getCurrentUser($pdo);
if (!$user) {
    header("Location: logout.php");
    exit;
}

$success = '';
$error = '';

if (isset($_GET['registered'])) {
    $success = "Welcome to NovaMart! Your account has been created successfully.";
}

// Handle Profile Updates & Photo Uploads
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // 1. Update Profile Details & Photo
    if ($_POST['action'] === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $photoPath = $user['photo']; // Keep existing photo by default

        if (empty($name)) {
            $error = "Name cannot be empty.";
        } else {
            // Handle Photo Upload if a file was selected
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['avatar'];
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                $maxSize = 3 * 1024 * 1024; // 3MB

                $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);

                if (!in_array($fileExt, $allowedExtensions) || !in_array($mimeType, $allowedMimeTypes)) {
                    $error = "Invalid image format. Allowed formats: JPG, PNG, WEBP, GIF.";
                } elseif ($file['size'] > $maxSize) {
                    $error = "Image size exceeds maximum limit of 3MB.";
                } else {
                    $uploadDir = __DIR__ . '/uploads/avatars/';
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }

                    $newFileName = 'avatar_' . $user['id'] . '_' . uniqid() . '.' . $fileExt;
                    $targetFilePath = $uploadDir . $newFileName;

                    if (move_uploaded_file($file['tmp_name'], $targetFilePath)) {
                        // Delete previous local photo if exists
                        if (!empty($user['photo']) && !filter_var($user['photo'], FILTER_VALIDATE_URL) && file_exists(__DIR__ . '/' . $user['photo'])) {
                            @unlink(__DIR__ . '/' . $user['photo']);
                        }
                        $photoPath = 'uploads/avatars/' . $newFileName;
                    } else {
                        $error = "Failed to upload image file. Please check folder permissions.";
                    }
                }
            }

            if (empty($error)) {
                $updateStmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, address = ?, photo = ? WHERE id = ?");
                $updateStmt->execute([$name, $phone, $address, $photoPath, $user['id']]);
                
                $_SESSION['user_name'] = $name;
                $_SESSION['user_photo'] = $photoPath;
                $user['name'] = $name;
                $user['phone'] = $phone;
                $user['address'] = $address;
                $user['photo'] = $photoPath;
                $success = "Profile and photo updated successfully!";
            }
        }
    } 
    // 2. Remove Profile Photo
    elseif ($_POST['action'] === 'remove_photo') {
        if (!empty($user['photo']) && !filter_var($user['photo'], FILTER_VALIDATE_URL) && file_exists(__DIR__ . '/' . $user['photo'])) {
            @unlink(__DIR__ . '/' . $user['photo']);
        }
        $updateStmt = $pdo->prepare("UPDATE users SET photo = NULL WHERE id = ?");
        $updateStmt->execute([$user['id']]);
        $_SESSION['user_photo'] = null;
        $user['photo'] = null;
        $success = "Profile photo removed successfully.";
    }
    // 3. Change Password
    elseif ($_POST['action'] === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        $stmtPass = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmtPass->execute([$user['id']]);
        $currentHash = $stmtPass->fetchColumn();

        if (!password_verify($currentPass, $currentHash)) {
            $error = "Current password is incorrect.";
        } elseif (strlen($newPass) < 6) {
            $error = "New password must be at least 6 characters long.";
        } elseif ($newPass !== $confirmPass) {
            $error = "New passwords do not match.";
        } else {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $updatePass = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updatePass->execute([$newHash, $user['id']]);
            $success = "Password changed successfully!";
        }
    }
}

// Count user orders
$orderCountStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$orderCountStmt->execute([$user['id']]);
$userOrdersCount = $orderCountStmt->fetchColumn();

$pageTitle = "My Profile - NovaMart";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="flex-grow max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- User Top Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 mb-8 border-b border-slate-200">
        <div class="flex items-center gap-4">
            <!-- Profile Avatar Thumbnail -->
            <div class="relative group">
                <?php if (!empty($user['photo'])): ?>
                    <img 
                        src="<?= htmlspecialchars($user['photo']) ?>" 
                        alt="<?= htmlspecialchars($user['name']) ?>" 
                        class="w-16 h-16 rounded-2xl object-cover border-2 border-brand-500 shadow-md"
                    >
                <?php else: ?>
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-brand-600 to-indigo-500 text-white flex items-center justify-center text-2xl font-bold shadow-md shadow-brand-500/20">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <h1 class="text-2xl font-extrabold text-slate-900"><?= htmlspecialchars($user['name']) ?></h1>
                <p class="text-xs text-slate-500">Member since <?= date('F Y', strtotime($user['created_at'])) ?> • <?= htmlspecialchars($user['email']) ?></p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="my-orders.php" class="bg-brand-50 hover:bg-brand-100 text-brand-700 text-xs font-bold px-4 py-2.5 rounded-xl border border-brand-200 transition flex items-center gap-2">
                <i class="fa-solid fa-receipt"></i>
                <span>My Orders (<?= $userOrdersCount ?>)</span>
            </a>
            <a href="logout.php" class="bg-slate-100 hover:bg-rose-50 hover:text-rose-600 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl border border-slate-200 transition flex items-center gap-2">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (!empty($success)): ?>
        <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs px-4 py-3 rounded-xl flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-800 text-xs px-4 py-3 rounded-xl flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-base"></i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        
        <!-- Left 2 Cols: Profile & Photo Upload Form -->
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8">
            <h2 class="text-base font-bold text-slate-900 mb-6 pb-3 border-b border-slate-100 flex items-center gap-2">
                <i class="fa-solid fa-user-pen text-brand-600"></i>
                <span>Personal & Shipping Details</span>
            </h2>

            <form method="POST" action="profile.php" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="action" value="update_profile">

                <!-- Profile Photo Upload Section -->
                <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-3">Profile Photo</label>
                    
                    <div class="flex flex-col sm:flex-row items-center gap-5">
                        <!-- Avatar Preview Frame -->
                        <div class="relative shrink-0">
                            <img 
                                id="avatarPreview" 
                                src="<?= !empty($user['photo']) ? htmlspecialchars($user['photo']) : 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200&auto=format&fit=crop&q=80' ?>" 
                                alt="Avatar Preview" 
                                class="w-20 h-20 rounded-2xl object-cover border-2 border-slate-200 shadow-sm bg-white"
                            >
                        </div>

                        <!-- Upload Controls -->
                        <div class="flex-1 space-y-2 text-center sm:text-left">
                            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                                <label class="cursor-pointer bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-4 py-2 rounded-xl transition inline-flex items-center gap-1.5 shadow-sm">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                    <span>Choose New Photo</span>
                                    <input 
                                        type="file" 
                                        name="avatar" 
                                        id="avatarInput" 
                                        accept="image/png, image/jpeg, image/webp, image/gif" 
                                        class="hidden"
                                        onchange="previewImage(event)"
                                    >
                                </label>

                                <?php if (!empty($user['photo'])): ?>
                                    <button 
                                        type="submit" 
                                        name="action" 
                                        value="remove_photo" 
                                        onclick="return confirm('Are you sure you want to remove your profile photo?');"
                                        class="bg-white hover:bg-rose-50 hover:text-rose-600 text-slate-600 font-semibold text-xs px-3 py-2 rounded-xl border border-slate-200 transition"
                                    >
                                        <i class="fa-solid fa-trash-can mr-1"></i> Remove
                                    </button>
                                <?php endif; ?>
                            </div>
                            <p class="text-[11px] text-slate-400">Supported: JPG, PNG, WEBP, GIF (Max size: 3MB)</p>
                        </div>
                    </div>
                </div>

                <!-- Text Fields -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Full Name *</label>
                    <input 
                        type="text" 
                        name="name" 
                        value="<?= htmlspecialchars($user['name']) ?>" 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                        required
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Email Address</label>
                    <input 
                        type="email" 
                        value="<?= htmlspecialchars($user['email']) ?>" 
                        class="w-full bg-slate-100 border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-500 cursor-not-allowed"
                        disabled
                    >
                    <p class="text-[11px] text-slate-400 mt-1">Email address is linked to your account and cannot be modified.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Phone Number</label>
                    <input 
                        type="tel" 
                        name="phone" 
                        value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                        placeholder="+91 98765 43210" 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Default Shipping Address</label>
                    <textarea 
                        name="address" 
                        rows="3" 
                        placeholder="House / Flat No., Street, Landmark, City, State, PIN Code..." 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                    ><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                    <p class="text-[11px] text-slate-400 mt-1">This address will be auto-filled during checkout.</p>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-6 py-3 rounded-xl shadow-md transition flex items-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Save Profile Changes</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right 1 Col: Change Password Card -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8">
            <h2 class="text-base font-bold text-slate-900 mb-6 pb-3 border-b border-slate-100 flex items-center gap-2">
                <i class="fa-solid fa-lock text-brand-600"></i>
                <span>Change Password</span>
            </h2>

            <form method="POST" action="profile.php" class="space-y-4">
                <input type="hidden" name="action" value="change_password">

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Current Password</label>
                    <input 
                        type="password" 
                        name="current_password" 
                        placeholder="••••••••" 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                        required
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">New Password</label>
                    <input 
                        type="password" 
                        name="new_password" 
                        placeholder="Min. 6 characters" 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                        required
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Confirm New Password</label>
                    <input 
                        type="password" 
                        name="confirm_password" 
                        placeholder="Repeat new password" 
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white"
                        required
                    >
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs py-3 px-4 rounded-xl shadow-md transition">
                        Update Password
                    </button>
                </div>
            </form>
        </div>

    </div>
</main>

<script>
function previewImage(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('avatarPreview').src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
