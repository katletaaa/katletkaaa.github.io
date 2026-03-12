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

try {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY name");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Выбор пользователя для редактирования - AutoUP</title>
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
        
        /* Контейнер */
        .select-container {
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
        
        .select-section {
            background: white;
            border-radius: 5px;
            padding: 40px;
            box-shadow: 3px 5px 50px rgba(67, 104, 140, 0.2);
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 30px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
            color: #333;
            font-size: 18px;
        }
        
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e8e8e8;
            border-radius: 5px;
            font-size: 16px;
            transition: all 0.3s;
            background: #f8f9fa;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2334495e' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 16px;
        }
        
        .form-group select:focus {
            outline: none;
            border-color: #43688c;
            background: white;
            box-shadow: 0 0 0 3px rgba(67, 104, 140, 0.1);
        }
        
        .form-group option {
            padding: 10px;
            font-size: 16px;
        }
        
        .form-actions {
            text-align: center;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 25px;
            border-radius: 5px;
            font-size: 18px;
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
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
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
        }
        
        .quick-links {
            background: white;
            border-radius: 5px;
            padding: 30px;
            box-shadow: 3px 5px 50px rgba(67, 104, 140, 0.2);
            margin-top: 30px;
        }
        
        .quick-links h3 {
            text-align: center;
            margin-bottom: 20px;
            color: #43688c;
            font-size: 1.3rem;
        }
        
        .links-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .link-card {
            padding: 20px;
            background: #f8f9fa;
            border-radius: 5px;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-decoration: none;
            color: #333;
            display: block;
            box-shadow: 3px 5px 12px rgba(67, 104, 140, 0.1);
        }
        
        .link-card:hover {
            transform: translateY(-5px);
            border-color: #43688c;
            box-shadow: 3px 5px 20px rgba(67, 104, 140, 0.3);
            color: #43688c;
            background: white;
        }
        
        .link-icon {
            font-size: 32px;
            margin-bottom: 10px;
            display: block;
            color: #43688c;
        }
        
        .link-text {
            font-size: 16px;
            font-weight: 500;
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
            
            .select-container {
                margin-top: 20px;
                padding: 0 15px 30px;
            }
            
            .select-section {
                padding: 30px 20px;
            }
            
            .links-grid {
                grid-template-columns: 1fr;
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
            
            .select-section {
                padding: 20px 15px;
            }
            
            .logo {
                font-size: 1.3rem;
            }
            
            .logo img {
                height: 30px;
                width: 30px;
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

    <div class="select-container">
        <h1 class="page-title">Выбор пользователя для редактирования</h1>
        
        <div class="select-section">
            <?php if (count($users) > 0): ?>
                <form method="GET" action="edit_user.php">
                    <div class="form-group">
                        <label for="user_select">Выберите пользователя:</label>
                        <select id="user_select" name="id" required>
                            <option value="">-- Выберите пользователя из списка --</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>">
                                    <?php echo htmlspecialchars($user['name'] . ' • ' . $user['email'] . 
                                          ' • ' . ($user['role'] == 'admin' ? '👑 Администратор' : '👤 Пользователь')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                                        <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <span>✏️</span> Редактировать пользователя
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">👤</div>
                    <h3>Нет пользователей</h3>
                    <p>В базе данных еще нет пользователей для редактирования.</p>
                    <a href="register.php" class="btn btn-primary">➕ Добавить первого пользователя</a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="quick-links">
            <h3>⚡ Быстрые действия</h3>
            <div class="links-grid">
                <a href="register.php" class="link-card">
                    <span class="link-icon">👤</span>
                    <span class="link-text">Добавить пользователя</span>
                </a>
                
                <a href="all_users.php" class="link-card">
                    <span class="link-icon">📋</span>
                    <span class="link-text">Все пользователи</span>
                </a>
                
                <a href="../search_user.html" class="link-card">
                    <span class="link-icon">🔍</span>
                    <span class="link-text">Поиск</span>
                </a>
                
                <a href="select_change_car.php" class="link-card">
                    <span class="link-icon">🚗</span>
                    <span class="link-text">Редактировать автомобили</span>
                </a>
            </div>
        </div>
    </div>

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