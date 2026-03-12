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
    $id = $_POST['id'] ?? 0;
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $year = trim($_POST['year'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $user_id = $_POST['user_id'] ?? '';
    $engine_volume = trim($_POST['engine_volume'] ?? '');
    $power = trim($_POST['power'] ?? '');
    $transmission = trim($_POST['transmission'] ?? '');
    $mileage = trim($_POST['mileage'] ?? '');
    $current_photo = $_POST['current_photo'] ?? '';
    
    if (empty($id) || !is_numeric($id)) {
        die("Неверный идентификатор автомобиля");
    }
    
    if (empty($brand) || empty($model) || empty($year)) {
        die("Заполните обязательные поля");
    }
    
    if (!is_numeric($year) || $year < 1900 || $year > date('Y') + 1) {
        die("Некорректный год");
    }
    
    if (!empty($price) && !is_numeric($price)) {
        die("Цена должна быть числом");
    }
    
    if (!empty($engine_volume) && !is_numeric($engine_volume)) {
        die("Объем двигателя должен быть числом");
    }
    
    if (!empty($power) && !is_numeric($power)) {
        die("Мощность должна быть числом");
    }
    
    if (!empty($mileage) && !is_numeric($mileage)) {
        die("Пробег должен быть числом");
    }
    
    $allowed_transmissions = ['автомат', 'механика', 'робот'];
    if (!empty($transmission) && !in_array($transmission, $allowed_transmissions)) {
        $transmission = null;
    }
    
    try {
        // Получаем текущее фото из базы
        $stmt = $pdo->prepare("SELECT photo_url FROM cars WHERE id = ?");
        $stmt->execute([$id]);
        $current_car = $stmt->fetch();
        $photo_url = $current_car['photo_url'] ?? null;
        
        // Обработка загруженного фото
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/cars/';
            
            // Создаем директорию если её нет
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array(strtolower($file_extension), $allowed_extensions)) {
                // Удаляем старое фото если есть
                if ($photo_url && file_exists($photo_url)) {
                    unlink($photo_url);
                }
                
                // Генерируем уникальное имя файла
                $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                    $photo_url = $upload_path;
                }
            }
        }
        
        // Получаем имя владельца для отображения
        $owner_name = null;
        if (!empty($user_id)) {
            $owner_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $owner_stmt->execute([$user_id]);
            $owner = $owner_stmt->fetch();
            $owner_name = $owner ? $owner['name'] : null;
        }
        
        // Обновленный SQL-запрос с photo_url
        $sql = "UPDATE cars SET brand = :brand, model = :model, year = :year, 
                color = :color, price = :price, user_id = :user_id,
                engine_volume = :engine_volume, power = :power, 
                transmission = :transmission, mileage = :mileage,
                photo_url = :photo_url
                WHERE id = :id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':brand' => $brand,
            ':model' => $model,
            ':year' => $year,
            ':color' => $color ?: null,
            ':price' => !empty($price) ? $price : null,
            ':user_id' => !empty($user_id) ? $user_id : null,
            ':id' => $id,
            ':engine_volume' => !empty($engine_volume) ? $engine_volume : null,
            ':power' => !empty($power) ? $power : null,
            ':transmission' => !empty($transmission) ? $transmission : null,
            ':mileage' => !empty($mileage) ? $mileage : null,
            ':photo_url' => $photo_url
        ]);
        
        ?>
        <!DOCTYPE html>
        <html lang="ru">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Автомобиль обновлен - AutoUP</title>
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
                    font-family: 'Roboto', 'Arial', 'Calibri', 'Trebuchet MS', 'sans-serif';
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
                    content: '';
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
                .update-container {
                    max-width: 800px;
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
                    content: '';
                    display: block;
                    width: 100px;
                    height: 2px;
                    background-color: #43688c;
                    margin: 15px auto;
                }
                
                .success-card {
                    background: white;
                    border-radius: 5px;
                    padding: 40px;
                    box-shadow: 3px 5px 50px rgba(67, 104, 140, 0.2);
                    margin-bottom: 30px;
                    text-align: center;
                }
                
                .success-icon {
                    font-size: 64px;
                    color: #28a745;
                    margin-bottom: 20px;
                }
                
                .success-message {
                    font-size: 1.5rem;
                    color: #28a745;
                    margin-bottom: 30px;
                    font-weight: 600;
                }
                
                .car-details {
                    background: #f8f9fa;
                    border-radius: 5px;
                    padding: 30px;
                    margin: 30px 0;
                    text-align: left;
                    border-left: 4px solid #43688c;
                }
                
                .detail-row {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 15px;
                    padding-bottom: 15px;
                    border-bottom: 1px solid #e8e8e8;
                }
                
                .detail-label {
                    color: #666;
                    font-weight: 500;
                    font-size: 1.1rem;
                }
                
                .detail-value {
                    color: #2c3e50;
                    font-weight: 600;
                    font-size: 1.1rem;
                }
                
                .car-title {
                    font-size: 1.6rem;
                    color: #2c3e50;
                    margin-bottom: 20px;
                    font-weight: 600;
                    text-align: center;
                }
                
                .owner-badge {
                    display: inline-block;
                    padding: 4px 12px;
                    background: #43688c;
                    color: white;
                    border-radius: 3px;
                    font-size: 0.9rem;
                }
                
                .photo-preview {
                    margin: 20px 0;
                    text-align: center;
                }
                
                .photo-preview img {
                    max-width: 300px;
                    max-height: 200px;
                    border-radius: 10px;
                    border: 3px solid #43688c;
                    padding: 5px;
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
                
                .btn-success {
                    background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
                    color: white;
                }
                
                .btn-success:hover {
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
                    
                    .update-container {
                        margin-top: 20px;
                        padding: 0 15px 30px;
                    }
                    
                    .success-card {
                        padding: 30px 20px;
                    }
                    
                    .detail-row {
                        flex-direction: column;
                        gap: 5px;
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
                    
                    .success-message {
                        font-size: 1.2rem;
                    }
                    
                    .car-title {
                        font-size: 1.3rem;
                    }
                }
            </style>
        </head>
        <body>
            <!-- Навигация -->
            <header>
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
                        <li><a href="search_user.html">Поиск</a></li>
                        <?php if ($user_data): ?>
                            <li><a href="auth.php?action=logout">Выйти</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </header>
            
            <main class="update-container">
                <h1 class="page-title">Результат обновления</h1>
                
                <div class="success-card">
                    <div class="success-icon">✅</div>
                    <div class="success-message">Запись успешно обновлена!</div>
                    
                    <?php if (!empty($photo_url) && file_exists($photo_url)): ?>
                    <div class="photo-preview">
                        <img src="<?php echo htmlspecialchars($photo_url); ?>" alt="Фото автомобиля">
                    </div>
                    <?php endif; ?>
                    
                    <div class="car-details">
                        <div class="car-title"><?php echo htmlspecialchars($brand . ' ' . $model); ?></div>
                        
                        <div class="detail-row">
                            <span class="detail-label">ID автомобиля:</span>
                            <span class="detail-value"><?php echo $id; ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Марка:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($brand); ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Модель:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($model); ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Год выпуска:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($year); ?></span>
                        </div>
                        
                        <?php if (!empty($color)): ?>
                        <div class="detail-row">
                            <span class="detail-label">Цвет:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($color); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($price)): ?>
                        <div class="detail-row">
                            <span class="detail-label">Цена:</span>
                            <span class="detail-value"><?php echo number_format($price, 0, ',', ' '); ?> ₽</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($engine_volume)): ?>
                        <div class="detail-row">
                            <span class="detail-label">Объем двигателя:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($engine_volume); ?> л</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($power)): ?>
                        <div class="detail-row">
                            <span class="detail-label">Мощность:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($power); ?> л.с.</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($transmission)): ?>
                        <div class="detail-row">
                            <span class="detail-label">Коробка передач:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($transmission); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($mileage)): ?>
                        <div class="detail-row">
                            <span class="detail-label">Пробег:</span>
                            <span class="detail-value"><?php echo number_format($mileage, 0, ',', ' '); ?> км</span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="detail-row">
                            <span class="detail-label">Владелец:</span>
                            <span class="detail-value">
                                <?php if (!empty($owner_name)): ?>
                                    <span class="owner-badge">👤 <?php echo htmlspecialchars($owner_name); ?></span>
                                <?php else: ?>
                                    <span style="color: #7f8c8d;">— Не указан —</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Фото:</span>
                            <span class="detail-value">
                                <?php if (!empty($photo_url) && file_exists($photo_url)): ?>
                                    <span style="color: #28a745;">✅ Загружено</span>
                                <?php else: ?>
                                    <span style="color: #7f8c8d;">— Нет фото —</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <a href="edit_car.php?id=<?php echo $id; ?>" class="btn btn-primary">
                            <span>✏️</span> Редактировать снова
                        </a>
                        <a href="all_cars.php" class="btn btn-success">
                            <span>🚗</span> Все автомобили
                        </a>
                        <a href="select_change_car.php" class="btn btn-secondary">
                            <span>📋</span> Выбор записей
                        </a>
                        <a href="add_car.php" class="btn btn-secondary">
                            <span>➕</span> Добавить автомобиль
                        </a>
                    </div>
                </div>
                
                <div style="display: flex; gap: 15px; justify-content: center; margin-top: 20px; flex-wrap: wrap;">
                    <a href="select_change.php" style="color: #43688c; text-decoration: none; font-weight: 500;">
                        👥 Редактировать пользователей
                    </a>
                    <span style="color: #ccc;">|</span>
                    <a href="Kabinet.php" style="color: #43688c; text-decoration: none; font-weight: 500;">
                        🏠 Личный кабинет
                    </a>
                </div>
            </main>
            
            <!-- Футер -->
            <footer class="footer">
                <div class="container">
                    <h3>г. Москва, ул. Автозаводская, д. 15</h3>
                    <h3>Тел.: +7 (495) 123-45-67</h3>
                    <h3>Email: info@autoup.ru</h3>
                </div>
            </footer>
            
            <script>
                function toggleMenu() {
                    var menu = document.getElementById('menu');
                    menu.classList.toggle('active');
                }
            </script>
        </body>
        </html>
        <?php
        
    } catch (PDOException $e) {
        die("Ошибка базы данных: " . $e->getMessage());
    }
} else {
    die("Неверный метод запроса");
}
?>