<?php

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header('Location: Kabinet.php?message=Доступ запрещен. Только для администраторов.&type=error');
    exit;
}

$id = $_GET['id'] ?? 0;

if (empty($id) || !is_numeric($id)) {
    die("Неверный идентификатор пользователя");
}


$user_data = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
}

try {
    $sql = "SELECT * FROM users WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        die("Пользователь не найден");
    }
} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование пользователя - AutoUP</title>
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
        
        .form-group {
            margin-bottom: 25px;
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
        
        .password-note {
            color: #7f8c8d;
            font-size: 14px;
            margin-top: 5px;
            font-style: italic;
        }
        
        .delete-section {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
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
            
            .form-actions {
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
        <h2 class="form-title">Редактирование пользователя</h2>
        
        <form method="POST" action="update_user.php">
            <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
            
            <div class="form-group">
                <label>Имя:</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Телефон:</label>
                <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>Роль:</label>
                <select name="role">
                    <option value="user" <?php echo ($user['role'] ?? 'user') == 'user' ? 'selected' : ''; ?>>Пользователь</option>
                    <option value="admin" <?php echo ($user['role'] ?? 'user') == 'admin' ? 'selected' : ''; ?>>Администратор</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Новый пароль (оставьте пустым, если не нужно менять):</label>
                <input type="password" name="password">
                <div class="password-note">Оставьте пустым, если не хотите менять пароль</div>
            </div>
            
            <div class="form-group">
                <label>Подтвердите новый пароль:</label>
                <input type="password" name="confirm_password">
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <span>💾</span> Сохранить изменения
                </button>
                <a href="all_users.php" class="btn btn-secondary">
                    <span>↩️</span> К списку пользователей
                </a>
            </div>
        </form>
        
        <?php if ($user['id'] != $_SESSION['user_id']): ?>
            <div class="delete-section">
                <h3 style="color: #ffffffff; margin-bottom: 15px;">Опасная зона</h3>
                <p style="margin-bottom: 20px; color: #ffffffff;">
                    Удаление пользователя приведет к удалению всех его автомобилей. Это действие необратимо.
                </p>
                <a href="all_users.php?delete_user=<?php echo $user['id']; ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Вы уверены, что хотите удалить пользователя <?php echo addslashes(htmlspecialchars($user['name'])); ?>? Все его автомобили также будут удалены.')">
                    <span>🗑️</span> Удалить пользователя
                </a>
            </div>
        <?php else: ?>
            <div class="delete-section" style="background: #f8d7da; border-color: #f5c6cb;">
                <p style="color: #721c24; margin: 0;">
                    <strong>Внимание:</strong> Вы не можете удалить свою собственную учетную запись.
                </p>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="links-row">
        <a href="register.php">➕ Добавить нового пользователя</a> | 
        <a href="../search_user.html">🔍 Вернуться к поиску</a> | 
        <a href="select_change.php">📋 Выбор записей</a>
    </div>
</main>

<footer class="footer">
    <div class="container">
        <h3>г. Москва, ул. Автозаводская, д. 15</h3>
        <h3>Тел.: +7 (495) 123-45-67</h3>
        <h3>Email: info@autoup.ru</h3>
    </div>
</footer>

</body>
</html>