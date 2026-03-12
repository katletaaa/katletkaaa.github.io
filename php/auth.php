<?php
session_start();
require_once 'config.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

// Обработка входа
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Поиск пользователя
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        // Сохраняем в сессию
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_phone'] = $user['phone'];
        $_SESSION['user_role'] = $user['role'] ?? 'user';
        
        // Убираем флаг регистрации при входе
        unset($_SESSION['just_registered']);
        
        if (($user['role'] ?? 'user') == 'admin') {
            header("Location: Kabinet.php?message=Вход выполнен успешно (Администратор)&type=success");
        } else {
            header("Location: Kabinet.php?message=Вход выполнен успешно&type=success");
        }
        exit();
    } else {
        header("Location: Kabinet.php?message=Неверный email или пароль&type=error");
        exit();
    }
}

// Обработка регистрации
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    
    
    // Валидация
    $errors = [];
    
    if (empty($name)) $errors[] = "Имя обязательно";
    if (empty($email)) $errors[] = "Email обязателен";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Неверный формат email";
    if (empty($password)) $errors[] = "Пароль обязателен";
    if ($password !== $confirm_password) $errors[] = "Пароли не совпадают";
    if (strlen($password) < 6) $errors[] = "Пароль должен быть не менее 6 символов";
    
    // Проверяем, есть ли уже такой email
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "Пользователь с таким email уже зарегистрирован";
    }
    
    if (empty($errors)) {
        // Хэшируем пароль
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Определяем роль (первый пользователь - администратор)
        $role = 'user';
        $checkFirst = $pdo->query("SELECT COUNT(*) as count FROM users");
        $count = $checkFirst->fetch()['count'];
        if ($count == 0) {
            $role = 'admin';
        }
        
        // Создаем пользователя
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$name, $email, $phone, $hashed_password, $role])) {
            // Автоматически входим
            $user_id = $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_phone'] = $user['phone'];
            $_SESSION['user_role'] = $user['role'];
            
            // ===== ВАЖНО: Устанавливаем флаг только что зарегистрировался =====
            $_SESSION['just_registered'] = true;
            
            if ($role == 'admin') {
                header("Location: Kabinet.php?message=Регистрация прошла успешно (Вы первый администратор)&type=success");
            } else {
                header("Location: Kabinet.php?message=Регистрация прошла успешно&type=success");
            }
            exit();
        } else {
            header("Location: Kabinet.php?message=Ошибка при регистрации&type=error");
            exit();
        }
    } else {
        $error_message = implode(", ", $errors);
        header("Location: Kabinet.php?message=" . urlencode($error_message) . "&type=error");
        exit();
    }
}

// Выход
if ($action === 'logout') {
    session_destroy();
    header("Location: Kabinet.php?message=Вы вышли из системы&type=success");
    exit();
}

// Если действие не распознано
header("Location: Kabinet.php");
exit();
?>