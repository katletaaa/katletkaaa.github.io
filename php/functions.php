<?php

require_once 'config.php';

function registerUser($name, $email, $phone, $password) {
    global $pdo;
    
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password) 
                          VALUES (?, ?, ?, ?)");
    return $stmt->execute([$name, $email, $phone, $hashed_password]);
}

function loginUser($email, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        return true;
    }
    return false;
}

function addCar($userId, $brand, $model, $year, $color, $engine, $power, $transmission, $mileage, $price) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO cars (user_id, brand, model, year, color, engine_volume, power, transmission, mileage, price) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$userId, $brand, $model, $year, $color, $engine, $power, $transmission, $mileage, $price]);
}

function getUserCars($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM cars WHERE user_id = ? ORDER BY added_date DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function deleteCar($carId, $userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("DELETE FROM cars WHERE id = ? AND user_id = ?");
    return $stmt->execute([$carId, $userId]);
}
?>