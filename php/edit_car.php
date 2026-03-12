<?php
session_start();
require_once 'config.php';

requireLogin();

$error = '';
$success = '';

// Функция для улучшения и оптимизации фото (такая же как в add_car.php)
function enhanceImage($source_path, $target_path, $max_width = 1920, $quality = 92) {
    try {
        // Получаем информацию об изображении
        list($width, $height, $type) = getimagesize($source_path);
        
        // Определяем ориентацию и корректируем размеры
        $is_portrait = $height > $width;
        if ($is_portrait) {
            $max_height = 1440;
            if ($height > $max_height) {
                $new_height = $max_height;
                $new_width = floor($width * ($max_height / $height));
            } else {
                $new_width = $width;
                $new_height = $height;
            }
        } else {
            if ($width > $max_width) {
                $new_width = $max_width;
                $new_height = floor($height * ($max_width / $width));
            } else {
                $new_width = $width;
                $new_height = $height;
            }
        }
        
        // Создаем основное изображение
        $image_p = imagecreatetruecolor($new_width, $new_height);
        imagesetinterpolation($image_p, IMG_BILINEAR_FIXED);
        
        // Загружаем исходное изображение
        switch ($type) {
            case IMAGETYPE_JPEG:
                $image = imagecreatefromjpeg($source_path);
                // Обработка ориентации
                if (function_exists('exif_read_data')) {
                    $exif = exif_read_data($source_path);
                    if (!empty($exif['Orientation'])) {
                        switch ($exif['Orientation']) {
                            case 3: $image = imagerotate($image, 180, 0); break;
                            case 6: 
                                $image = imagerotate($image, -90, 0);
                                $temp = $new_width;
                                $new_width = $new_height;
                                $new_height = $temp;
                                $image_p = imagecreatetruecolor($new_width, $new_height);
                                break;
                            case 8: 
                                $image = imagerotate($image, 90, 0);
                                $temp = $new_width;
                                $new_width = $new_height;
                                $new_height = $temp;
                                $image_p = imagecreatetruecolor($new_width, $new_height);
                                break;
                        }
                    }
                }
                break;
            case IMAGETYPE_PNG:
                $image = imagecreatefrompng($source_path);
                imagealphablending($image_p, false);
                imagesavealpha($image_p, true);
                $transparent = imagecolorallocatealpha($image_p, 255, 255, 255, 127);
                imagefilledrectangle($image_p, 0, 0, $new_width, $new_height, $transparent);
                break;
            case IMAGETYPE_GIF:
                $image = imagecreatefromgif($source_path);
                break;
            case IMAGETYPE_WEBP:
                $image = imagecreatefromwebp($source_path);
                break;
            default:
                return false;
        }
        
        // Ресайз
        imagecopyresampled($image_p, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        
        // Применяем улучшения
        if (function_exists('imagefilter')) {
            // Легкое размытие для смягчения шумов
            for ($i = 0; $i < 1; $i++) {
                imagefilter($image_p, IMG_FILTER_GAUSSIAN_BLUR);
            }
            
            // Затем немного повышаем резкость
            if (function_exists('imageconvolution')) {
                $sharpness = array(
                    array(0, -0.3, 0),
                    array(-0.3, 2.2, -0.3),
                    array(0, -0.3, 0)
                );
                imageconvolution($image_p, $sharpness, 1, 0);
            }
            
            // Улучшение цвета
            imagefilter($image_p, IMG_FILTER_CONTRAST, -3);
            imagefilter($image_p, IMG_FILTER_BRIGHTNESS, 1);
        }
        
        // Сохраняем
        switch ($type) {
            case IMAGETYPE_JPEG:
                imageinterlace($image_p, true);
                imagejpeg($image_p, $target_path, $quality);
                break;
            case IMAGETYPE_PNG:
                imagepng($image_p, $target_path, 8);
                break;
            case IMAGETYPE_GIF:
                imagegif($image_p, $target_path);
                break;
            case IMAGETYPE_WEBP:
                imagewebp($image_p, $target_path, $quality);
                break;
        }
        
        imagedestroy($image);
        imagedestroy($image_p);
        
        return true;
    } catch (Exception $e) {
        error_log('Image enhancement error: ' . $e->getMessage());
        return false;
    }
}

// Проверяем, авторизован ли пользователь
if (!isset($_SESSION['user_id'])) {
    header('Location: Kabinet.php?message=Необходимо авторизоваться&type=error');
    exit;
}

$id = $_GET['id'] ?? 0;

if (empty($id) || !is_numeric($id)) {
    die("Неверный идентификатор автомобиля");
}

// Получаем данные текущего пользователя
$user_data = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
}

