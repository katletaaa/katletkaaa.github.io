<?php
// admin_login.php - специальный вход для администраторов
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        header("Location: Kabinet.php?message=Заполните все поля&type=error");
        exit();
    }
    
    try {
        // Ищем пользователя с ролью администратора
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Сохраняем в сессию
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_phone'] = $user['phone'];
            $_SESSION['user_role'] = $user['role'];
            
            // Убираем флаг регистрации при входе администратора
            unset($_SESSION['just_registered']);
            
            header("Location: Kabinet.php?message=Вход выполнен успешно (Администратор)&type=success");
            exit();
        } else {
            header("Location: Kabinet.php?message=Неверные данные администратора или у вас нет прав администратора&type=error");
            exit();
        }
    } catch (PDOException $e) {
        header("Location: Kabinet.php?message=Ошибка базы данных&type=error");
        exit();
    }
} else {
    header("Location: Kabinet.php");
    exit();
}
?>