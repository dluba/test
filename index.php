<?php

require __DIR__ . '/vendor/autoload.php';
session_start();
if (empty($_SESSION['user_id'])) {
    header("Location: verification/login.html"); exit;
}
header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin/admin.php' : 'client/client.php'));
exit;