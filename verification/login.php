<?php

session_start();

require_once __DIR__ . '/../db/db.php';

header('Content-Type: application/json; charset=utf-8');

$login = trim($_POST['login'] ?? '');
$password = $_POST['password'] ?? '';

if (!$login || !$password) {
    echo json_encode(['success' => false, 'error' => 'Заполните пустые поля']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, login, password, role FROM users WHERE login = ?");
$stmt->execute([$login]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['userlogin'] = $user['login'];
    $_SESSION['role'] = $user['role'];
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Неверный логин или пароль']);
}