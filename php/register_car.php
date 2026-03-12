<?php

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header('Location: Kabinet.php?message=Доступ запрещен. Только для администраторов.&type=error');
    exit;
}


$users = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM users ORDER BY name");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $year = trim($_POST['year'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $engine_volume = trim($_POST['engine_volume'] ?? '');
    $power = trim($_POST['power'] ?? '');
    $transmission = trim($_POST['transmission'] ?? '');
    $mileage = trim($_POST['mileage'] ?? '');
    $user_id = $_POST['user_id'] ?? '';
    
    $error = '';
    $success = '';
    
    if (empty($brand) || empty($model) || empty($year)) {
        $error = 'Заполните марку, модель и год';
    } elseif (!is_numeric($year) || $year < 1900 || $year > date('Y') + 1) {
        $error = 'Некорректный год';
    } elseif (!empty($price) && !is_numeric($price)) {
        $error = 'Цена должна быть числом';
    } elseif (!empty($engine_volume) && !is_numeric($engine_volume)) {
        $error = 'Объем двигателя должен быть числом';
    } elseif (!empty($power) && !is_numeric($power)) {
        $error = 'Мощность должна быть числом';
    } elseif (!empty($mileage) && !is_numeric($mileage)) {
        $error = 'Пробег должен быть числом';
    } else {
        try {
            $sql = "INSERT INTO cars (brand, model, year, color, price, 
                    engine_volume, power, transmission, mileage, user_id, added_date) 
                    VALUES (:brand, :model, :year, :color, :price, 
                    :engine_volume, :power, :transmission, :mileage, :user_id, NOW())";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':brand' => $brand,
                ':model' => $model,
                ':year' => $year,
                ':color' => $color ?: null,
                ':price' => !empty($price) ? $price : null,
                ':engine_volume' => !empty($engine_volume) ? $engine_volume : null,
                ':power' => !empty($power) ? $power : null,
                ':transmission' => !empty($transmission) ? $transmission : null,
                ':mileage' => !empty($mileage) ? $mileage : null,
                ':user_id' => !empty($user_id) ? $user_id : null
            ]);
            
            $car_id = $pdo->lastInsertId();
            $success = 'Автомобиль успешно добавлен! ID: ' . $car_id;
            

            $brand = $model = $year = $color = $price = '';
            $engine_volume = $power = $transmission = $mileage = '';
            $user_id = '';
            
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
    <title>Добавление автомобиля</title>
    <link rel="stylesheet" href="css/search_styles.css">
    <style>
        .add-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .add-form {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .page-title {
            text-align: center;
            font-size: 36px;
            color: #2c3e50;
            margin-bottom: 30px;
            position: relative;
        }
        
        .page-title::after {
            content: '';
            display: block;
            width: 100px;
            height: 4px;
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            margin: 15px auto;
            border-radius: 2px;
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
        
        .required:after {
            content: " *";
            color: #e74c3c;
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
        
        .form-group input[type="number"] {
            -moz-appearance: textfield;
        }
        
        .form-group input[type="number"]::-webkit-outer-spin-button,
        .form-group input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-weight: 500;
            text-align: center;
            animation: slideDown 0.3s ease-out;
        }
        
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
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .btn-secondary {
            background: white;
            color: #43688c;
            border: 2px solid #43688c;
        }
        
        .btn-secondary:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }
        
        .quick-links {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            margin-top: 30px;
        }
        
        .links-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .link-card {
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-decoration: none;
            color: #333;
            display: block;
        }
        
        .link-card:hover {
            transform: translateY(-5px);
            border-color: #43688c;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            color: #43688c;
        }
        
        .link-icon {
            font-size: 32px;
            margin-bottom: 10px;
            display: block;
        }
        
        .link-text {
            font-size: 16px;
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .add-form {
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
            
            .links-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="logo">
        <a href="../Syte.html">AutoUP</a>
    </div>
    <ul class="menu">
        <li><a href="all_cars.php">Все автомобили</a></li>
        <li><a href="all_users.php">Все пользователи</a></li>
        <li><a href="../search_user.html">Поиск</a></li>
        <li><a href="Kabinet.php">Личный кабинет</a></li>
        <li><a href="auth.php?action=logout">Выйти</a></li>
    </ul>
</nav>

<div class="add-container">
    <h1 class="page-title">Добавление нового автомобиля</h1>
    
    <div class="add-form">
        <?php if (!empty($error)): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="message success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label class="required">Марка:</label>
                    <input type="text" name="brand" value="<?php echo htmlspecialchars($brand ?? ''); ?>" 
                           placeholder="Например: Toyota" required>
                </div>
                
                <div class="form-group">
                    <label class="required">Модель:</label>
                    <input type="text" name="model" value="<?php echo htmlspecialchars($model ?? ''); ?>" 
                           placeholder="Например: Camry" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="required">Год выпуска:</label>
                    <input type="number" name="year" value="<?php echo htmlspecialchars($year ?? ''); ?>" 
                           min="1900" max="<?php echo date('Y') + 1; ?>" 
                           placeholder="<?php echo date('Y'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Цвет:</label>
                    <input type="text" name="color" value="<?php echo htmlspecialchars($color ?? ''); ?>" 
                           placeholder="Например: Черный">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Цена (₽):</label>
                    <input type="number" name="price" value="<?php echo htmlspecialchars($price ?? ''); ?>" 
                           min="0" step="1000" placeholder="Например: 1500000">
                </div>
                
                <div class="form-group">
                    <label>Пробег (км):</label>
                    <input type="number" name="mileage" value="<?php echo htmlspecialchars($mileage ?? ''); ?>" 
                           min="0" step="1000" placeholder="Например: 50000">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Объем двигателя (л):</label>
                    <input type="number" name="engine_volume" value="<?php echo htmlspecialchars($engine_volume ?? ''); ?>" 
                           min="0.5" max="10.0" step="0.1" placeholder="Например: 2.5">
                </div>

                <div class="form-group">
                    <label>Мощность (л.с.):</label>
                    <input type="number" name="power" value="<?php echo htmlspecialchars($power ?? ''); ?>" 
                           min="1" max="2000" placeholder="Например: 180">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Коробка передач:</label>
                    <select name="transmission">
                        <option value="">-- Выберите тип коробки --</option>
                        <option value="автомат" <?php echo (isset($transmission) && $transmission == 'автомат') ? 'selected' : ''; ?>>Автомат</option>
                        <option value="механика" <?php echo (isset($transmission) && $transmission == 'механика') ? 'selected' : ''; ?>>Механика</option>
                        <option value="робот" <?php echo (isset($transmission) && $transmission == 'робот') ? 'selected' : ''; ?>>Робот</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Владелец:</label>
                    <select name="user_id">
                        <option value="">-- Без владельца --</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" 
                                    <?php echo (isset($user_id) && $user_id == $user['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['name'] . ' (ID: ' . $user['id'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <span>🚗</span> Добавить автомобиль
                </button>
                <a href="all_cars.php" class="btn btn-secondary">
                    <span>↩️</span> К списку автомобилей
                </a>
            </div>
        </form>
    </div>
    
    <div class="quick-links">
        <h3 style="text-align: center; margin-bottom: 20px; color: #2c3e50;">Быстрые переходы</h3>
        <div class="links-grid">
            <a href="all_cars.php" class="link-card">
                <span class="link-icon">📋</span>
                <span class="link-text">Все автомобили</span>
            </a>
            
            <a href="../search_user.html" class="link-card">
                <span class="link-icon">🔍</span>
                <span class="link-text">Поиск пользователей</span>
            </a>
            
            <a href="Kabinet.php" class="link-card">
                <span class="link-icon">🏠</span>
                <span class="link-text">Личный кабинет</span>
            </a>
            
            <a href="select_change_car.php" class="link-card">
                <span class="link-icon">✏️</span>
                <span class="link-text">Редактировать автомобили</span>
            </a>
        </div>
    </div>
</div>

<script>

document.addEventListener('DOMContentLoaded', function() {

    <?php if (!empty($success)): ?>
        setTimeout(function() {
            document.querySelector('form').reset();
        }, 100);
    <?php endif; ?>
    

    const yearInput = document.querySelector('input[name="year"]');
    if (yearInput) {
        yearInput.addEventListener('change', function() {
            const currentYear = new Date().getFullYear();
            const maxYear = currentYear + 1;
            
            if (this.value > maxYear) {
                this.value = maxYear;
            }
            if (this.value < 1900) {
                this.value = 1900;
            }
        });
    }
    

    const priceInput = document.querySelector('input[name="price"]');
    if (priceInput) {
        priceInput.addEventListener('blur', function() {
            if (this.value && !isNaN(this.value)) {
                this.value = parseInt(this.value).toLocaleString('ru-RU');
            }
        });
        
        priceInput.addEventListener('focus', function() {
            this.value = this.value.replace(/\s/g, '');
        });
    }
});
</script>

</body>
</html>