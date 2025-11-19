<?php
session_start();
require_once __DIR__ . '/../db/db.php';

header('Content-Type: application/json; charset=utf-8');

$login = trim($_POST['login'] ?? '');
$password = $_POST['password'] ?? '';


if (!$login || !$password) {
    echo json_encode(['success' => false, 'error' => 'Заполните все поля']);
    exit;
}

if (strlen($login) < 4 || strlen($password) < 4) {
    echo json_encode(['success' => false, 'error' => 'Придумайте логин или пароль длиннее']);
    exit;
}

//Подключение к БД
$stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");

$stmt->execute([$login]);
if ($stmt->fetchColumn()) {
    echo json_encode(['success' => false, 'error' => 'Логин занят']);
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);


$stmt = $pdo->prepare("INSERT INTO users (login, password, role) VALUES (?, ?, 'client')");
if ($stmt->execute([$login, $hash])) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Ошибка подключения']);
}