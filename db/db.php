<?php

$servername = "MySQL-8.0";
$username = "root";
$password = "";
$dbname = "task_db";

try {
    
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {

    die("Ошибка подключения: " . $e->getMessage());

}
