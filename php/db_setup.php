<?php
require_once 'config.php';

$sql_users = "CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$sql_cars = "CREATE TABLE IF NOT EXISTS cars (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT NOT NULL,
    color VARCHAR(30),
    engine_volume DECIMAL(3,1),
    power INT,
    transmission ENUM('автомат', 'механика', 'робот') DEFAULT 'автомат',
    mileage INT,
    price DECIMAL(12,2),
    photo_url VARCHAR(500),
    added_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_brand (brand),
    INDEX idx_year (year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

try {
    // Создаем таблицу пользователей
    $pdo->exec($sql_users);
    $users_created = true;
    
    // Создаем таблицу автомобилей
    $pdo->exec($sql_cars);
    $cars_created = true;
    
    echo "<h2>✅ Таблицы успешно созданы!</h2>";
    echo "<p>Таблица 'users' создана: " . ($users_created ? 'ДА' : 'НЕТ') . "</p>";
    echo "<p>Таблица 'cars' создана: " . ($cars_created ? 'ДА' : 'НЕТ') . "</p>";
    echo "<p>Теперь вы можете удалить этот файл или переименовать его.</p>";
    echo "<p><a href='Kabinet.php'>Перейти в личный кабинет</a></p>";
    
} catch (PDOException $e) {
    echo "<h2>❌ Ошибка при создании таблиц:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    
    // Попробуем создать таблицы по отдельности
    echo "<h3>Попытка создать таблицы по отдельности:</h3>";
    
    try {
        $pdo->exec($sql_users);
        echo "<p>✅ Таблица 'users' создана</p>";
    } catch (PDOException $e2) {
        echo "<p>❌ Ошибка при создании 'users': " . $e2->getMessage() . "</p>";
    }
    
    try {
        $pdo->exec($sql_cars);
        echo "<p>✅ Таблица 'cars' создана</p>";
    } catch (PDOException $e2) {
        echo "<p>❌ Ошибка при создании 'cars': " . $e2->getMessage() . "</p>";
    }
}
?>