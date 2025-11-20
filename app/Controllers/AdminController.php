<?php

namespace app\Controllers;

use app\Controllers\Controller;

class AdminController extends Controller
{
    public function index(): void
    {
        if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            $this->redirect('/auth/login');
            
            return;
        }
        $this->view('admin');
    }
}