<?php

namespace app\Controllers;

use app\Controllers\Controller;
use app\Models\User;

class AuthController extends Controller
{

    public function showLogin(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->redirect('/');
        }

        $this->view('auth/login');
    }

    public function showRegister(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->redirect('/');
        }

        $this->view('auth/register');
    }
    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'error' => 'Метод не разрешён']);
        }

        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($login) || empty($password)) {
            $this->json(['success' => false, 'error' => 'Заполните все поля']);
        }

        $user = User::findByLogin($login);

        if (!$user || !password_verify($password, $user['password'])) {
            $this->json(['success' => false, 'error' => 'Неверный логин или пароль']);
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['userlogin'] = $user['login'];
        $_SESSION['role'] = $user['role'];

        $this->json(['success' => true]);
    }

    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'error' => 'Метод не разрешён']);
        }

        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        if (strlen($login) < 4 || strlen($password) < 4) {
            $this->json(['success' => false, 'error' => 'Минимум 4 символа']);
        }

        if (User::loginExists($login)) {
            $this->json(['success' => false, 'error' => 'Логин занят']);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        if (User::create($login, $hash)) {
            $this->json(['success' => true]);
        } else {
            $this->json(['success' => false, 'error' => 'Ошибка регистрации']);
        }
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        $this->redirect('/auth/login');
    }
}