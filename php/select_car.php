<?php

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header('Location: Kabinet.php?message=Доступ запрещен. Только для администраторов.&type=error');
    exit;
}


$user_data = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    

    if (empty($brand) && empty($model)) {
        die("Пожалуйста, заполните хотя бы одно поле для поиска (марка или модель)");
    }
    
    try {

        if (!empty($brand) && !empty($model)) {

            $sql = "SELECT c.*, u.name as owner_name 
                    FROM cars c 
                    LEFT JOIN users u ON c.user_id = u.id 
                    WHERE c.brand LIKE :brand AND c.model LIKE :model 
                    ORDER BY c.brand, c.model";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':brand' => "%$brand%",
                ':model' => "%$model%"
            ]);
        } elseif (!empty($brand)) {

            $sql = "SELECT c.*, u.name as owner_name 
                    FROM cars c 
                    LEFT JOIN users u ON c.user_id = u.id 
                    WHERE c.brand LIKE :brand 
                    ORDER BY c.brand, c.model";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':brand' => "%$brand%"]);
        } else {

            $sql = "SELECT c.*, u.name as owner_name 
                    FROM cars c 
                    LEFT JOIN users u ON c.user_id = u.id 
                    WHERE c.model LIKE :model 
                    ORDER BY c.brand, c.model";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':model' => "%$model%"]);
        }
        
        $cars = $stmt->fetchAll();
        
        echo '<!DOCTYPE html>
        <html lang="ru">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Результаты поиска автомобилей - AutoUP</title>
            <link rel="stylesheet" href="css/search_styles.css">
            <style>
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                
                html, body {
                    height: 100%;
                    margin: 0;
                    padding: 0;
                }
                
                body {
                    font-family: Arial, sans-serif;
                    background-color: #f3f3f3;
                    color: #333;
                    overflow-x: hidden;
                    display: flex;
                    flex-direction: column;
                    min-height: 100vh;
                }
                
                /* Навигация как на главной */
                .navbar {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    padding: 15px 5%;
                    background-color: #43688c;
                    font-family: \'Roboto\', \'Arial\', \'Calibri\', \'Trebuchet MS\', \'sans-serif\';
                    width: 100%;
                    position: fixed;
                    top: 0;
                    left: 0;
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
                
                .hamburger {
                    display: none;
                    flex-direction: column;
                    cursor: pointer;
                }
                
                .hamburger span {
                    width: 25px;
                    height: 3px;
                    background: white;
                    margin: 3px 0;
                    transition: 0.3s;
                }
                
                /* Контейнер для результатов */
                .results-container {
                    max-width: 1200px;
                    margin: 100px auto 0;
                    padding: 0 20px 40px;
                    flex: 1 0 auto;
                    width: 100%;
                }
                
                .page-title {
                    text-align: center;
                    font-size: 2.2rem;
                    color: #43688c;
                    margin-bottom: 30px;
                    position: relative;
                }
                
                .page-title::after {
                    content: \'\';
                    display: block;
                    width: 100px;
                    height: 2px;
                    background-color: #43688c;
                    margin: 15px auto;
                }
                
                .results-stats {
                    text-align: center;
                    font-size: 1.2rem;
                    color: #43688c;
                    margin-bottom: 30px;
                    padding: 15px;
                    background: white;
                    border-radius: 5px;
                    box-shadow: 3px 5px 50px rgba(67, 104, 140, 0.2);
                }
                
                .cars-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
                    gap: 25px;
                    margin-top: 20px;
                }
                
                .car-card {
                    background: white;
                    border-radius: 5px;
                    padding: 25px;
                    transition: all 0.3s ease;
                    border: 2px solid transparent;
                    box-shadow: 3px 5px 20px rgba(67, 104, 140, 0.15);
                }
                
                .car-card:hover {
                    transform: translateY(-5px);
                    border-color: #43688c;
                    box-shadow: 3px 5px 30px rgba(67, 104, 140, 0.3);
                }
                
                .car-header {
                    margin-bottom: 15px;
                    padding-bottom: 15px;
                    border-bottom: 2px solid #e8e8e8;
                }
                
                .car-title {
                    font-size: 1.4rem;
                    color: #2c3e50;
                    margin-bottom: 5px;
                    font-weight: 600;
                }
                
                .car-year {
                    color: #7f8c8d;
                    font-size: 1rem;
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
                    border-radius: 5px;
                    margin-top: 15px;
                    font-size: 0.95rem;
                    border-left: 4px solid #43688c;
                }
                
                .owner-label {
                    color: #666;
                    font-weight: 500;
                }
                
                .owner-name {
                    color: #43688c;
                    font-weight: 600;
                }
                
                .action-buttons {
                    display: flex;
                    gap: 15px;
                    margin-top: 30px;
                    justify-content: center;
                    flex-wrap: wrap;
                }
                
                .btn {
                    padding: 12px 25px;
                    border-radius: 5px;
                    font-size: 1rem;
                    font-weight: 600;
                    text-decoration: none;
                    cursor: pointer;
                    transition: all 0.3s ease;
                    border: none;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    gap: 8px;
                    box-shadow: 0 4px 15px rgba(67, 104, 140, 0.3);
                }
                
                .btn-primary {
                    background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
                    color: white;
                }
                
                .btn-primary:hover {
                    transform: translateY(-3px);
                    box-shadow: 0 6px 20px rgba(67, 104, 140, 0.4);
                    background: linear-gradient(135deg, #2a4460 0%, #004085 100%);
                }
                
                .btn-secondary {
                    background: white;
                    color: #43688c;
                    border: 2px solid #43688c;
                    box-shadow: none;
                }
                
                .btn-secondary:hover {
                    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
                    transform: translateY(-2px);
                    box-shadow: 0 5px 15px rgba(67, 104, 140, 0.2);
                }
                
                .empty-state {
                    text-align: center;
                    padding: 60px 20px;
                    background: white;
                    border-radius: 5px;
                    box-shadow: 3px 5px 50px rgba(67, 104, 140, 0.2);
                    margin-top: 30px;
                }
                
                .empty-state-icon {
                    font-size: 64px;
                    color: #ddd;
                    margin-bottom: 20px;
                }
                
                .empty-state h3 {
                    font-size: 24px;
                    color: #95a5a6;
                    margin-bottom: 10px;
                }
                
                .empty-state p {
                    font-size: 16px;
                    margin-bottom: 30px;
                    color: #7f8c8d;
                }
                
                /* Футер */
                .footer {
                    background-color: #43688c;
                    color: white;
                    padding: 30px 0;
                    margin-top: 0;
                    width: 100%;
                    flex-shrink: 0;
                    position: relative;
                    bottom: 0;
                    left: 0;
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
                
                @media screen and (max-width: 768px) {
                    .navbar {
                        flex-direction: column;
                        padding: 15px;
                        position: relative;
                    }
                    
                    .hamburger {
                        display: flex;
                        position: absolute;
                        right: 20px;
                        top: 25px;
                    }
                    
                    .menu {
                        display: none;
                        flex-direction: column;
                        gap: 15px;
                        margin: 15px 0;
                        width: 100%;
                    }
                    
                    .menu.active {
                        display: flex;
                    }
                    
                    .logo {
                        width: 100%;
                        justify-content: flex-start;
                    }
                    
                    .results-container {
                        margin-top: 20px;
                        padding: 0 15px 30px;
                    }
                    
                    .cars-grid {
                        grid-template-columns: 1fr;
                    }
                    
                    .action-buttons {
                        flex-direction: column;
                    }
                    
                    .btn {
                        width: 100%;
                        text-align: center;
                    }
                    
                    .footer {
                        padding: 20px 0;
                    }
                    
                    .footer .container {
                        flex-direction: column;
                        text-align: center;
                        gap: 15px;
                    }
                }
                
                @media screen and (max-width: 480px) {
                    .page-title {
                        font-size: 1.8rem;
                    }
                    
                    .logo {
                        font-size: 1.3rem;
                    }
                    
                    .logo img {
                        height: 30px;
                        width: 30px;
                    }
                    
                    .car-card {
                        padding: 20px 15px;
                    }
                    
                    .car-title {
                        font-size: 1.2rem;
                    }
                }
            </style>
        </head>
        <body>';
        
        // Навигация
        echo '<header>
                <nav class="navbar">
                    <div class="hamburger" onclick="toggleMenu()">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <strong class="logo">
                        <img class="img" src="../image_for_site/logo_not_fon.png" alt="AutoUP Logo">
                        <a href="../Syte.html">AutoUP</a>
                    </strong>
                    <ul class="menu" id="menu">
                        <li><a href="../Syte.html">Главная</a></li>
                        <li><a href="../Katalog.html">Каталог</a></li>
                        <li><a href="../Korzina.html">Корзина</a></li>
                        <li><a href="../Onas.html">О нас</a></li>
                        <li><a href="Kabinet.php">Личный кабинет</a></li>
                        <li><a href="search_user.html">Поиск</a></li>';
        if ($user_data) {
            echo '<li><a href="auth.php?action=logout">Выйти</a></li>';
        }
        echo '      </ul>
                </nav>
            </header>';
        
        echo '<main class="results-container">
                <h1 class="page-title">Результаты поиска автомобилей</h1>';
        
        if (count($cars) > 0) {
            echo '<div class="results-stats">
                    Найдено автомобилей: <strong>' . count($cars) . '</strong>
                  </div>';
            
            echo '<div class="cars-grid">';
            foreach ($cars as $car) {
                echo '<div class="car-card">
                        <div class="car-header">
                            <div class="car-title">' . htmlspecialchars($car['brand'] . ' ' . $car['model']) . '</div>
                            <div class="car-year">Год выпуска: ' . $car['year'] . '</div>
                        </div>
                        
                        <div class="car-info">';
                
                if (!empty($car['price'])) {
                    echo '<div class="info-row">
                            <span class="info-label">Цена:</span>
                            <span class="info-value">' . number_format($car['price'], 0, ',', ' ') . ' ₽</span>
                          </div>';
                }
                
                if (!empty($car['color'])) {
                    echo '<div class="info-row">
                            <span class="info-label">Цвет:</span>
                            <span class="info-value">' . htmlspecialchars($car['color']) . '</span>
                          </div>';
                }
                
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
                            <span class="owner-label">Владелец:</span>
                            <span class="owner-name"> ' . htmlspecialchars($car['owner_name']) . '</span>
                          </div>';
                }
                
                echo '</div>';
            }
            echo '</div>';
            
            echo '<div class="action-buttons">
                    <a href="edit_car.php?id=' . $car['id'] . '" class="btn btn-primary">✏️ Редактировать</a>
                    <a href="all_cars.php" class="btn btn-secondary">🚗 Все автомобили</a>
                    <a href="add_car.php" class="btn btn-secondary">➕ Добавить автомобиль</a>
                  </div>';
        } else {
            echo '<div class="empty-state">
                    <div class="empty-state-icon">🚗</div>
                    <h3>Автомобили не найдены</h3>
                    <p>По вашему запросу автомобили не найдены.</p>
                    <a href="search_user.html" class="btn btn-primary">🔍 Новый поиск</a>
                    <a href="add_car.php" class="btn btn-secondary" style="margin-left: 10px;">➕ Добавить автомобиль</a>
                  </div>';
        }
        
        echo '  <div style="text-align: center; margin-top: 30px;">
                    <a href="search_user.html" style="color: #43688c; text-decoration: none; font-weight: 500;">← Вернуться к поиску</a>
                </div>
            </main>';
        
        // Футер
        echo '<footer class="footer">
                <div class="container">
                    <h3>г. Москва, ул. Автозаводская, д. 15</h3>
                    <h3>Тел.: +7 (495) 123-45-67</h3>
                    <h3>Email: info@autoup.ru</h3>
                </div>
              </footer>
              
              <script>
                function toggleMenu() {
                    var menu = document.getElementById(\'menu\');
                    menu.classList.toggle(\'active\');
                }
              </script>
            </body>
            </html>';
        
    } catch (PDOException $e) {
        die("Ошибка базы данных: " . $e->getMessage());
    }
} else {
    die("Неверный метод запроса");
}
?>