// Получаем данные автомобиля
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$id]);
$car = $stmt->fetch();

if (!$car) {
    die("Автомобиль не найден");
}

// ПРОВЕРКА ПРАВ ДОСТУПА:
$is_owner = ($car['user_id'] == $_SESSION['user_id']);
$is_admin = ($user_data && isset($user_data['role']) && $user_data['role'] == 'admin');

if (!$is_owner && !$is_admin) {
    header('Location: my_cars.php?message=У вас нет прав для редактирования этого автомобиля&type=error');
    exit;
}

// Получаем список пользователей (только для администратора)
$users = [];
if ($is_admin) {
    try {
        $user_stmt = $pdo->query("SELECT id, name FROM users ORDER BY name");
        $users = $user_stmt->fetchAll();
    } catch (PDOException $e) {
        // Игнорируем ошибку
    }
}

// Обработка POST запроса (если форма отправлена)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $car_id = $_POST['id'] ?? 0;
    $brand = $_POST['brand'] ?? '';
    $model = $_POST['model'] ?? '';
    $year = $_POST['year'] ?? '';
    $color = $_POST['color'] ?? '';
    $engine = $_POST['engine_volume'] ?? '';
    $power = $_POST['power'] ?? '';
    $transmission = $_POST['transmission'] ?? '';
    $mileage = $_POST['mileage'] ?? '';
    $price = $_POST['price'] ?? '';
    $user_id = $_POST['user_id'] ?? $car['user_id'];
    
    // Обработка загруженного фото
    $photo_url = $car['photo_url']; // По умолчанию оставляем текущее фото
    
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/cars/';
        
        // Создаем директорию если её нет
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array(strtolower($file_extension), $allowed_extensions)) {
            $error = 'Допустимые форматы фото: JPG, JPEG, PNG, GIF, WEBP';
        } else {
            // Загружаем во временный файл
            $temp_file = $upload_dir . 'temp_' . uniqid() . '.' . $file_extension;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $temp_file)) {
                // Генерируем новое имя файла
                $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                // Улучшаем изображение
                if (enhanceImage($temp_file, $upload_path, 1920, 92)) {
                    // Если было старое фото - удаляем его
                    if (!empty($car['photo_url']) && file_exists($car['photo_url'])) {
                        unlink($car['photo_url']);
                    }
                    $photo_url = $upload_path;
                    unlink($temp_file);
                } else {
                    // Если улучшение не удалось, используем оригинал
                    rename($temp_file, $upload_path);
                    $photo_url = $upload_path;
                }
            } else {
                $error = 'Ошибка при загрузке фото';
            }
        }
    }
    
    // Валидация
    if (empty($brand) || empty($model) || empty($year)) {
        $error = 'Пожалуйста, заполните обязательные поля (марка, модель, год)';
    } elseif ($year < 1900 || $year > date('Y') + 1) {
        $error = 'Некорректный год выпуска';
    } else {
        try {
            // Обновляем данные в базе
            $stmt = $pdo->prepare("
                UPDATE cars SET 
                    brand = ?, model = ?, year = ?, color = ?, 
                    engine_volume = ?, power = ?, transmission = ?, 
                    mileage = ?, price = ?, photo_url = ?, user_id = ?
                WHERE id = ?
            ");
            
            $success = $stmt->execute([
                $brand,
                $model,
                $year,
                $color ?: null,
                $engine ?: null,
                $power ?: null,
                $transmission ?: null,
                $mileage ?: null,
                $price ?: null,
                $photo_url,
                $user_id,
                $car_id
            ]);
            
            if ($success) {
                // Перенаправляем с сообщением об успехе
                $redirect_page = $is_admin ? 'all_cars.php' : 'my_cars.php';
                header("Location: $redirect_page?message=Автомобиль успешно обновлен&type=success");
                exit;
            } else {
                $error = 'Ошибка при обновлении автомобиля';
            }
        } catch (PDOException $e) {
            $error = 'Ошибка базы данных: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование автомобиля - AutoUP</title>
    <style>
        <?php 
        if (file_exists('css/search_styles.css')) {
            echo file_get_contents('css/search_styles.css');
        }
        ?>
    </style>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
            font-family: 'Roboto', 'Arial', 'Calibri', 'Trebuchet MS', 'sans-serif';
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
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: #004085;
        }
        
        /* Сообщения */
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        /* Контейнер для редактирования */
        .edit-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
            flex: 1;
        }
        
        .edit-form {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
        }
        
        .form-title {
            font-size: 28px;
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #34495e;
            font-size: 16px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 15px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
            background: #f8f9fa;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #43688c;
            background: white;
            box-shadow: 0 0 0 3px rgba(67, 104, 140, 0.1);
        }
        
        /* Стили для загрузки фото */
        .photo-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 25px;
            margin: 30px 0;
            border: 2px solid #e8e8e8;
        }
        
        .photo-section h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 20px;
        }
        
        .current-photo {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 25px;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: opacity 0.3s;
        }
        
        .current-photo img {
            max-width: 300px;
            max-height: 200px;
            border-radius: 10px;
            border: 3px solid #43688c;
            margin-bottom: 15px;
            transition: filter 0.3s;
        }
        
        .current-photo img:hover {
            filter: blur(2px);
            cursor: pointer;
        }
        
        .photo-upload {
            border: 2px dashed #43688c;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }
        
        .photo-upload:hover {
            background: #e9ecef;
            border-color: #004085;
        }
        
        .photo-upload i {
            font-size: 48px;
            color: #43688c;
            margin-bottom: 10px;
        }
        
        .photo-upload span {
            display: block;
            color: #666;
            margin-bottom: 5px;
        }
        
        .photo-upload small {
            color: #999;
            font-size: 12px;
        }
        
        .file-input {
            display: none;
        }
        
        .photo-preview {
            display: none;
            margin-top: 20px;
            text-align: center;
        }
        
        .photo-preview img {
            max-width: 300px;
            max-height: 200px;
            border-radius: 10px;
            border: 3px solid #43688c;
            padding: 5px;
            transition: filter 0.3s;
        }
        
        .photo-preview img:hover {
            filter: blur(2px);
        }
        
        .photo-remove {
            margin-top: 10px;
            color: #e74c3c;
            cursor: pointer;
            font-size: 14px;
            display: inline-block;
            padding: 5px 10px;
            border-radius: 5px;
            background: #fff3cd;
        }
        
        .photo-remove:hover {
            background: #ffeaa7;
            text-decoration: none;
        }
        
        .photo-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 15px;
        }
        
        .btn-small {
            padding: 8px 15px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            color: white;
        }
        
        .btn-warning:hover {
            background: linear-gradient(135deg, #2a4460 0%, #004085 100%);
            color: white;
            transform: translateY(-2px);
        }
        
        .btn-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            color: white;
        }
        
        .btn-info:hover {
            background: linear-gradient(135deg, #138496 0%, #0e6675 100%);
            transform: translateY(-2px);
        }
        
        .file-info {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .form-actions {
            display: flex;
            gap: 20px;
            margin-top: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 15px 30px;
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
            gap: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            color: white;
        }
        
        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .btn-primary:hover:not(:disabled) {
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
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }
        
        .delete-section {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            border-radius: 10px;
            padding: 25px;
            margin-top: 40px;
            text-align: center;
        }
        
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
            
            .edit-form {
                padding: 30px 20px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn {
                width: 100%;
                text-align: center;
            }
            
            .current-photo img {
                max-width: 100%;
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
        }
    </style>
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
            <?php if ($user_data): ?>
                <li><a href="my_cars.php">Мои автомобили</a></li>
                <li><a href="add_car.php">Добавить авто</a></li>
                <li><a href="auth.php?action=logout">Выйти</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<main class="edit-container">
    <div class="edit-form">
        <h2 class="form-title">Редактирование автомобиля</h2>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="message success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="edit_car.php?id=<?php echo $car['id']; ?>" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo $car['id']; ?>">
            <input type="hidden" name="current_photo" value="<?php echo htmlspecialchars($car['photo_url'] ?? ''); ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Марка:</label>
                    <input type="text" name="brand" value="<?php echo htmlspecialchars($car['brand']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Модель:</label>
                    <input type="text" name="model" value="<?php echo htmlspecialchars($car['model']); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Год выпуска:</label>
                    <input type="number" name="year" value="<?php echo htmlspecialchars($car['year']); ?>" 
                           min="1900" max="<?php echo date('Y') + 1; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Цвет:</label>
                    <input type="text" name="color" value="<?php echo htmlspecialchars($car['color'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Цена (₽):</label>
                    <input type="number" name="price" value="<?php echo htmlspecialchars($car['price'] ?? ''); ?>" 
                           min="0" step="1000">
                </div>
                
                <div class="form-group">
                    <label>Пробег (км):</label>
                    <input type="number" name="mileage" value="<?php echo htmlspecialchars($car['mileage'] ?? ''); ?>" 
                           min="0" step="1000">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Объем двигателя (л):</label>
                    <input type="number" name="engine_volume" value="<?php echo htmlspecialchars($car['engine_volume'] ?? ''); ?>" 
                           min="0.5" max="10.0" step="0.1">
                </div>

                <div class="form-group">
                    <label>Мощность (л.с.):</label>
                    <input type="number" name="power" value="<?php echo htmlspecialchars($car['power'] ?? ''); ?>" 
                           min="1" max="2000">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Коробка передач:</label>
                    <select name="transmission">
                        <option value="">-- Выберите --</option>
                        <option value="автомат" <?php echo (isset($car['transmission']) && $car['transmission'] == 'автомат') ? 'selected' : ''; ?>>Автомат</option>
                        <option value="механика" <?php echo (isset($car['transmission']) && $car['transmission'] == 'механика') ? 'selected' : ''; ?>>Механика</option>
                        <option value="робот" <?php echo (isset($car['transmission']) && $car['transmission'] == 'робот') ? 'selected' : ''; ?>>Робот</option>
                        <option value="вариатор" <?php echo (isset($car['transmission']) && $car['transmission'] == 'вариатор') ? 'selected' : ''; ?>>Вариатор</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Владелец:</label>
                    <?php if ($is_admin): ?>
                        <!-- Для администратора - выпадающий список всех пользователей -->
                        <select name="user_id">
                            <option value="">-- Без владельца --</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" 
                                        <?php echo ($car['user_id'] == $user['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <!-- Для обычного пользователя - скрытое поле с его ID -->
                        <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id']; ?>">
                        <div style="padding: 15px; background: #f8f9fa; border-radius: 10px; border: 2px solid #e8e8e8;">
                            <span style="color: #43688c; font-weight: 600;"><?php echo htmlspecialchars($user_data['name'] ?? 'Вы'); ?></span>
                            <span style="color: #666; margin-left: 10px;">(владелец)</span>
                        </div>
                        <small style="color: #666; display: block; margin-top: 5px;">Владельца может менять только администратор</small>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Секция загрузки фото -->
            <div class="photo-section">
                <h3>📸 Фотография автомобиля</h3>
                
                <?php if (!empty($car['photo_url']) && file_exists($car['photo_url'])): ?>
                    <div class="current-photo" id="currentPhoto">
                        <img src="<?php echo htmlspecialchars($car['photo_url']); ?>" alt="Текущее фото" title="Наведите для просмотра эффекта размытия">
                        <p style="color: #28a745; margin-bottom: 10px;">✓ Текущее фото</p>
                        <div class="photo-actions">
                            <label for="photo" class="btn-small btn-warning" style="cursor: pointer;">
                                <span>📸</span> Заменить фото
                            </label>
                            <?php if ($is_admin || $is_owner): ?>
                                <a href="delete_photo.php?car_id=<?php echo $car['id']; ?>&redirect=edit_car.php?id=<?php echo $car['id']; ?>" 
                                   class="btn-small btn-danger"
                                   onclick="return confirm('Вы уверены, что хотите удалить фото?')">
                                    <span>🗑️</span> Удалить фото
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="current-photo" style="background: #f8f9fa; border: 2px dashed #ccc;">
                        <p style="color: #999; margin: 20px;">Фото не загружено</p>
                    </div>
                <?php endif; ?>
                
                <div class="photo-upload" onclick="document.getElementById('photo').click()">
                    <i>📸</i>
                    <span>Нажмите для загрузки нового фото</span>
                    <small>Поддерживаемые форматы: JPG, PNG, GIF, WEBP</small>
                </div>
                
                <input type="file" id="photo" name="photo" accept="image/*" class="file-input" onchange="previewPhoto(this)">
                
                <div id="photoPreview" class="photo-preview">
                    <h4 style="margin-bottom: 10px;">Новое фото:</h4>
                    <img id="previewImage" src="" alt="Превью" title="Наведите для просмотра эффекта размытия">
                    <div class="file-info" id="fileInfo"></div>
                    <div class="photo-remove" onclick="removePhoto()">✕ Отменить выбор</div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <span>💾</span> Сохранить изменения
                </button>
                <a href="<?php echo $is_admin ? 'all_cars.php' : 'my_cars.php'; ?>" class="btn btn-secondary">
                    <span>↩️</span> К списку авто
                </a>
            </div>
        </form>
        
        <?php if ($is_admin || $is_owner): ?>
        <div class="delete-section">
            <h3 style="color: #ffffff; margin-bottom: 15px;">Опасная зона</h3>
            <p style="margin-bottom: 20px; color: #ffffff;">
                Удаление автомобиля является необратимым действием.
            </p>
            <a href="<?php echo $is_admin ? 'all_cars.php?delete_car=' : 'my_cars.php?delete='; ?><?php echo $car['id']; ?>" 
               class="btn btn-danger"
               onclick="return confirm('Вы уверены, что хотите удалить автомобиль <?php echo addslashes(htmlspecialchars($car['brand'] . ' ' . $car['model'])); ?>?')">
                <span>🗑️</span> Удалить автомобиль
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="links-row">
        <a href="add_car.php">➕ Добавить новый автомобиль</a> | 
        <a href="<?php echo $is_admin ? 'select_change_car.php' : 'my_cars.php'; ?>">
            📋 <?php echo $is_admin ? 'Выбор записей для редактирования' : 'Вернуться к моим авто'; ?>
        </a>
    </div>
</main>

<footer class="footer">
    <div class="container">
        <h3>г. Москва, ул. Автозаводская, д. 15</h3>
        <h3>Тел.: +7 (495) 123-45-67</h3>
        <h3>Email: info@autoup.ru</h3>
    </div>
</footer>

<script>
// Предпросмотр фото перед загрузкой
function previewPhoto(input) {
    const preview = document.getElementById('photoPreview');
    const previewImage = document.getElementById('previewImage');
    const currentPhoto = document.getElementById('currentPhoto');
    const fileInfo = document.getElementById('fileInfo');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const fileSize = (file.size / 1024).toFixed(2);
        
        const reader = new FileReader();
        
        reader.onload = function(e) {
            previewImage.src = e.target.result;
            preview.style.display = 'block';
            
            // Показываем информацию о файле
            let sizeText = '';
            if (fileSize > 1024) {
                sizeText = `Размер: ${(fileSize/1024).toFixed(2)} MB (будет применено легкое размытие и оптимизация)`;
            } else {
                sizeText = `Размер: ${fileSize} KB (будет применено легкое размытие и оптимизация)`;
            }
            fileInfo.innerHTML = sizeText;
            
            if (currentPhoto) {
                currentPhoto.style.opacity = '0.5';
            }
        }
        
        reader.readAsDataURL(file);
    }
}

// Отмена выбора нового фото
function removePhoto() {
    const photoInput = document.getElementById('photo');
    const preview = document.getElementById('photoPreview');
    const currentPhoto = document.getElementById('currentPhoto');
    const fileInfo = document.getElementById('fileInfo');
    
    photoInput.value = '';
    preview.style.display = 'none';
    previewImage.src = '';
    if (fileInfo) {
        fileInfo.innerHTML = '';
    }
    if (currentPhoto) {
        currentPhoto.style.opacity = '1';
    }
}

// Блокировка кнопки при отправке формы с фото
document.querySelector('form').addEventListener('submit', function(e) {
    const photoInput = document.getElementById('photo');
    const submitBtn = document.getElementById('submitBtn');
    
    if (photoInput.files.length > 0) {
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '⏳ Применяем улучшения...';
        submitBtn.disabled = true;
        
        // Разблокируем через 30 секунд на случай ошибки
        setTimeout(function() {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 30000);
    }
});

// Показываем превью если было загружено фото (при ошибке отправки)
<?php if (!empty($_FILES['photo']['name'])): ?>
window.addEventListener('DOMContentLoaded', function() {
    const preview = document.getElementById('photoPreview');
    preview.style.display = 'block';
});
<?php endif; ?>
</script>

</body>
</html>