<?php
// config/db.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbPath = __DIR__ . '/../database.sqlite';

try {
    $pdo = new PDO("sqlite:" . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Auto-create core tables if they don't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            price REAL NOT NULL,
            original_price REAL,
            category TEXT NOT NULL,
            image TEXT NOT NULL,
            stock INTEGER DEFAULT 10,
            featured INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            phone TEXT,
            address TEXT,
            photo TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            order_code TEXT UNIQUE NOT NULL,
            customer_name TEXT NOT NULL,
            customer_email TEXT NOT NULL,
            customer_phone TEXT NOT NULL,
            shipping_address TEXT NOT NULL,
            payment_method TEXT NOT NULL,
            discount_amount REAL DEFAULT 0,
            total_amount REAL NOT NULL,
            status TEXT DEFAULT 'Pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            product_id INTEGER,
            product_name TEXT NOT NULL,
            price REAL NOT NULL,
            quantity INTEGER NOT NULL,
            subtotal REAL NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            name TEXT NOT NULL
        );
    ");

    // Safe Migration: Add user_id column to orders table if missing
    $colCheck = $pdo->query("PRAGMA table_info(orders)");
    $cols = $colCheck->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('user_id', $cols)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN user_id INTEGER;");
    }

    // Safe Migration: Add photo column to users table if missing
    $userColCheck = $pdo->query("PRAGMA table_info(users)");
    $userCols = $userColCheck->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('photo', $userCols)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN photo TEXT;");
    }

    // Ensure uploads directory exists
    $uploadDir = __DIR__ . '/../uploads/avatars';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Sample Products with Rupee Pricing
    $sampleProducts = [
        [
            'id' => 1,
            'name' => 'Wireless Noise-Canceling Headphones',
            'description' => 'Premium over-ear wireless headphones with active noise cancellation, 30-hour battery life, and crystal-clear sound fidelity.',
            'price' => 2999.00,
            'original_price' => 3999.00,
            'category' => 'Electronics',
            'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=80',
            'stock' => 15,
            'featured' => 1
        ],
        [
            'id' => 2,
            'name' => 'Minimalist Smart Watch Series 7',
            'description' => 'Track your fitness, heart rate, sleep, and receive notifications seamlessly on a vivid AMOLED touch display with water resistance.',
            'price' => 4499.00,
            'original_price' => 5999.00,
            'category' => 'Electronics',
            'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=600&auto=format&fit=crop&q=80',
            'stock' => 20,
            'featured' => 1
        ],
        [
            'id' => 3,
            'name' => 'Vintage Leather Backpack',
            'description' => 'Handcrafted full-grain leather backpack with padded laptop sleeve, multiple compartments, and durable brass zippers.',
            'price' => 1899.00,
            'original_price' => 2499.00,
            'category' => 'Fashion',
            'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=600&auto=format&fit=crop&q=80',
            'stock' => 8,
            'featured' => 1
        ],
        [
            'id' => 4,
            'name' => 'Ergonomic Mechanical Keyboard',
            'description' => 'Custom RGB backlit mechanical keyboard with hot-swappable tactile switches, aluminum frame, and detachable USB-C cable.',
            'price' => 3299.00,
            'original_price' => 4299.00,
            'category' => 'Electronics',
            'image' => 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=600&auto=format&fit=crop&q=80',
            'stock' => 12,
            'featured' => 1
        ],
        [
            'id' => 5,
            'name' => 'Ceramic Pour-Over Coffee Dripper Set',
            'description' => 'Artisan ceramic coffee brewing dripper with glass carafe and measuring scoop for the ultimate morning coffee experience.',
            'price' => 999.00,
            'original_price' => 1299.00,
            'category' => 'Home & Kitchen',
            'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?w=600&auto=format&fit=crop&q=80',
            'stock' => 25,
            'featured' => 0
        ],
        [
            'id' => 6,
            'name' => 'Classic Aviator Sunglasses',
            'description' => 'Timeless UV400 polarized aviator sunglasses with gold stainless steel frame and comfortable silicone nose pads.',
            'price' => 799.00,
            'original_price' => 1199.00,
            'category' => 'Fashion',
            'image' => 'https://images.unsplash.com/photo-1572635196237-14b3f281503f?w=600&auto=format&fit=crop&q=80',
            'stock' => 30,
            'featured' => 0
        ],
        [
            'id' => 7,
            'name' => 'Nordic Desk Lamp with Wireless Charger',
            'description' => 'Modern Scandinavian wooden & matte metal LED desk lamp featuring adjustable brightness levels and built-in 15W Qi fast charging base.',
            'price' => 1499.00,
            'original_price' => 1999.00,
            'category' => 'Home & Kitchen',
            'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?w=600&auto=format&fit=crop&q=80',
            'stock' => 18,
            'featured' => 0
        ],
        [
            'id' => 8,
            'name' => 'Stainless Steel Insulated Water Bottle (750ml)',
            'description' => 'Double-walled vacuum insulated flask keeping drinks ice-cold for 24 hours or piping hot for 12 hours. BPA-free & leak-proof.',
            'price' => 649.00,
            'original_price' => 899.00,
            'category' => 'Sports & Outdoors',
            'image' => 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=600&auto=format&fit=crop&q=80',
            'stock' => 40,
            'featured' => 0
        ]
    ];

    // Check if products exist, otherwise seed sample products
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    if ($stmt->fetchColumn() == 0) {
        $ins = $pdo->prepare("INSERT INTO products (name, description, price, original_price, category, image, stock, featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($sampleProducts as $p) {
            $ins->execute([$p['name'], $p['description'], $p['price'], $p['original_price'], $p['category'], $p['image'], $p['stock'], $p['featured']]);
        }
    }

    // Seed default admin user: admin / admin123
    $stmtAdmin = $pdo->query("SELECT COUNT(*) FROM admins");
    if ($stmtAdmin->fetchColumn() == 0) {
        $passHash = password_hash('admin123', PASSWORD_DEFAULT);
        $insAdmin = $pdo->prepare("INSERT INTO admins (username, password, name) VALUES (?, ?, ?)");
        $insAdmin->execute(['admin', $passHash, 'Store Administrator']);
    }

    // Seed default customer user: john@example.com / user123
    $stmtUser = $pdo->query("SELECT COUNT(*) FROM users");
    if ($stmtUser->fetchColumn() == 0) {
        $userPassHash = password_hash('user123', PASSWORD_DEFAULT);
        $insUser = $pdo->prepare("INSERT INTO users (name, email, password, phone, address, photo) VALUES (?, ?, ?, ?, ?, ?)");
        $insUser->execute([
            'John Doe',
            'john@example.com',
            $userPassHash,
            '+91 98765 43210',
            '42, MG Road, Indiranagar, Bengaluru, Karnataka 560038',
            'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=400&auto=format&fit=crop&q=80'
        ]);
    }

} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}

// User Authentication Helper Functions
function isUserLoggedIn() {
    return isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true && !empty($_SESSION['user_id']);
}

function getCurrentUser($pdo) {
    if (!isUserLoggedIn()) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT id, name, email, phone, address, photo, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Helper function to get cart item count
function getCartCount() {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $total = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $total += (int)$qty;
    }
    return $total;
}

// Helper function to format currency in Indian Rupees (₹)
function formatPrice($amount) {
    return '₹' . number_format((float)$amount, 2);
}
