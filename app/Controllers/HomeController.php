<?php

namespace app\Controllers;

use app\Controllers\Controller;

class HomeController extends Controller
{
    public function index(): void
    {
        if (empty($_SESSION['user_id'])) {
            $this->redirect('/auth/login');
            
            return;
        }
        $this->redirect($_SESSION['role'] === 'admin' ? '/admin' : '/client');
    }
}