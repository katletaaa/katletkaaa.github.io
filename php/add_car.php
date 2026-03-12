<?php
require_once 'config.php';

requireLogin();

$error = '';
$success = '';

// Улучшенная функция для обработки фото с размытием фона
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
        
        // ПРИМЕНЯЕМ РАЗМЫТИЕ (легкое, для более плавного вида)
        if (function_exists('imagefilter')) {
            // Легкое размытие для смягчения шумов
            for ($i = 0; $i < 1; $i++) { // Один проход легкого размытия
                imagefilter($image_p, IMG_FILTER_GAUSSIAN_BLUR);
            }
            
            // Затем немного повышаем резкость, чтобы компенсировать размытие
            if (function_exists('imageconvolution')) {
                $sharpness = array(
                    array(0, -0.3, 0),
                    array(-0.3, 2.2, -0.3),
                    array(0, -0.3, 0)
                );
                imageconvolution($image_p, $sharpness, 1, 0);
            }
            
            // Улучшение цвета
            imagefilter($image_p, IMG_FILTER_CONTRAST, -3); // Легкий контраст
            imagefilter($image_p, IMG_FILTER_BRIGHTNESS, 1); // Немного яркости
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brand = $_POST['brand'] ?? '';
    $model = $_POST['model'] ?? '';
    $year = $_POST['year'] ?? '';
    $color = $_POST['color'] ?? '';
    $engine = $_POST['engine'] ?? '';
    $power = $_POST['power'] ?? '';
    $transmission = $_POST['transmission'] ?? 'автомат';
    $mileage = $_POST['mileage'] ?? '';
    $price = $_POST['price'] ?? '';
    
    // Обработка загруженного фото
    $photo_url = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/cars/';
        
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array(strtolower($file_extension), $allowed_extensions)) {
            $error = 'Допустимые форматы фото: JPG, JPEG, PNG, GIF, WEBP';
        } else {
            $temp_file = $upload_dir . 'temp_' . uniqid() . '.' . $file_extension;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $temp_file)) {
                $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (enhanceImage($temp_file, $upload_path, 1920, 92)) {
                    $photo_url = $upload_path;
                    unlink($temp_file);
                    error_log("Photo processed with blur: " . $new_filename . " Size: " . round(filesize($upload_path)/1024) . "KB");
                } else {
                    rename($temp_file, $upload_path);
                    $photo_url = $upload_path;
                    error_log("Photo processing failed, using original: " . $new_filename);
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
            $stmt = $pdo->prepare("
                INSERT INTO cars 
                (user_id, brand, model, year, color, engine_volume, power, transmission, mileage, price, photo_url) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $success = $stmt->execute([
                $_SESSION['user_id'],
                $brand,
                $model,
                $year,
                $color ?: null,
                $engine ?: null,
                $power ?: null,
                $transmission,
                $mileage ?: null,
                $price ?: null,
                $photo_url
            ]);
            
            if ($success) {
                $success = 'Автомобиль успешно добавлен в коллекцию' . ($photo_url ? ' с фото!' : '!');
                $_POST = [];
            } else {
                $error = 'Ошибка при добавлении автомобиля';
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
    <title>Добавить автомобиль - AutoUP</title>
    <link rel="stylesheet" href="../css/StyleKab.css">
    <style>
        .add-car-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 40px auto;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-top: 30px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .required::after {
            content: ' *';
            color: #e74c3c;
        }
        
        input, select {
            padding: 12px 15px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #43688c;
        }
        
        .photo-upload {
            border: 2px dashed #43688c;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f8f9fa;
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
            margin-top: 15px;
            text-align: center;
        }
        
        .photo-preview img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 10px;
            border: 3px solid #43688c;
            padding: 5px;
            transition: filter 0.3s;
        }
        
        .photo-preview img:hover {
            filter: blur(2px);
            cursor: pointer;
        }
        
        .photo-remove {
            margin-top: 10px;
            color: #e74c3c;
            cursor: pointer;
            font-size: 14px;
        }
        
        .photo-remove:hover {
            text-decoration: underline;
        }
        
        .file-info {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .button-group {
            grid-column: 1 / -1;
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            text-align: center;
            flex: 1;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            color: white;
        }
        
        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .btn-secondary {
            background: white;
            color: #43688c;
            border: 2px solid #43688c;
            box-shadow: none;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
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
            <li><a href="my_cars.php">Мои автомобили</a></li>
            <li><a href="add_car.php" class="active">Добавить авто</a></li>
        </ul>
    </nav>
</header>

<main class="account-container">
    <h1 class="page-title">Добавить автомобиль в коллекцию</h1>
    
    <div class="add-car-container">
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="message success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label for="brand" class="required">Марка</label>
                    <input type="text" id="brand" name="brand" required 
                           placeholder="Например: Toyota" 
                           value="<?php echo htmlspecialchars($_POST['brand'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="model" class="required">Модель</label>
                    <input type="text" id="model" name="model" required 
                           placeholder="Например: Camry" 
                           value="<?php echo htmlspecialchars($_POST['model'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="year" class="required">Год выпуска</label>
                    <input type="number" id="year" name="year" required 
                           min="1900" max="<?php echo date('Y') + 1; ?>"
                           placeholder="Например: 2020" 
                           value="<?php echo htmlspecialchars($_POST['year'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="color">Цвет</label>
                    <input type="text" id="color" name="color" 
                           placeholder="Например: Черный" 
                           value="<?php echo htmlspecialchars($_POST['color'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="engine">Объем двигателя (л)</label>
                    <input type="number" id="engine" name="engine" step="0.1" min="0.5" max="10"
                           placeholder="Например: 2.5" 
                           value="<?php echo htmlspecialchars($_POST['engine'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="power">Мощность (л.с.)</label>
                    <input type="number" id="power" name="power" min="1" max="2000"
                           placeholder="Например: 249" 
                           value="<?php echo htmlspecialchars($_POST['power'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="transmission">Коробка передач</label>
                    <select id="transmission" name="transmission">
                        <option value="автомат" <?php echo ($_POST['transmission'] ?? '') == 'автомат' ? 'selected' : ''; ?>>Автомат</option>
                        <option value="механика" <?php echo ($_POST['transmission'] ?? '') == 'механика' ? 'selected' : ''; ?>>Механика</option>
                        <option value="робот" <?php echo ($_POST['transmission'] ?? '') == 'робот' ? 'selected' : ''; ?>>Робот</option>
                        <option value="вариатор" <?php echo ($_POST['transmission'] ?? '') == 'вариатор' ? 'selected' : ''; ?>>Вариатор</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="mileage">Пробег (км)</label>
                    <input type="number" id="mileage" name="mileage" min="0"
                           placeholder="Например: 45000" 
                           value="<?php echo htmlspecialchars($_POST['mileage'] ?? ''); ?>">
                </div>
                
                <div class="form-group full-width">
                    <label for="price">Примерная стоимость (руб)</label>
                    <input type="number" id="price" name="price" step="1000" min="0"
                           placeholder="Например: 2500000" 
                           value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">
                </div>
                
                <div class="form-group full-width">
                    <label>Фотография автомобиля</label>
                    <div class="photo-upload" onclick="document.getElementById('photo').click()">
                        <i>📸</i>
                        <span>Нажмите для загрузки фото</span>
                        <small>Поддерживаемые форматы: JPG, PNG, GIF, WEBP</small>
                    </div>
                    <input type="file" id="photo" name="photo" accept="image/*" class="file-input" onchange="previewPhoto(this)">
                    
                    <div id="photoPreview" class="photo-preview">
                        <img id="previewImage" src="" alt="Превью" title="Наведите для просмотра эффекта размытия">
                        <div class="photo-remove" onclick="removePhoto()">✕ Удалить фото</div>
                    </div>
                </div>
            </div>
            
            <div class="button-group">
                <button type="submit" class="btn btn-primary" id="submitBtn">➕ Добавить в коллекцию</button>
                <a href="my_cars.php" class="btn btn-secondary">🚗 К моей коллекции</a>
                <a href="Kabinet.php" class="btn btn-secondary">🏠 В личный кабинет</a>
            </div>
        </form>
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
function previewPhoto(input) {
    const preview = document.getElementById('photoPreview');
    const previewImage = document.getElementById('previewImage');
    
    if (input.files && input.files[0]) {
        const fileSize = (input.files[0].size / 1024).toFixed(2);
        
        const reader = new FileReader();
        
        reader.onload = function(e) {
            previewImage.src = e.target.result;
            preview.style.display = 'block';
            
            const oldInfo = preview.querySelector('.file-info');
            if (oldInfo) oldInfo.remove();
            
            const sizeInfo = document.createElement('div');
            sizeInfo.className = 'file-info';
            
            if (fileSize > 1024) {
                sizeInfo.innerHTML = `Размер: ${(fileSize/1024).toFixed(2)} MB (будет применено легкое размытие)`;
            } else {
                sizeInfo.innerHTML = `Размер: ${fileSize} KB (будет применено легкое размытие)`;
            }
            
            preview.appendChild(sizeInfo);
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

function removePhoto() {
    const photoInput = document.getElementById('photo');
    const preview = document.getElementById('photoPreview');
    
    photoInput.value = '';
    preview.style.display = 'none';
    previewImage.src = '';
}

document.querySelector('form').addEventListener('submit', function(e) {
    const photoInput = document.getElementById('photo');
    const submitBtn = document.getElementById('submitBtn');
    
    if (photoInput.files.length > 0) {
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '⏳ Применяем размытие...';
        submitBtn.disabled = true;
        
        setTimeout(function() {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 30000);
    }
});

<?php if (!empty($_FILES['photo']['name'])): ?>
window.addEventListener('DOMContentLoaded', function() {
    const preview = document.getElementById('photoPreview');
    preview.style.display = 'block';
});
<?php endif; ?>
</script>

</body>
</html>