<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: Kabinet.php');
    exit;
}

// Получаем все автомобили пользователя
$stmt = $pdo->prepare("SELECT * FROM cars WHERE user_id = ? ORDER BY added_date DESC");
$stmt->execute([$_SESSION['user_id']]);
$cars = $stmt->fetchAll();

// Удаление автомобиля
if (isset($_GET['delete'])) {
    $car_id = $_GET['delete'];
    
    $stmt = $pdo->prepare("SELECT photo_url FROM cars WHERE id = ? AND user_id = ?");
    $stmt->execute([$car_id, $_SESSION['user_id']]);
    $car = $stmt->fetch();
    
    if ($car && !empty($car['photo_url']) && file_exists($car['photo_url'])) {
        unlink($car['photo_url']);
    }
    
    $stmt = $pdo->prepare("DELETE FROM cars WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$car_id, $_SESSION['user_id']])) {
        header("Location: my_cars.php?message=Автомобиль удален&type=success");
        exit();
    }
}

// Статистика
$total_value = 0;
$avg_year = 0;
$auto_count = 0;
$newest_year = 0;

if (!empty($cars)) {
    foreach ($cars as $car) {
        $total_value += $car['price'] ?? 0;
        $avg_year += $car['year'];
        if ($car['transmission'] == 'автомат') $auto_count++;
        if ($car['year'] > $newest_year) $newest_year = $car['year'];
    }
    $avg_year = round($avg_year / count($cars));
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Моя коллекция - AutoUP</title>
    <link rel="stylesheet" href="../css/Style_my_cars.css">
</head>
<body>

<header>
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
            <li><a href="Kabinet.php">Личный кабинет</a></li>
            <li><a href="my_cars.php" class="active">Мои автомобили</a></li>
            <li><a href="add_car.php">Добавить авто</a></li>
        </ul>
    </nav>
</header>

<main class="account-container">
    <h1 class="page-title">Моя коллекция автомобилей</h1>
    
    <?php if (isset($_GET['message'])): ?>
        <div class="message <?php echo $_GET['type'] ?? 'success'; ?>">
            <?php echo htmlspecialchars($_GET['message']); ?>
        </div>
    <?php endif; ?>
    
    <!-- СЛАЙДЕР -->
    <?php
    $hasPhotos = false;
    foreach ($cars as $car) {
        if (!empty($car['photo_url']) && file_exists($car['photo_url'])) {
            $hasPhotos = true;
            break;
        }
    }
    
    if ($hasPhotos || empty($cars)): 
    ?>
    
        
        <div class="slider-container">
            <div class="slider">
                <?php
                if ($hasPhotos):
                    foreach ($cars as $car):
                        if (!empty($car['photo_url']) && file_exists($car['photo_url'])):
                ?>
                    <div class="slide">
                        <img src="<?php echo htmlspecialchars($car['photo_url']); ?>" 
                             alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>"
                             onclick="openModal('<?php echo htmlspecialchars($car['photo_url']); ?>', '<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>')">
                        <div class="slide-caption">
                            <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'] . ' (' . $car['year'] . ')'); ?>
                        </div>
                    </div>
                <?php
                        endif;
                    endforeach;
                else:
                    for ($i = 1; $i <= 3; $i++):
                ?>
                    <div class="slide">
                        <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center;">
                            <div style="text-align: center; color: white;">
                                <div style="font-size: 80px; margin-bottom: 20px;">🚗</div>
                                <h2>Добавьте первый автомобиль</h2>
                                <p style="margin-top: 10px;">с фотографией</p>
                            </div>
                        </div>
                        <div class="slide-caption">
                            Добро пожаловать в коллекцию!
                        </div>
                    </div>
                <?php
                    endfor;
                endif;
                ?>
            </div>
            
            <button class="prev-button" type="button" aria-label="Предыдущий слайд">&lt;</button>
            <button class="next-button" type="button" aria-label="Следующий слайд">&gt;</button>
        </div>
    
    <?php endif; ?>
    
    <div class="cars-container">
        <div class="page-header">
            <h2>Все автомобили (<?php echo count($cars); ?>)</h2>
            <a href="add_car.php" class="add-btn">
                <span>+</span> Добавить автомобиль
            </a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-number"><?php echo count($cars); ?></div>
                <div class="stat-label">Всего авто</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo number_format($total_value, 0, ',', ' '); ?> ₽</div>
                <div class="stat-label">Общая стоимость</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $avg_year ?: '—'; ?></div>
                <div class="stat-label">Средний год</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $auto_count; ?></div>
                <div class="stat-label">С автоматом</div>
            </div>
        </div>
        
        <?php if (empty($cars)): ?>
            <div class="empty-state">
                <div class="empty-icon">🚗</div>
                <h3>Ваша коллекция пуста</h3>
                <p>Добавьте свой первый автомобиль в коллекцию!</p>
                <a href="add_car.php" class="add-btn">
                    <span>+</span> Добавить первый автомобиль
                </a>
            </div>
        <?php else: ?>
            
            <!-- СЕТКА АВТОМОБИЛЕЙ -->
            <div class="cars-grid">
                <?php foreach ($cars as $car): ?>
                    <div class="car-card">
                        <div class="car-photo" onclick="openModal('<?php echo !empty($car['photo_url']) && file_exists($car['photo_url']) ? htmlspecialchars($car['photo_url']) : ''; ?>', '<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>')">
                            <?php if (!empty($car['photo_url']) && file_exists($car['photo_url'])): ?>
                                <img src="<?php echo htmlspecialchars($car['photo_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>"
                                     loading="lazy">
                                <div class="photo-badge">
                                    <span>📸</span> Фото
                                </div>
                            <?php else: ?>
                                <div class="car-photo-placeholder">
                                    <div class="icon">🚗</div>
                                    <span>Нет фото</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="car-header">
                            <h3 class="car-title"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></h3>
                        </div>
                        
                        <div class="car-details">
                            <div class="car-spec">
                                <span class="spec-label">Год выпуска</span>
                                <span class="spec-value"><?php echo $car['year']; ?></span>
                            </div>
                            
                            <?php if (!empty($car['color'])): ?>
                            <div class="car-spec">
                                <span class="spec-label">Цвет</span>
                                <span class="spec-value"><?php echo htmlspecialchars($car['color']); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($car['engine_volume'])): ?>
                            <div class="car-spec">
                                <span class="spec-label">Двигатель</span>
                                <span class="spec-value"><?php echo $car['engine_volume']; ?> л</span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($car['power'])): ?>
                            <div class="car-spec">
                                <span class="spec-label">Мощность</span>
                                <span class="spec-value"><?php echo $car['power']; ?> л.с.</span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="car-spec">
                                <span class="spec-label">Коробка</span>
                                <span class="spec-value"><?php echo htmlspecialchars($car['transmission']); ?></span>
                            </div>
                            
                            <?php if (!empty($car['mileage'])): ?>
                            <div class="car-spec">
                                <span class="spec-label">Пробег</span>
                                <span class="spec-value"><?php echo number_format($car['mileage'], 0, ',', ' '); ?> км</span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($car['price'])): ?>
                            <div class="car-price">
                                <?php echo number_format($car['price'], 0, ',', ' '); ?> ₽
                            </div>
                            <?php endif; ?>
                            
                            <div class="car-actions">
                                <a href="edit_car.php?id=<?php echo $car['id']; ?>" class="action-btn edit-btn">
                                    ✏️ Редактировать
                                </a>
                                <button class="action-btn delete-btn" onclick="confirmDelete(<?php echo $car['id']; ?>)">
                                    🗑️ Удалить
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Модальное окно для просмотра фото -->
<div id="photoModal" class="modal" onclick="closeModal()">
    <span class="close" onclick="closeModal()">&times;</span>
    <div class="modal-content" onclick="event.stopPropagation()">
        <img id="modalImage" src="" alt="">
    </div>
</div>

<footer class="footer">
    <div class="container">
        <h3>г. Москва, ул. Автозаводская, д. 15</h3>
        <h3>Тел.: +7 (495) 123-45-67</h3>
        <h3>Email: info@autoup.ru</h3>
    </div>
</footer>

<!-- ИСПРАВЛЕННАЯ ССЫЛКА НА JS ФАЙЛ -->
<script src="../js/my_cars.js"></script>

</body>
</html>