<?php
// Налаштування для відображення помилок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ЗМІННІ ПІДКЛЮЧЕННЯ (як у вашій лабораторній)
$dbServername = "localhost"; // Або 127.0.0.1, якщо не спрацює
$dbUsername = "root";       // Ваш користувач
$dbPassword = "mfis"; // ВСТАВТЕ СЮДИ СВІЙ ПАРОЛЬ!
$dbName = "museum_db";


// 1. Спроба підключення з обробкою винятків
try {
    $conn = new mysqli($dbServername, $dbUsername, $dbPassword, $dbName);

    if ($conn->connect_error) {
        // Якщо помилка виникла на етапі конструктора
        throw new Exception("Помилка Connect Error: " . $conn->connect_error);
    }

    // Встановлення кодування
    $conn->set_charset("utf8mb4");

} catch (Exception $e) {
    die("❌ КРИТИЧНА ПОМИЛКА БАЗИ ДАНИХ: " . $e->getMessage() .
        "<br>Перевірте: 1. Чи запущений MySQL. 2. Чи вірний пароль у db_connect.php.");
}
?>