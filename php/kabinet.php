<?php
session_start();
require_once 'config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

$is_logged_in = isset($_SESSION['user_id']);
$is_admin = false;
$user_data = null;

if ($is_logged_in) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
    
    if ($user_data && isset($user_data['role'])) {
        $is_admin = ($user_data['role'] == 'admin');
    }
}

// ========== УВЕДОМЛЕНИЕ О КУКИ ==========
// Функция для получения статуса куки для конкретного пользователя
function getUserCookieStatus($user_id) {
    if (!$user_id) return null;
    $cookie_name = 'cookies_accepted_user_' . $user_id;
    
    if (isset($_COOKIE[$cookie_name])) {
        return $_COOKIE[$cookie_name];
    }
    return null;
}

// Функция для установки статуса куки для конкретного пользователя
function setUserCookieStatus($user_id, $status) {
    if (!$user_id) return;
    $cookie_name = 'cookies_accepted_user_' . $user_id;
    setcookie($cookie_name, $status, time() + (86400 * 365), '/', '', false, true); // На 1 год
    $_COOKIE[$cookie_name] = $status; // Сразу обновляем массив $_COOKIE
}

// Проверяем статус куки для текущего пользователя
$user_cookie_status = null;
$show_cookie_notice = false;
$just_made_choice = false;

if ($is_logged_in) {
    // Проверяем, только что ли сделал выбор (чтобы не показывать уведомление после выбора)
    if (isset($_POST['accept_cookies']) || isset($_POST['decline_cookies'])) {
        $just_made_choice = true;
    }
    
    $user_cookie_status = getUserCookieStatus($_SESSION['user_id']);
    
    // Показываем уведомление ТОЛЬКО если:
    // 1. Пользователь авторизован
    // 2. Не только что сделал выбор
    // 3. Куки = null (первый вход) ИЛИ куки = '0' (отклонил)
    if (!$just_made_choice) {
        $show_cookie_notice = ($user_cookie_status === null || $user_cookie_status === '0');
    }
}

// Обработка принятия куки
if (isset($_POST['accept_cookies']) && $is_logged_in) {
    setUserCookieStatus($_SESSION['user_id'], '1');
    $show_cookie_notice = false;
}

// Обработка отклонения куки
if (isset($_POST['decline_cookies']) && $is_logged_in) {
    setUserCookieStatus($_SESSION['user_id'], '0');
    $show_cookie_notice = false;
}

// ===== ПРОВЕРКА ПЕРВОГО ВХОДА =====
$show_welcome_modal = false;

if ($is_logged_in && !$just_made_choice) {
    // Создаем ключ для отслеживания первого входа
    $first_login_key = 'first_login_' . $_SESSION['user_id'];
    
    // Проверяем, заходил ли пользователь раньше
    if (!isset($_COOKIE[$first_login_key])) {
        // Это первый вход - показываем модальное окно
        $show_welcome_modal = true;
        
        // Устанавливаем куку на 1 год, чтобы больше не показывать
        setcookie($first_login_key, '1', time() + (86400 * 365), '/', '', false, true);
    }
}

// Статистика автомобилей
$cars_stats = null;
$recent_cars = [];

