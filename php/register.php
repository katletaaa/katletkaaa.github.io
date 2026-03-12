<?php

session_start();
require_once 'config.php';


$user_data = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $error = '';
    $success = '';
    
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Заполните все обязательные поля';
    } elseif ($password !== $confirm_password) {
        $error = 'Пароли не совпадают';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать минимум 6 символов';
    } else {
        try {
            $check_sql = "SELECT id FROM users WHERE email = :email";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([':email' => $email]);
            
            if ($check_stmt->rowCount() > 0) {
                $error = 'Пользователь с таким email уже существует';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                

                $role = 'user';
                $checkFirst = $pdo->query("SELECT COUNT(*) as count FROM users");
                $count = $checkFirst->fetch()['count'];
                if ($count == 0) {
                    $role = 'admin';
                }
                
                $sql = "INSERT INTO users (name, email, phone, password, role, registration_date) 
                        VALUES (:name, :email, :phone, :password, :role, NOW())";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone ?: null,
                    ':password' => $hashed_password,
                    ':role' => $role
                ]);
                
                $user_id = $pdo->lastInsertId();
                
                $success = 'Пользователь успешно зарегистрирован! ID: ' . $user_id . 
                          ($role == 'admin' ? ' (первый пользователь - администратор)' : '');
                $name = $email = $phone = '';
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
    <title>Регистрация пользователя - AutoUP</title>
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
        .register-container {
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
        
        .register-form {
            background: white;
            border-radius: 5px;
            padding: 40px;
            box-shadow: 3px 5px 50px rgba(67, 104, 140, 0.2);
            margin-bottom: 30px;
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
            color: #333;
            font-size: 16px;
        }
        
        .required:after {
            content: " *";
            color: #e74c3c;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e8e8e8;
            border-radius: 5px;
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
        
        .password-strength {
            font-size: 14px;
            margin-top: 5px;
            color: #7f8c8d;
        }
        
        .message {
            padding: 15px;
            border-radius: 5px;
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
            padding: 12px 25px;
            border-radius: 5px;
            font-size: 16px;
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
            
            .register-container {
                margin-top: 20px;
                padding: 0 15px 30px;
            }
            
            .register-form {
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
            
            .register-form {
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
                <li><a href="../search_user.html">Поиск</a></li>
                <?php if ($user_data): ?>
                    <li><a href="auth.php?action=logout">Выйти</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="register-container">
        <h1 class="page-title">Регистрация нового пользователя</h1>
        
        <div class="register-form">
            <?php if (!empty($error)): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="message success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group full-width">
                        <label class="required">Имя и фамилия:</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($name ?? ''); ?>" 
                               placeholder="Иван Иванов" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="required">Email:</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" 
                               placeholder="example@mail.ru" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Телефон:</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($phone ?? ''); ?>" 
                               placeholder="+7 (999) 123-45-67">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="required">Пароль:</label>
                        <input type="password" name="password" id="password" 
                               placeholder="Минимум 6 символов" required>
                        <div class="password-strength">Минимум 6 символов</div>
                    </div>
                    
                    <div class="form-group">
                        <label class="required">Подтвердите пароль:</label>
                        <input type="password" name="confirm_password" id="confirm_password" 
                               placeholder="Повторите пароль" required>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <span>👤</span> Зарегистрировать пользователя
                    </button>
                    <a href="all_users.php" class="btn btn-secondary">
                        <span>↩️</span> К списку пользователей
                    </a>
                </div>
            </form>
        </div>
        
        <div class="quick-links">
            <h3>⚡ Быстрые переходы</h3>
            <div class="links-grid">
                <a href="../search_user.html" class="link-card">
                    <span class="link-icon">🔍</span>
                    <span class="link-text">Поиск пользователей</span>
                </a>
                
                <a href="all_users.php" class="link-card">
                    <span class="link-icon">📋</span>
                    <span class="link-text">Все пользователи</span>
                </a>
                
                <a href="select_change.php" class="link-card">
                    <span class="link-icon">✏️</span>
                    <span class="link-text">Редактировать пользователей</span>
                </a>
                
                <a href="select_change_car.php" class="link-card">
                    <span class="link-icon">🚗</span>
                    <span class="link-text">Редактировать автомобили</span>
                </a>
                
                <a href="Kabinet.php" class="link-card">
                    <span class="link-icon">🏠</span>
                    <span class="link-text">Личный кабинет</span>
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
        
        // JavaScript для проверки совпадения паролей
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            
            function validatePasswords() {
                if (password.value !== confirmPassword.value) {
                    confirmPassword.style.borderColor = '#e74c3c';
                    confirmPassword.style.boxShadow = '0 0 0 3px rgba(231, 76, 60, 0.1)';
                } else {
                    confirmPassword.style.borderColor = '#28a745';
                    confirmPassword.style.boxShadow = '0 0 0 3px rgba(40, 167, 69, 0.1)';
                }
            }
            
            if (password && confirmPassword) {
                password.addEventListener('input', validatePasswords);
                confirmPassword.addEventListener('input', validatePasswords);
            }
            
            <?php if (!empty($success)): ?>
                setTimeout(function() {
                    document.querySelector('form').reset();
                }, 100);
            <?php endif; ?>
        });
    </script>
</body>
</html>