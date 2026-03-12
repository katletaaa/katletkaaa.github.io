<?php
// simple_test.php - простой тест подключения к БД
require_once 'config.php';

echo "<h1>Простой тест базы данных</h1>";

try {
    // 1. Проверяем подключение
    echo "<p style='color: green;'>✓ Подключение к БД успешно</p>";
    
    // 2. Показываем все таблицы
    echo "<h2>Таблицы в базе данных:</h2>";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($tables)) {
        echo "<p>Таблиц нет</p>";
    } else {
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>$table</li>";
        }
        echo "</ul>";
    }
    
    // 3. Проверяем таблицу users
    if (in_array('users', $tables)) {
        echo "<h2>Данные из таблицы users:</h2>";
        
        // Считаем записи
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $count = $stmt->fetch();
        echo "<p>Записей в таблице: <strong>{$count['count']}</strong></p>";
        
        if ($count['count'] > 0) {
            // Показываем первые 5 записей
            $stmt = $pdo->query("SELECT * FROM users LIMIT 5");
            $users = $stmt->fetchAll();
            
            echo "<table border='1' cellpadding='5'>
                    <tr><th>ID</th><th>Имя</th><th>Email</th></tr>";
            
            foreach ($users as $user) {
                echo "<tr>
                        <td>{$user['id']}</td>
                        <td>{$user['name']}</td>
                        <td>{$user['email']}</td>
                      </tr>";
            }
            echo "</table>";
        } else {
            echo "<p>Таблица пуста</p>";
        }
    } else {
        echo "<p style='color: orange;'>Таблица 'users' не найдена</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Ошибка: " . $e->getMessage() . "</p>";
}

echo "<p><a href='search_users.html'>К поиску</a> | 
          <a href='all_users.php'>К списку пользователей</a></p>";
?>