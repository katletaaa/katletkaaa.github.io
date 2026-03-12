<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header('Location: Kabinet.php?message=Доступ запрещен. Только для администраторов.&type=error');
    exit;
}


if (isset($_GET['delete_car'])) {
    $car_id = intval($_GET['delete_car']);
    
    try {
        $deleteStmt = $pdo->prepare("DELETE FROM cars WHERE id = ?");
        $deleteStmt->execute([$car_id]);
        
        header('Location: all_cars.php?message=Автомобиль успешно удален&type=success');
        exit;
    } catch (PDOException $e) {
        header('Location: all_cars.php?message=Ошибка при удалении автомобиля: ' . $e->getMessage() . '&type=error');
        exit;
    }
}


$user_data = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
}

try {
    echo '<!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Все автомобили - AutoUP</title>
        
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
            
            /* Контейнер для автомобилей */
            .cars-container {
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
            
            .cars-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
                gap: 25px;
                margin-top: 20px;
            }
            
            .car-card {
                background: white;
                border-radius: 15px;
                padding: 25px;
                transition: all 0.3s ease;
                border: 2px solid transparent;
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            }
            
            .car-card:hover {
                transform: translateY(-5px);
                border-color: #43688c;
                box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            }
            
            .car-header {
                margin-bottom: 15px;
                padding-bottom: 15px;
                border-bottom: 2px solid #e8e8e8;
            }
            
            .car-title {
                font-size: 22px;
                color: #2c3e50;
                margin-bottom: 5px;
                font-weight: 600;
            }
            
            .car-year {
                color: #7f8c8d;
                font-size: 16px;
            }
            
            .car-info {
                margin-bottom: 20px;
            }
            
            .info-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 8px;
                padding: 8px 0;
                border-bottom: 1px solid #eee;
            }
            
            .info-label {
                color: #666;
                font-weight: 500;
            }
            
            .info-value {
                color: #2c3e50;
                font-weight: 600;
                text-align: right;
            }
            
            .car-owner {
                background: #f8f9fa;
                padding: 12px;
                border-radius: 8px;
                margin-top: 15px;
                font-size: 14px;
            }
            
            .owner-label {
                color: #666;
                font-weight: 500;
            }
            
            .owner-name {
                color: #43688c;
                font-weight: 600;
            }
            
            .car-actions {
                display: flex;
                gap: 10px;
                margin-top: 20px;
                padding-top: 15px;
                border-top: 1px solid #e8e8e8;
            }
            
            .btn-small {
                padding: 8px 15px;
                border-radius: 6px;
                font-size: 14px;
                font-weight: 600;
                text-decoration: none;
                cursor: pointer;
                transition: all 0.3s;
                border: none;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 5px;
                flex: 1;
            }
            
            .btn-edit {
                background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            color: white;
            }
            
            .btn-edit:hover {
                background: #2980b9;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
            }
            
            .btn-delete {
                background: #e74c3c;
                color: white;
            }
            
            .btn-delete:hover {
                background: #c0392b;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
            }
            
            .message {
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
                font-weight: 500;
                text-align: center;
                animation: slideDown 0.3s ease-out;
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
            
            .message.info {
                background: #d1ecf1;
                color: #0c5460;
                border: 1px solid #bee5eb;
            }
            
            /* Кнопки действий сверху */
            .top-action-buttons {
                display: flex;
                gap: 15px;
                margin: 20px 0 30px 0;
                justify-content: center;
                flex-wrap: wrap;
            }
            
            /* Кнопки действий снизу */
            .bottom-action-buttons {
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
                background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
                color: white;
            }
            
            .btn-secondary:hover {
                background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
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
            
            .links-row {
                text-align: center;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #e8e8e8;
            }
            
            .links-row a {
                color: #43688c;
                text-decoration: none;
                font-weight: 500;
                margin: 0 10px;
            }
            
            .links-row a:hover {
                text-decoration: underline;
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
                
                .cars-container {
                    padding: 0 15px;
                }
                
                .cars-grid {
                    grid-template-columns: 1fr;
                }
                
                .car-actions {
                    flex-direction: column;
                }
                
                .top-action-buttons,
                .bottom-action-buttons {
                    flex-direction: column;
                    align-items: center;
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
    
    echo '<main class="cars-container">
            <h1 class="page-title">Все автомобили в системе</h1>';
    
    // Сообщения
    if (isset($_GET['message'])) {
        $message = htmlspecialchars($_GET['message']);
        $type = $_GET['type'] ?? 'info';
        echo '<div class="message ' . $type . '">' . $message . '</div>';
    }
    
    $sql = "SELECT c.*, u.name as owner_name, u.email as owner_email 
            FROM cars c 
            LEFT JOIN users u ON c.user_id = u.id 
            ORDER BY c.brand, c.model";
    $stmt = $pdo->query($sql);
    $cars = $stmt->fetchAll();
    
    echo '<p style="text-align: center; font-size: 18px; margin-bottom: 20px; color: #43688c;">
            Всего автомобилей: <strong>' . count($cars) . '</strong>
          </p>';
    
    // Кнопки действий сверху
    echo '<div class="top-action-buttons">
            <a href="add_car.php" class="btn btn-primary">➕ Добавить автомобиль</a>
            <a href="Kabinet.php" class="btn btn-secondary">🏠 Личный кабинет</a>
            <a href="../search_user.html" class="btn btn-blue">🔍 Поиск</a>
            <a href="all_users.php" class="btn btn-dark-blue">👥 Все пользователи</a>
          </div>
          
          <div class="links-row">
            <a href="select_change.php">Редактировать пользователей</a> | 
            <a href="select_change_car.php">Редактировать автомобили</a>
          </div>';
    
    if(count($cars) > 0) {
        echo '<div class="cars-grid">';
        
        foreach($cars as $car) {
            echo '<div class="car-card">
                    <div class="car-header">
                        <div class="car-title">' . htmlspecialchars($car['brand'] . ' ' . $car['model']) . '</div>
                        <div class="car-year">Год выпуска: ' . $car['year'] . '</div>
                    </div>
                    
                    <div class="car-info">
                        <div class="info-row">
                            <span class="info-label">Цена:</span>
                            <span class="info-value">' . number_format($car['price'], 0, ',', ' ') . ' ₽</span>
                        </div>
                        
                        <div class="info-row">
                            <span class="info-label">Цвет:</span>
                            <span class="info-value">' . htmlspecialchars($car['color'] ?? '—') . '</span>
                        </div>';
            
            if (!empty($car['engine_volume'])) {
                echo '<div class="info-row">
                        <span class="info-label">Объем двигателя:</span>
                        <span class="info-value">' . htmlspecialchars($car['engine_volume']) . ' л</span>
                      </div>';
            }
            
            if (!empty($car['power'])) {
                echo '<div class="info-row">
                        <span class="info-label">Мощность:</span>
                        <span class="info-value">' . htmlspecialchars($car['power']) . ' л.с.</span>
                      </div>';
            }
            
            if (!empty($car['transmission'])) {
                echo '<div class="info-row">
                        <span class="info-label">Коробка передач:</span>
                        <span class="info-value">' . htmlspecialchars($car['transmission']) . '</span>
                      </div>';
            }
            
            if (!empty($car['mileage'])) {
                echo '<div class="info-row">
                        <span class="info-label">Пробег:</span>
                        <span class="info-value">' . number_format($car['mileage'], 0, ',', ' ') . ' км</span>
                      </div>';
            }
            
            echo '</div>';
            
            if (!empty($car['owner_name'])) {
                echo '<div class="car-owner">
                        <span class="owner-label">Владелец: </span>
                        <span class="owner-name">' . htmlspecialchars($car['owner_name']) . '</span>
                        <div style="font-size: 12px; color: #999; margin-top: 5px;">' . htmlspecialchars($car['owner_email'] ?? '') . '</div>
                      </div>';
            } else {
                echo '<div class="car-owner">
                        <span class="owner-label">Владелец: </span>
                        <span class="owner-name">Не указан</span>
                      </div>';
            }
            
            echo '<div class="car-actions">
                    <a href="edit_car.php?id=' . $car['id'] . '" class="btn-small btn-edit">✏️ Редактировать</a>
                    <a href="all_cars.php?delete_car=' . $car['id'] . '" 
                       class="btn-small btn-delete" 
                       onclick="return confirm(\'Вы уверены, что хотите удалить автомобиль ' . htmlspecialchars($car['brand'] . ' ' . $car['model']) . '?\')">🗑️ Удалить</a>
                  </div>
                </div>';
        }
        
        echo '</div>';
    } else {
        echo '<div class="message info">
                <p>В системе нет автомобилей</p>
              </div>';
    }
    
    echo '<div class="bottom-action-buttons">
            <a href="add_car.php" class="btn btn-light-blue">➕ Добавить еще автомобиль</a>
            <a href="all_users.php" class="btn btn-secondary">👥 К списку пользователей</a>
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
    
} catch(PDOException $e) {
    echo '<div class="message error">Ошибка базы данных: ' . $e->getMessage() . '</div>';
}
?>