if ($is_logged_in) {
    if ($is_admin) {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_cars,
                COALESCE(SUM(price), 0) as total_value,
                COALESCE(AVG(year), 0) as avg_year,
                MAX(year) as newest_year,
                COUNT(DISTINCT user_id) as total_users
            FROM cars
        ");
        $stmt->execute();
        $cars_stats = $stmt->fetch();
        
        $stmt = $pdo->prepare("
            SELECT c.*, u.name as owner_name 
            FROM cars c 
            LEFT JOIN users u ON c.user_id = u.id 
            ORDER BY c.id DESC 
            LIMIT 3
        ");
        $stmt->execute();
        $recent_cars = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_cars,
                COALESCE(SUM(price), 0) as total_value,
                COALESCE(AVG(year), 0) as avg_year,
                MAX(year) as newest_year
            FROM cars 
            WHERE user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $cars_stats = $stmt->fetch();
        
        $stmt = $pdo->prepare("
            SELECT brand, model, year, color 
            FROM cars 
            WHERE user_id = ? 
            ORDER BY id DESC 
            LIMIT 3
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $recent_cars = $stmt->fetchAll();
    }
}

$message = $_GET['message'] ?? '';
$message_type = $_GET['type'] ?? '';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoUP - Личный кабинет</title>
    <link rel="stylesheet" href="../css/StyleKab.css">
    <style>
        /* ===== ОСНОВНЫЕ СТИЛИ ===== */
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
        }

        /* ===== НАВИГАЦИЯ ===== */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 5%;
            background-color: #43688c;
            color: white;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo img {
            width: 40px;
            height: 40px;
        }

        .logo a {
            color: white;
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: bold;
            transition: color 0.3s;
        }

        .logo a:hover {
            color: #004085;
        }

        .menu {
            display: flex;
            list-style: none;
            gap: 30px;
        }

        .menu a {
            color: white;
            text-decoration: none;
            font-size: 1.1rem;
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

        /* ===== ОСНОВНОЙ КОНТЕЙНЕР ===== */
        .account-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-title {
            text-align: center;
            font-size: 42px;
            color: #2c3e50;
            margin-bottom: 40px;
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

        /* ===== КОНТЕЙНЕР АВТОМОБИЛЕЙ ===== */
        .cars-container {
            background-color: white;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin: 20px auto;
            max-width: 1200px;
        }

        /* ===== СООБЩЕНИЯ ===== */
        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 0;
            animation: slideDown 0.5s ease-out;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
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

        /* ===== ШАПКА СТРАНИЦЫ ===== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
        }

        .page-header h2 {
            color: #2c3e50;
            font-size: 28px;
        }

        .add-btn {
            background: linear-gradient(135deg, #43688c 0%, #78ace0 100%);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border-color: #43688c;
        }

        /* ===== СТАТИСТИКА ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-box {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 2px solid #e0e0e0;
            transition: all 0.3s ease;
        }

        .stat-box:hover {
            border-color: #43688c;
            transform: translateY(-2px);
        }

        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #43688c;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* ===== СЕТКА АВТОМОБИЛЕЙ ===== */
        .cars-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .car-card {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 2px solid #e0e0e0;
            display: flex;
            flex-direction: column;
        }

        .car-card:hover {
            transform: translateY(-5px);
            border-color: #43688c;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        /* ===== ФОТО АВТОМОБИЛЯ ===== */
        .car-photo {
            width: 100%;
            height: 200px;
            overflow: hidden;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            position: relative;
            cursor: pointer;
        }

        .car-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .car-photo:hover img {
            transform: scale(1.05);
        }

        .car-photo-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #e8eef4 0%, #d1dbe6 100%);
            color: #43688c;
        }

        .car-photo-placeholder .icon {
            font-size: 60px;
            margin-bottom: 10px;
            opacity: 0.6;
        }

        .car-photo-placeholder span {
            font-size: 14px;
            color: #666;
        }

        .photo-badge {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(0, 0, 0, 0.6);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* ===== ЗАГОЛОВОК АВТОМОБИЛЯ ===== */
        .car-header {
            background: linear-gradient(135deg, #43688c 0%, #2a4460 100%);
            color: white;
            padding: 15px;
            text-align: center;
        }

        .car-title {
            font-size: 18px;
            font-weight: bold;
            margin: 0;
            color: white;
        }

        /* ===== ДЕТАЛИ АВТОМОБИЛЯ ===== */
        .car-details {
            padding: 20px;
            flex: 1;
        }

        .car-spec {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
        }

        .spec-label {
            color: #666;
        }

        .spec-value {
            font-weight: 600;
            color: #333;
        }

        .car-price {
            font-size: 22px;
            font-weight: bold;
            color: #27ae60;
            text-align: center;
            margin: 20px 0;
            padding-top: 15px;
            border-top: 2px solid #f0f0f0;
        }

        /* ===== КНОПКИ ДЕЙСТВИЙ ===== */
        .car-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .action-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            text-align: center;
            text-decoration: none;
        }

        .edit-btn {
            background-color: #e3f2fd;
            color: #1976d2;
            border: 2px solid #e3f2fd;
        }

        .edit-btn:hover {
            background-color: #bbdefb;
            border-color: #1976d2;
        }

        .delete-btn {
            background-color: #ffeaea;
            color: #e74c3c;
            border: 2px solid #ffeaea;
        }

        .delete-btn:hover {
            background-color: #fad2d2;
            border-color: #e74c3c;
        }

        /* ===== ПУСТОЕ СОСТОЯНИЕ ===== */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
            margin: 30px 0;
        }

        .empty-icon {
            font-size: 60px;
            margin-bottom: 20px;
            opacity: 0.3;
            color: #43688c;
        }

        .empty-state h3 {
            color: #666;
            margin-bottom: 15px;
            font-size: 24px;
        }

        .empty-state p {
            color: #999;
            margin-bottom: 25px;
            font-size: 16px;
        }

        /* ===== МОДАЛЬНОЕ ОКНО ===== */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            overflow: auto;
        }

        .modal-content {
            margin: auto;
            display: block;
            max-width: 90%;
            max-height: 90%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .modal-content img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 8px;
        }

        .close {
            position: absolute;
            top: 20px;
            right: 35px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .close:hover {
            color: #bbb;
        }

        /* ===== ФУТЕР ===== */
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

        /* ===== АВТОРИЗАЦИЯ ===== */
        .auth-tabs {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 30px;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 0;
            background: #f8f9fa;
            border-radius: 50px;
            padding: 5px;
        }

        .tab-button {
            padding: 12px 40px;
            background: transparent;
            border: none;
            font-size: 18px;
            font-weight: 600;
            color: #7f8c8d;
            cursor: pointer;
            transition: all 0.3s;
            border-radius: 40px;
            flex: 0 1 auto;
        }

        .tab-button.active {
            background: #43688c;
            color: white;
            box-shadow: 0 4px 10px rgba(67, 104, 140, 0.3);
        }

        .social-auth {
            display: flex;
            gap: 15px;
            margin: 25px 0;
            justify-content: center;
        }

        .social-button {
            flex: 0 1 auto;
            min-width: 120px;
            padding: 12px 20px;
            text-align: center;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .social-button.vk {
            background: #7baee8ff;
        }

        .social-button.vk::before {
            content: "VK";
            font-weight: bold;
        }

        .social-button.vk:hover {
            background: #3a5a80;
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(74, 118, 168, 0.4);
        }

        .social-button.google {
            background: #db4437;
        }

        .social-button.google::before {
            content: "Google";
            font-weight: bold;
        }

        .social-button.google:hover {
            background: #b33b2f;
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(219, 68, 55, 0.4);
        }

        .social-button.yandex {
            background: #ffcc00;
            color: #333;
        }

        .social-button.yandex::before {
            content: "Yandex";
            font-weight: bold;
            color: #333;
        }

        .social-button.yandex:hover {
            background: #e6b800;
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 204, 0, 0.4);
        }

        .auth-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            margin: 30px 0;
        }

        .auth-form {
            display: none;
        }

        .auth-form.active {
            display: block;
            animation: fadeIn 0.5s ease-out;
        }

        .form-title {
            color: #2c3e50;
            font-size: 24px;
            margin-bottom: 30px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #34495e;
            font-weight: 500;
        }

        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group input[type="tel"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: #43688c;
            box-shadow: 0 0 0 3px rgba(67, 104, 140, 0.1);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #7f8c8d;
        }

        .forgot-password {
            color: #43688c;
            text-decoration: none;
            font-size: 14px;
        }

        .submit-button {
            width: 100%;
            padding: 15px;
            background: #43688c;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin: 20px 0;
        }

        .submit-button:hover {
            background: #2c3e50;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .auth-divider {
            text-align: center;
            margin: 20px 0;
            position: relative;
        }

        .auth-divider::before,
        .auth-divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 45%;
            height: 1px;
            background: #e0e0e0;
        }

        .auth-divider::before {
            left: 0;
        }

        .auth-divider::after {
            right: 0;
        }

        .auth-divider span {
            background: white;
            padding: 0 10px;
            color: #7f8c8d;
            font-size: 14px;
        }

        .auth-switch {
            text-align: center;
            margin-top: 20px;
            color: #7f8c8d;
        }

        .auth-switch a {
            color: #43688c;
            text-decoration: none;
            font-weight: 600;
        }

        /* ===== ПРОФИЛЬ ПОЛЬЗОВАТЕЛЯ ===== */
        .user-profile {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            margin: 30px 0;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 40px;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #43688c, #2c3e50);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: bold;
            color: white;
            text-transform: uppercase;
        }

        .profile-info h2 {
            font-size: 28px;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .profile-info p {
            color: #7f8c8d;
            font-size: 16px;
        }

        .profile-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin: 30px 0;
        }

        .profile-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
        }

        .section-title {
            color: #2c3e50;
            font-size: 18px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #43688c;
        }

        .profile-data {
            margin-bottom: 12px;
            color: #34495e;
        }

        .profile-data strong {
            color: #43688c;
            font-weight: 600;
            min-width: 120px;
            display: inline-block;
        }

        .admin-badge {
            background-color: #e74c3c;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
            vertical-align: middle;
        }

        .user-badge {
            background-color: #43688c;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
            vertical-align: middle;
        }

        .collection-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin: 30px 0;
        }

        .stat-card {
            background-color: white;
            padding: 25px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 2px solid #e0e0e0;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: #43688c;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .stat-value {
            font-size: 36px;
            font-weight: bold;
            color: #43688c;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .recent-car {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-left: 4px solid #43688c;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .recent-car-icon {
            font-size: 24px;
            color: #43688c;
        }

        .recent-car-info h4 {
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .recent-car-info p {
            color: #666;
            font-size: 14px;
        }

        .collection-actions {
            display: flex;
            gap: 20px;
            margin-top: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .collection-btn {
            padding: 15px 30px;
            background-color: #43688c;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }

        .collection-btn:hover {
            background-color: #2c3e50;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .logout-button {
            padding: 15px 30px;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            display: inline-block;
            transition: all 0.3s;
        }

        .logout-button:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
        }

        /* ===== АДМИН СЕКЦИЯ ===== */
        .admin-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            margin: 60px 0;
            border-top: 5px solid #e74c3c;
        }

        .admin-section h2 {
            color: #e74c3c;
            text-align: center;
            margin-bottom: 30px;
            font-size: 28px;
        }

        .admin-login-form {
            max-width: 500px;
            margin: 0 auto;
        }

        .admin-form-group {
            margin-bottom: 20px;
        }

        .admin-form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #34495e;
            font-size: 16px;
        }

        .admin-form-group input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
            background: #f8f9fa;
        }

        .admin-form-group input:focus {
            outline: none;
            border-color: #e74c3c;
            background: white;
            box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
        }

        .admin-submit-button {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }

        .admin-submit-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(231, 76, 60, 0.3);
        }

        .admin-info {
            text-align: center;
            color: #7f8c8d;
            margin-top: 20px;
            font-size: 14px;
        }

        /* ===== КНОПКА НАВЕРХ ===== */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #43688c;
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 24px;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transition: all 0.3s;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .back-to-top:hover {
            background: #2c3e50;
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        }

        /* ===== НОВЫЕ СТИЛИ ДЛЯ УВЕДОМЛЕНИЯ О КУКИ (СНИЗУ, КОМПАКТНОЕ) ===== */
        .cookie-notification {
            position: fixed;
            bottom: 20px;
            left: 20px;
            right: 20px;
            max-width: 400px;
            margin: 0 auto;
                        background: linear-gradient(135deg, #43688c, #2c3e50);
            color: white;
            border-radius: 12px;
            padding: 15px 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            z-index: 99999;
            text-align: left;
            animation: slideUp 0.5s ease-out;
            border-left: 4px solid #5c8cbdff;
        }

        .cookie-notification h3 {
            font-size: 18px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .cookie-notification h3:before {
            content: "🍪";
            font-size: 20px;
        }

        .cookie-notification p {
            font-size: 13px;
            margin-bottom: 12px;
            line-height: 1.4;
            opacity: 0.9;
        }

        .cookie-notification ul {
            display: none; /* Скрываем список для компактности */
        }

        .cookie-notification .cookie-buttons {
            display: flex;
            gap: 8px;
            margin-top: 10px;
        }

        .cookie-notification .cookie-btn {
            padding: 8px 15px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            min-width: 90px;
            text-align: center;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }

        .cookie-notification .cookie-btn.accept {
            background: #28a745;
            color: white;
        }

        .cookie-notification .cookie-btn.accept:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .cookie-notification .cookie-btn.decline {
            background: #6c757d;
            color: white;
        }

        .cookie-notification .cookie-btn.decline:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .cookie-notification small {
            display: block;
            margin-top: 8px;
            font-size: 11px;
            opacity: 0.7;
            text-align: center;
        }

        /* Затемнение фона убираем */
        .cookie-overlay {
            display: none;
        }

        /* Убираем класс cookie-active который блокировал прокрутку */
        body.cookie-active {
            overflow: auto;
        }

        @keyframes slideUp {
            from {
                transform: translateY(100px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

/* ===== МИНИМАЛИСТИЧНОЕ МОДАЛЬНОЕ ОКНО ПРИВЕТСТВИЯ ===== */
.welcome-modal {
    display: none;
    position: fixed;
    z-index: 100000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.4);
    animation: welcomeFadeIn 0.2s ease-out;
}

.welcome-modal-content {
    position: relative;
    background: white;
    margin: 15% auto;
    padding: 0;
    width: 90%;
    max-width: 450px; /* Умеренная ширина */
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    animation: welcomeSlideIn 0.3s ease-out;
    overflow: hidden;
}

.welcome-modal-header {
    background: #43688c; /* Простой цвет без градиента */
    color: white;
    padding: 15px 20px;
    position: relative;
    display: flex;
    align-items: center;
    gap: 10px;
}

.welcome-icon {
    font-size: 24px;
    line-height: 1;
}

.welcome-modal-header h2 {
    margin: 0;
    font-size: 18px;
    font-weight: 500;
    flex: 1;
}

.welcome-close {
    position: absolute;
    top: 12px;
    right: 15px;
    color: white;
    font-size: 20px;
    font-weight: 300;
    cursor: pointer;
    transition: opacity 0.2s;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    background: rgba(255, 255, 255, 0.1);
}

.welcome-close:hover {
    opacity: 0.8;
    background: rgba(255, 255, 255, 0.2);
}

.welcome-modal-body {
    padding: 25px 20px;
}

.welcome-modal-body p {
    font-size: 15px;
    color: #2c3e50;
    margin-bottom: 15px;
    line-height: 1.5;
}

.welcome-modal-body ul {
    list-style: none;
    padding: 0;
    margin: 0 0 20px 0;
}

.welcome-modal-body li {
    padding: 8px 0;
    font-size: 14px;
    color: #34495e;
    display: flex;
    align-items: center;
    border-bottom: 1px solid #f0f0f0;
}

.welcome-modal-body li:last-child {
    border-bottom: none;
}

.welcome-modal-body li:before {
    content: "•";
    color: #43688c;
    font-weight: bold;
    margin-right: 10px;
    font-size: 18px;
}

.welcome-actions {
    display: flex;
    gap: 10px;
    margin-top: 5px;
}

.welcome-btn {
    padding: 10px 15px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 500;
    font-size: 14px;
    transition: all 0.2s;
    text-align: center;
    flex: 1;
}

.welcome-btn-primary {
    background: #43688c;
    color: white;
}

.welcome-btn-primary:hover {
    background: #2c3e50;
}

.welcome-btn-secondary {
    background: white;
    color: #43688c;
    border: 1px solid #43688c;
}

.welcome-btn-secondary:hover {
    background: #f8f9fa;
}

.welcome-modal-footer {
    background: #f8f9fa;
    padding: 12px 20px;
    text-align: center;
    border-top: 1px solid #eaeef2;
}

.welcome-modal-footer small {
    color: #7f8c8d;
    font-size: 12px;
}

@keyframes welcomeFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes welcomeSlideIn {
    from {
        transform: translateY(-20px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

/* Адаптивность */
@media screen and (max-width: 768px) {
    .welcome-modal-content {
        margin: 20% auto;
        max-width: 400px;
    }
}

@media screen and (max-width: 480px) {
    .welcome-modal-content {
        margin: 25% auto;
        width: 95%;
    }
    
    .welcome-modal-header {
        padding: 12px 15px;
    }
    
    .welcome-modal-header h2 {
        font-size: 16px;
    }
    
    .welcome-modal-body {
        padding: 20px 15px;
    }
    
    .welcome-actions {
        flex-direction: column;
    }
    
    .welcome-btn {
        width: 100%;
    }
}
        
        /* ===== АДАПТИВНОСТЬ ===== */
        @media screen and (max-width: 768px) {
            .navbar {
                flex-direction: column;
                padding: 15px;
            }
            
            .menu {
                flex-direction: column;
                gap: 15px;
                margin: 15px 0;
                width: 100%;
                text-align: center;
            }
            
            .page-header {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }
            
            .add-btn {
                width: 100%;
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .cars-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .car-photo {
                height: 180px;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .profile-sections {
                grid-template-columns: 1fr;
            }
            
            .profile-data strong {
                min-width: 100px;
            }
            
            .auth-tabs {
                flex-direction: row;
                gap: 5px;
            }
            
            .tab-button {
                padding: 10px 20px;
                font-size: 16px;
            }
            
            .social-auth {
                flex-direction: column;
                align-items: center;
            }
            
            .social-button {
                width: 100%;
                max-width: 200px;
            }
            
            .collection-stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .collection-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .collection-btn {
                width: 100%;
                justify-content: center;
            }
            
            .admin-section {
                padding: 30px 20px;
            }
            
            /* Адаптивность для уведомления о куки */
            .cookie-notification {
                max-width: none;
                left: 10px;
                right: 10px;
                bottom: 10px;
                padding: 12px 15px;
            }
            
            .cookie-notification .cookie-buttons {
                flex-direction: row;
                justify-content: center;
            }
            
            .cookie-notification .cookie-btn {
                min-width: 80px;
                padding: 6px 12px;
                font-size: 12px;
            }
            
            .welcome-modal-content {
                margin: 10% auto;
                width: 95%;
            }
            
            .welcome-modal-header h2 {
                font-size: 22px;
            }
            
            .welcome-actions {
                flex-direction: column;
            }
            
            .welcome-btn {
                width: 100%;
            }
        }

        @media screen and (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .collection-stats {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .stat-value {
                font-size: 28px;
            }
            
            .car-spec {
                flex-direction: column;
                gap: 5px;
                align-items: flex-start;
            }
            
            .car-actions {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
            }
            
            .car-photo {
                height: 160px;
            }
            
            .footer .container {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .footer h3 {
                font-size: 14px;
            }
            
            .cookie-notification .cookie-buttons {
                flex-direction: column;
                gap: 5px;
            }
            
            .cookie-notification .cookie-btn {
                width: 100%;
            }
            
            .welcome-modal-header {
                padding: 20px 15px;
            }
            
            .welcome-modal-body {
                padding: 20px;
            }
            
            .welcome-modal-body li {
                font-size: 14px;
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
            <li><a href="Kabinet.php" class="active">Личный кабинет</a></li>
            <?php if ($is_logged_in): ?>
                <li><a href="my_cars.php">Мои автомобили</a></li>
                <li><a href="add_car.php">Добавить авто</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<main class="account-container" id="top-section">
    <h1 class="page-title">Личный кабинет 
        <?php if ($is_logged_in && $is_admin): ?>
            <span class="admin-badge">ADMIN</span>
        <?php elseif ($is_logged_in): ?>
            <span class="user-badge">USER</span>
        <?php endif; ?>
    </h1>
    
    <!-- Сообщения -->
    <?php if ($message): ?>
        <div class="message <?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    
    <?php if (!$is_logged_in): ?>
        <!-- Секция авторизации -->
        <div class="auth-section" id="auth-section">
            <div class="auth-tabs">
                <button class="tab-button active" data-tab="login">Вход</button>
                <button class="tab-button" data-tab="register">Регистрация</button>
            </div>
            
            <div class="auth-forms">
                <div class="auth-form-container">
                    <!-- Форма входа -->
                    <form class="auth-form active" id="login-form" method="POST" action="auth.php">
                        <input type="hidden" name="action" value="login">
                        <h2 class="form-title">Вход в аккаунт</h2>
                        
                        <div class="form-group">
                            <label for="login-email">Электронная почта</label>
                            <input type="email" id="login-email" name="email" placeholder="example@mail.ru" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="login-password">Пароль</label>
                            <input type="password" id="login-password" name="password" placeholder="Введите пароль" required>
                        </div>
                        
                        <div class="form-options">
                            <div class="remember-me">
                                <input type="checkbox" id="remember-me" name="remember">
                                <label for="remember-me">Запомнить меня</label>
                            </div>
                            <a href="#" class="forgot-password">Забыли пароль?</a>
                        </div>
                        
                        <button type="submit" class="submit-button">Войти</button>
                        
                        <div class="auth-divider">
                            <span>Или войдите с помощью</span>
                        </div>
                        
                        <div class="social-auth">
                            <a href="#" class="social-button vk"></a>
                            <a href="#" class="social-button google"></a>
                            <a href="#" class="social-button yandex"></a>
                        </div>
                        
                        <div class="auth-switch">
                            Нет аккаунта? <a href="#" class="switch-to-register">Зарегистрироваться</a>
                        </div>
                    </form>
                    
                    <!-- Форма регистрации -->
                    <form class="auth-form" id="register-form" method="POST" action="auth.php">
                        <input type="hidden" name="action" value="register">
                        <h2 class="form-title">Регистрация аккаунта</h2>
                        
                        <div class="form-group">
                            <label for="register-name">Имя и фамилия</label>
                            <input type="text" id="register-name" name="name" placeholder="Иван Иванов" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="register-email">Электронная почта</label>
                            <input type="email" id="register-email" name="email" placeholder="example@mail.ru" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="register-phone">Телефон</label>
                            <input type="tel" id="register-phone" name="phone" placeholder="+7 (999) 999-99-99" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="register-password">Пароль</label>
                            <input type="password" id="register-password" name="password" placeholder="Придумайте пароль" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="register-confirm">Подтверждение пароля</label>
                            <input type="password" id="register-confirm" name="confirm_password" placeholder="Повторите пароль" required>
                        </div>
                        
                        <div class="form-group">
                            <input type="checkbox" id="agree-terms" name="agree_terms" required>
                            <label for="agree-terms">Я согласен с <a href="#">условиями использования</a> и <a href="#">политикой конфиденциальности</a></label>
                        </div>
                        
                        <button type="submit" class="submit-button">Зарегистрироваться</button>
                        
                        <div class="auth-divider">
                            <span>Или зарегистрируйтесь с помощью</span>
                        </div>
                        
                        <div class="social-auth">
                            <a href="#" class="social-button vk"></a>
                            <a href="#" class="social-button google"></a>
                            <a href="#" class="social-button yandex"></a>
                        </div>
                        
                        <div class="auth-switch">
                            Уже есть аккаунт? <a href="#" class="switch-to-login">Войти</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Профиль пользователя -->
        <div class="user-profile" id="user-profile">
            <div class="profile-header">
                <div class="profile-avatar" id="user-avatar">
                    <?php 
                        if ($user_data && isset($user_data['name'])) {
                            $initials = '';
                            $words = explode(' ', $user_data['name']);
                            foreach ($words as $word) {
                                $initials .= strtoupper($word[0]);
                            }
                            echo substr($initials, 0, 2);
                        } else {
                            echo '??';
                        }
                    ?>
                </div>
                <div class="profile-info">
                    <h2 id="user-name"><?php echo htmlspecialchars($user_data['name'] ?? 'Пользователь'); ?></h2>
                    <p id="user-email"><?php echo htmlspecialchars($user_data['email'] ?? 'Не указан'); ?>
                        <?php if ($is_admin): ?>
                            <span class="admin-badge">АДМИНИСТРАТОР</span>
                        <?php else: ?>
                            <span class="user-badge">ПОЛЬЗОВАТЕЛЬ</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            
            <!-- Статистика коллекции -->
            <div class="collection-stats" id="collection-stats">
                <div class="stat-card">
                    <div class="stat-value" id="total-cars"><?php echo $cars_stats['total_cars'] ?? 0; ?></div>
                    <div class="stat-label">
                        <?php echo $is_admin ? 'Всего авто' : 'Мои авто'; ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="total-value">
                        <?php 
                            if (isset($cars_stats['total_value'])) {
                                echo number_format($cars_stats['total_value'], 0, ',', ' ') . ' ₽';
                            } else {
                                echo '0 ₽';
                            }
                        ?>
                    </div>
                    <div class="stat-label">Общая стоимость</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="avg-year">
                        <?php 
                            if (isset($cars_stats['avg_year']) && $cars_stats['avg_year'] > 0) {
                                echo round($cars_stats['avg_year']);
                            } else {
                                echo '—';
                            }
                        ?>
                    </div>
                    <div class="stat-label">Средний год</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="newest-car">
                        <?php 
                            if (isset($cars_stats['newest_year']) && $cars_stats['newest_year'] > 0) {
                                echo $cars_stats['newest_year'];
                            } else {
                                echo '—';
                            }
                        ?>
                    </div>
                    <div class="stat-label">Самый новый</div>
                </div>
            </div>
            
            <div class="profile-sections">
                <div class="profile-section">
                    <h3 class="section-title">Личная информация</h3>
                    <div class="profile-data">
                        <strong>Имя:</strong> <span id="profile-name"><?php echo htmlspecialchars($user_data['name'] ?? 'Не указано'); ?></span>
                    </div>
                    <div class="profile-data">
                        <strong>Email:</strong> <span id="profile-email"><?php echo htmlspecialchars($user_data['email'] ?? 'Не указано'); ?></span>
                    </div>
                    <div class="profile-data">
                        <strong>Телефон:</strong> <span id="profile-phone"><?php echo htmlspecialchars($user_data['phone'] ?? 'Не указано'); ?></span>
                    </div>
                    <div class="profile-data">
                        <strong>Роль:</strong> <span id="profile-role">
                            <?php if ($is_admin): ?>
                                Администратор
                            <?php else: ?>
                                Пользователь
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                
                <div class="profile-section">
                    <h3 class="section-title">
                        <?php echo $is_admin ? 'Последние автомобили в системе' : 'Последние автомобили'; ?>
                    </h3>
                    <?php if (empty($recent_cars)): ?>
                        <p style="color: #7f8c8d; text-align: center; padding: 20px;">
                            <?php echo $is_admin ? 'В системе пока нет автомобилей' : 'У вас пока нет автомобилей в коллекции'; ?>
                        </p>
                    <?php else: ?>
                        <div id="recent-cars">
                            <?php foreach ($recent_cars as $car): ?>
                                <div class="recent-car">
                                    <div class="recent-car-icon">🚗</div>
                                    <div class="recent-car-info">
                                        <h4><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></h4>
                                        <p>Год: <?php echo $car['year']; ?> | Цвет: <?php echo htmlspecialchars($car['color'] ?? '—'); ?></p>
                                        <?php if ($is_admin && !empty($car['owner_name'])): ?>
                                            <p style="font-size: 12px; color: #999;">Владелец: <?php echo htmlspecialchars($car['owner_name']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="collection-actions">
                <a href="<?php echo $is_admin ? 'all_cars.php' : 'my_cars.php'; ?>" class="collection-btn">
                    <span>🚗</span> <?php echo $is_admin ? 'Все автомобили' : 'Мои автомобили'; ?>
                </a>
                <?php if ($is_admin): ?>
                    <a href="../search_user.html" class="collection-btn">
                        <span>🔍</span> Поиск
                    </a>
                    <a href="all_users.php" class="collection-btn">
                        <span>👥</span> Все пользователи
                    </a>
                    <a href="add_car.php" class="collection-btn">
                        <span>➕</span> Добавить автомобиль
                    </a>
                    <a href="register.php" class="collection-btn">
                        <span>➕</span> Добавить пользователя
                    </a>
                <?php endif; ?>
                <a href="auth.php?action=logout" class="logout-button">Выйти из аккаунта</a>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Секция для входа администраторов -->
    <?php if (!$is_logged_in): ?>
        <section class="admin-section" id="admin-section">
            <h2>🔐 Вход для администраторов</h2>
            <p style="text-align: center; color: #7f8c8d; margin-bottom: 30px;">
                Если вы администратор системы, пожалуйста, войдите с помощью этой формы
            </p>
            
            <form class="admin-login-form" method="POST" action="admin_login.php">
                <div class="admin-form-group">
                    <label for="admin-email">Электронная почта администратора</label>
                    <input type="email" id="admin-email" name="email" placeholder="admin@example.com" required>
                </div>
                
                <div class="admin-form-group">
                    <label for="admin-password">Пароль администратора</label>
                    <input type="password" id="admin-password" name="password" placeholder="Введите пароль администратора" required>
                </div>
                
                <button type="submit" class="admin-submit-button">Войти как администратор</button>
                
                <div class="admin-info">
                    <p>Для обычных пользователей используйте форму входа выше</p>
                </div>
            </form>
        </section>
    <?php endif; ?>
</main>

<!-- Футер -->
<footer class="footer">
    <div class="container">
        <h3>г. Москва, ул. Автозаводская, д. 15</h3>
        <h3>Тел.: +7 (495) 123-45-67</h3>
        <h3>Email: info@autoup.ru</h3>
    </div>
</footer>

<!-- УВЕДОМЛЕНИЕ О КУКИ (КОМПАКТНОЕ, СНИЗУ) -->
<?php if ($show_cookie_notice): ?>
    <div id="cookieNotification" class="cookie-notification">
        <h3>Использование cookie</h3>
        <p>Мы используем файлы cookie для улучшения работы сайта. Пожалуйста, сделайте выбор.</p>
        
        <div class="cookie-buttons">
            <form method="POST" id="acceptCookiesForm" style="display: inline;">
                <button type="submit" name="accept_cookies" class="cookie-btn accept">✅ Принять</button>
            </form>
            <form method="POST" id="declineCookiesForm" style="display: inline;">
                <button type="submit" name="decline_cookies" class="cookie-btn decline">❌ Отклонить</button>
            </form>
        </div>
        
        <small>Вы можете изменить решение при следующем входе</small>
    </div>
    
    <script>
    // Немедленное скрытие уведомления при клике на кнопку
    document.addEventListener('DOMContentLoaded', function() {
        const acceptForm = document.getElementById('acceptCookiesForm');
        const declineForm = document.getElementById('declineCookiesForm');
        const notification = document.getElementById('cookieNotification');
        
        if (acceptForm) {
            acceptForm.addEventListener('submit', function(e) {
                notification.style.display = 'none';
            });
        }
        
        if (declineForm) {
            declineForm.addEventListener('submit', function(e) {
                notification.style.display = 'none';
            });
        }
    });
    </script>
<?php endif; ?>

<!-- МОДАЛЬНОЕ ОКНО ПРИВЕТСТВИЯ ПРИ ПЕРВОМ ВХОДЕ -->
<?php if ($show_welcome_modal): ?>
<div id="welcomeModal" class="welcome-modal" style="display: block;">
    <div class="welcome-modal-content">
        <div class="welcome-modal-header">
            <span class="welcome-close" onclick="closeWelcomeModal()">&times;</span>
            <div class="welcome-icon">👋</div>
            <h2>С возвращением, <?php echo htmlspecialchars(explode(' ', $user_data['name'])[0]); ?>!</h2>
        </div>
        <div class="welcome-modal-body">
            <p>Мы рады видеть вас в AutoUP!</p>
            <p>В вашем личном кабинете доступно:</p>
            <ul>
                <li>🚗 Управление коллекцией автомобилей</li>
                <li>📸 Загрузка и просмотр фотографий</li>
                <li>💰 Статистика стоимости коллекции</li>
                <li>🔍 Поиск по каталогу</li>
                <?php if ($is_admin): ?>
                <li>⚡ Административные функции</li>
                <?php endif; ?>
            </ul>
            
            <?php if ($cars_stats['total_cars'] == 0): ?>
                <div style="background: #e3f2fd; padding: 15px; border-radius: 10px; margin: 20px 0;">
                    <p style="color: #1976d2; margin: 0;">
                        <strong>💡 У вас пока нет автомобилей!</strong><br>
                        Начните с добавления первого автомобиля в коллекцию.
                    </p>
                </div>
            <?php endif; ?>
            
            <div class="welcome-actions">
                <a href="add_car.php" class="welcome-btn welcome-btn-primary">➕ Добавить автомобиль</a>
                <a href="my_cars.php" class="welcome-btn welcome-btn-secondary">🚗 Моя коллекция</a>
                <?php if ($is_admin): ?>
                <a href="all_users.php" class="welcome-btn welcome-btn-secondary">👥 Пользователи</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="welcome-modal-footer">
            <small>Приятного использования AutoUP! ⭐</small>
        </div>
    </div>
</div>

<script>
// Функции для модального окна приветствия
function closeWelcomeModal() {
    const modal = document.getElementById('welcomeModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Закрытие по клику вне модального окна
window.addEventListener('click', function(event) {
    const modal = document.getElementById('welcomeModal');
    if (event.target == modal) {
        closeWelcomeModal();
    }
});

// Закрытие по клавише ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('welcomeModal');
        if (modal && modal.style.display === 'block') {
            closeWelcomeModal();
        }
    }
});

// Блокируем прокрутку страницы при открытом модальном окне
if (document.getElementById('welcomeModal')) {
    document.body.style.overflow = 'hidden';
}
</script>
<?php endif; ?>

<!-- Кнопка наверх -->
<button onclick="window.scrollTo({top: 0, behavior: 'smooth'})" class="back-to-top">↑</button>

<script>
// Переключение вкладок
document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('.tab-button');
    const authForms = document.querySelectorAll('.auth-form');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const tabId = this.getAttribute('data-tab');
            
            tabButtons.forEach(btn => btn.classList.remove('active'));
            authForms.forEach(form => form.classList.remove('active'));
            
            this.classList.add('active');
            
            const activeForm = document.getElementById(tabId + '-form');
            if (activeForm) {
                activeForm.classList.add('active');
            }
        });
    });
    
    // Переключение между формами
    const switchToRegister = document.querySelector('.switch-to-register');
    const switchToLogin = document.querySelector('.switch-to-login');
    
    if (switchToRegister) {
        switchToRegister.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector('[data-tab="register"]').click();
        });
    }
    
    if (switchToLogin) {
        switchToLogin.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector('[data-tab="login"]').click();
        });
    }
});
</script>

</body>
</html>