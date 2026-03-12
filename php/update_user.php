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
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $role = trim($_POST['role'] ?? 'user');
    
    if (empty($id) || !is_numeric($id)) {
        die("Неверный идентификатор пользователя");
    }
    
    if (empty($name) || empty($email)) {
        die("Заполните обязательные поля");
    }
    
    if (!empty($password) && $password !== $confirm_password) {
        die("Пароли не совпадают");
    }
    
    try {

        $sql = "SELECT id FROM users WHERE email = :email AND id != :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email, ':id' => $id]);
        if ($stmt->fetch()) {
            die("Пользователь с таким email уже существует");
        }
        
        if (!empty($password)) {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET name = :name, email = :email, phone = :phone, 
                    password = :password, role = :role WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone ?: null,
                ':password' => $hashed_password,
                ':role' => $role,
                ':id' => $id
            ]);
        } else {

            $sql = "UPDATE users SET name = :name, email = :email, phone = :phone, 
                    role = :role WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone ?: null,
                ':role' => $role,
                ':id' => $id
            ]);
        }
        

        $updated_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $updated_user->execute([$id]);
        $user = $updated_user->fetch();
        
        ?>
        <!DOCTYPE html>
        <html lang="ru">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Пользователь обновлен - AutoUP</title>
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
                
                .user-details {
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
                
                .role-badge {
                    display: inline-block;
                    padding: 4px 12px;
                    border-radius: 3px;
                    color: white;
                    font-size: 0.9rem;
                    font-weight: 600;
                }
                
                .role-admin {
                    background: #e74c3c;
                }
                
                .role-user {
                    background: #43688c;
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
                    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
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
                }
            </style>
        </head>
        <body>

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
                    
                    <div class="user-details">
                        <h3 style="color: #2c3e50; margin-bottom: 20px; text-align: center;">Обновленные данные пользователя</h3>
                        
                        <div class="detail-row">
                            <span class="detail-label">ID пользователя:</span>
                            <span class="detail-value"><?php echo $id; ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Имя:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($name); ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Email:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($email); ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Телефон:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($phone ?: '—'); ?></span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Роль:</span>
                            <span class="detail-value">
                                <span class="role-badge <?php echo $role == 'admin' ? 'role-admin' : 'role-user'; ?>">
                                    <?php echo $role == 'admin' ? 'Администратор' : 'Пользователь'; ?>
                                </span>
                            </span>
                        </div>
                        
                        <div class="detail-row">
                            <span class="detail-label">Пароль:</span>
                            <span class="detail-value"><?php echo !empty($password) ? '✅ Изменен' : '— Не изменялся'; ?></span>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <a href="edit_user.php?id=<?php echo $id; ?>" class="btn btn-primary">
                            <span>✏️</span> Редактировать снова
                        </a>
                        <a href="all_users.php" class="btn btn-success">
                            <span>👥</span> К списку пользователей
                        </a>
                        <a href="select_change.php" class="btn btn-secondary">
                            <span>📋</span> Выбор записей
                        </a>
                    </div>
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