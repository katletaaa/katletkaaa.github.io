<?php



define('DB_HOST', 'localhost');
define('DB_PORT', '8889'); 
define('DB_NAME', 'autoup_db');
define('DB_USER', 'root');
define('DB_PASS', 'root');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    

    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'");
    $result = $stmt->fetch();
    
    if (!$result) {

        $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user'");
        

        $adminCheck = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
        $adminCount = $adminCheck->fetch()['count'];
        
        if ($adminCount == 0) {
            $firstUser = $pdo->query("SELECT id FROM users ORDER BY id ASC LIMIT 1");
            if ($firstUser->rowCount() > 0) {
                $userId = $firstUser->fetch()['id'];
                $pdo->exec("UPDATE users SET role = 'admin' WHERE id = $userId");
            }
        }
    }
    
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}


function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
}

function requireAdmin() {
    if (!isAdmin()) {
        header("Location: Kabinet.php?message=Доступ только для администраторов&type=error");
        exit();
    }
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: Kabinet.php");
        exit();
    }
}


function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}


function formatPrice($price) {
    if ($price == 0) return '0 ₽';
    return number_format($price, 0, ',', ' ') . ' ₽';
}
?>