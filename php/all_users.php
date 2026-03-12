<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header('Location: Kabinet.php?message=Доступ запрещен. Только для администраторов.&type=error');
    exit;
}


if (isset($_GET['delete_user'])) {
    $user_id = intval($_GET['delete_user']);
    

    if ($user_id == $_SESSION['user_id']) {
        header('Location: all_users.php?message=Нельзя удалить самого себя&type=error');
        exit;
    }
    
    try {

        $deleteCarsStmt = $pdo->prepare("DELETE FROM cars WHERE user_id = ?");
        $deleteCarsStmt->execute([$user_id]);
        

        $deleteUserStmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $deleteUserStmt->execute([$user_id]);
        
        header('Location: all_users.php?message=Пользователь и его автомобили успешно удалены&type=success');
        exit;
    } catch (PDOException $e) {
        header('Location: all_users.php?message=Ошибка при удалении пользователя: ' . $e->getMessage() . '&type=error');
        exit;
    }
}


$user_data = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
}

echo '<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Все пользователи - AutoUP</title>
    
    <style>
        /* Основные стили как в Kabinet.php */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            color: #333;
            line-height: 1.6;
            display: flex;
            flex-direction: column;
        }
        
        /* Навигация */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 5%;
            background-color: #43688c;
            font-family: \'Roboto\', \'Arial\', \'Calibri\', \'Trebuchet MS\', \'sans-serif\';
            width: 100%;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .logo {
            display: flex;
            align-items: center;
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .logo img {
            width: 40px;
            height: 40px;
            margin-right: 10px;
        }
        
        .logo a {
            text-decoration: none;
            color: #ffffff;
            transition: color 0.3s;
        }
        
        .logo a:hover {
            color: #004085;
        }
        
        .menu {
            display: flex;
            list-style: none;
            gap: 30px;
            align-items: center;
        }
        
        .menu a {
            text-decoration: none;
            font-size: 1.1rem;
            color: #ffffff;
            transition: color 0.3s;
            padding: 5px 0;
            position: relative;
        }
        
        .menu a:hover {
            color: #004085;
        }
        
        .menu a.active {
            color: #004085;
        }
        
        .menu a.active::after {
            content: \'\';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: #004085;
        }
        
        /* Контейнер для пользователей */
        .users-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
            flex: 1;
        }
        
        .page-title {
            text-align: center;
            font-size: 36px;
            color: #2c3e50;
            margin-bottom: 30px;
            position: relative;
        }
        
        .page-title::after {
            content: \'\';
            display: block;
            width: 100px;
            height: 4px;
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            margin: 15px auto;
            border-radius: 2px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .data-table th {
            background: #43688c;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border: none;
        }
        
        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #e8e8e8;
        }
        
        .data-table tr:hover {
            background: #f8f9fa;
        }
        
        .data-table tr:last-child td {
            border-bottom: none;
        }
        
        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            color: white;
        }
        
        .badge-admin {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }
        
        .badge-user {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
        }
        
        .actions-cell {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .btn-small {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        
        .btn-edit {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            color: white;
        }
        
        .btn-edit:hover {
            background: linear-gradient(135deg, #2980b9 0%, #216795 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
        }
        
        .btn-delete:hover {
            background: linear-gradient(135deg, #c0392b 0%, #a93226 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            text-align: center;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .top-actions {
            display: flex;
            gap: 15px;
            margin: 30px 0;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .bottom-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 25px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(67, 104, 140, 0.3);
        }
        
        .btn-secondary {
            background: white;
            color: #43688c;
            border: 2px solid #43688c;
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 104, 140, 0.2);
        }
        
        .btn-blue {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            color: white;
        }
        
        .btn-blue:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(52, 152, 219, 0.3);
        }
        
        .btn-light-blue {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            color: white;
        }
        
        .btn-light-blue:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(120, 172, 224, 0.3);
        }
        
        .btn-dark-blue {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            color: white;
        }
        
        .btn-dark-blue:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(44, 62, 80, 0.3);
        }
        
        .btn-disabled {
            background: #f8f9fa;
            color: #999;
            border: 2px solid #e8e8e8;
            cursor: not-allowed;
        }
        
        /* Футер */
        .footer {
            background-color: #43688c;
            color: white;
            padding: 40px 0;
            margin-top: auto;
            width: 100%;
        }
        
        .footer .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }
        
        .footer h3 {
            margin-bottom: 10px;
            font-weight: normal;
            font-size: 16px;
        }
        
        /* Анимация для сообщений */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message {
            animation: slideDown 0.3s ease-out;
        }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                padding: 15px;
            }
            
            .menu {
                flex-direction: column;
                gap: 15px;
                margin: 15px 0;
                width: 100%;
            }
            
            .users-container {
                padding: 0 15px;
            }
            
            .data-table {
                display: block;
                overflow-x: auto;
            }
            
            .actions-cell {
                flex-direction: column;
            }
            
            .top-actions,
            .bottom-actions {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn {
                width: 100%;
                text-align: center;
            }
            
            .footer .container {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .logo {
                font-size: 20px;
            }

            .logo img {
                height: 30px;
            }
            
            .page-title {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>';

// Навигация как в Kabinet.php
echo '<header>
        <nav class="navbar">
            <strong class="logo">
                <img class="img" src="../image_for_site/logo_not_fon.png" alt="AutoUP Logo">
                <a href="../Syte.html">AutoUP</a>
            </strong>
            <ul class="menu">
                <li><a href="../Syte.html">Главная</a></li>
                <li><a href="../Katalog.html">Каталог</a></li>
                <li><a href="../Korzina.html">Корзина</a></li>
                <li><a href="../Onas.html">О нас</a></li>
                <li><a href="Kabinet.php">Личный кабинет</a></li>';
if ($user_data) {
    echo '<li><a href="my_cars.php">Мои автомобили</a></li>
          <li><a href="add_car.php">Добавить авто</a></li>
          <li><a href="auth.php?action=logout">Выйти</a></li>';
}
echo '    </ul>
        </nav>
    </header>';

echo '<main class="users-container">
        <h1 class="page-title">Все пользователи системы</h1>';

// Верхние кнопки действий
echo '<div class="top-actions">
        <a href="register.php" class="btn btn-primary">➕ Добавить пользователя</a>
        <a href="Kabinet.php" class="btn btn-light-blue">🏠 Личный кабинет</a>
        <a href="../search_user.html" class="btn btn-blue">🔍 Поиск</a>
        <a href="all_cars.php" class="btn btn-dark-blue">🚗 Все автомобили</a>
      </div>';

// Сообщения
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
    $type = $_GET['type'] ?? 'info';
    echo '<div class="message ' . $type . '">' . $message . '</div>';
}

try {
    // Получаем всех пользователей с дополнительной информацией
    $sql = "SELECT u.*, 
                   (SELECT COUNT(*) FROM cars WHERE user_id = u.id) as car_count,
                   (SELECT COALESCE(SUM(price), 0) FROM cars WHERE user_id = u.id) as total_car_value
            FROM users u 
            ORDER BY u.name";
    $stmt = $pdo->query($sql);
    $users = $stmt->fetchAll();
    
    if(empty($users)) {
        echo '<div class="message info">
                <p>Нет пользователей в базе данных</p>
                <p><a href="register.php" class="btn btn-primary">Зарегистрировать первого пользователя</a></p>
              </div>';
    } else {
        echo '<p style="text-align: center; font-size: 18px; margin-bottom: 20px; color: #43688c;">
                Всего пользователей: <strong>' . count($users) . '</strong>
              </p>';
        
        echo '<table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Имя</th>
                        <th>Email</th>
                        <th>Роль</th>
                        <th>Телефон</th>
                        <th>Автомобилей</th>
                        <th>Стоимость авто</th>
                        <th>Дата регистрации</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach($users as $user) {
            echo '<tr>
                    <td>' . $user['id'] . '</td>
                    <td>' . htmlspecialchars($user['name']) . '</td>
                    <td>' . htmlspecialchars($user['email']) . '</td>
                    <td><span class="badge ' . ($user['role'] == 'admin' ? 'badge-admin' : 'badge-user') . '">' 
                         . ($user['role'] == 'admin' ? 'Администратор' : 'Пользователь') . '</span></td>
                    <td>' . htmlspecialchars($user['phone'] ?? '—') . '</td>
                    <td>' . $user['car_count'] . '</td>
                    <td>' . number_format($user['total_car_value'], 0, ',', ' ') . ' ₽</td>
                    <td>' . date('d.m.Y', strtotime($user['registration_date'])) . '</td>
                    <td class="actions-cell">';
            
            // Кнопка редактирования
            echo '<a href="edit_user.php?id=' . $user['id'] . '" class="btn-small btn-edit">✏️ Редактировать</a>';
            
            // Кнопка удаления (только не самого себя)
            if ($user['id'] != $_SESSION['user_id']) {
                echo '<a href="all_users.php?delete_user=' . $user['id'] . '" 
                         class="btn-small btn-delete" 
                         onclick="return confirm(\'Вы уверены, что хотите удалить пользователя ' . htmlspecialchars($user['name']) . '? Все его автомобили также будут удалены.\')">🗑️ Удалить</a>';
            } else {
                echo '<span class="btn btn-disabled" style="padding: 6px 12px; font-size: 13px;">👤 Текущий пользователь</span>';
            }
            
            echo '</td></tr>';
        }
        
        echo '</tbody></table>';
    }
    
} catch(PDOException $e) {
    echo '<div class="message error">Ошибка базы данных: ' . $e->getMessage() . '</div>';
}

// Нижние кнопки действий
echo '<div class="bottom-actions">
        <a href="select_change.php" class="btn btn-primary">✏️ Редактировать записи</a>
        <a href="select_change_car.php" class="btn btn-blue">🚗 Редактировать автомобили</a>
        <a href="register.php" class="btn btn-light-blue">➕ Добавить пользователя</a>
        <a href="Kabinet.php" class="btn btn-dark-blue">🏠 Личный кабинет</a>
      </div>
      
    </main>';

// Футер как в Kabinet.php
echo '<footer class="footer">
        <div class="container">
            <h3>г. Москва, ул. Автозаводская, д. 15</h3>
            <h3>Тел.: +7 (495) 123-45-67</h3>
            <h3>Email: info@autoup.ru</h3>
        </div>
    </footer>
</body>
</html>';