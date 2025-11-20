<?php

namespace app\Controllers;

use app\Controllers\Controller;
use app\Models\Task;

class TaskController extends Controller
{
    public function index(): void
    {
        $this->authRequired();

        $this->view('client');
    }

    public function store(): void
    {
        $this->authRequired();

        $this->roleRequired('client');

        $description = trim($_POST['description'] ?? '');
        if ($description === '') {
            $this->json(['success' => false, 'error' => 'Опишите проблему']);
        }

        Task::create($_SESSION['user_id'], $description);

        $this->json(['success' => true, 'message' => 'Заявка создана']);
    }

    public function taskClient(): void
    {
        $this->authRequired();

        $search = $_GET['search'] ?? '';
        $tasks = Task::listClient($_SESSION['user_id'], $search);

        $this->json($tasks);
    }

    public function taskAll(): void
    {
        $this->roleRequired('admin');

        $search = $_GET['search'] ?? '';
        $tasks = Task::listAdmin($search);

        $this->json($tasks);
    }

    public function update(): void
    {
        $this->roleRequired('admin');

        $id = $_POST['task_id'] ?? null;
        $status = $_POST['status'] ?? '';
        $response = $_POST['admin_response'] ?? '';

        if (!$id || !in_array($status, ['ToDo', 'InProgress', 'Ready For  View', 'Done'])) {
            $this->json(['success' => false, 'error' => 'Неверные данные']);
        }

        Task::updateAdmin($id, $status, $response);

        $this->json(['success' => true]);
    }

    public function addTag(): void
    {
        $this->roleRequired('admin');

        $this->tagAction('add');
    }

    public function removeTag(): void
    {
        $this->roleRequired('admin');

        $this->tagAction('remove');
    }

    public function tags(): void
    {
        $this->roleRequired('admin');

        $this->json(Task::listTags());
    }

    private function tagAction(string $operation): void
    {
        $id  = $_POST['task_id'] ?? null;
        $tag = trim($_POST['tag'] ?? '');

        if (!$id || !$tag) {
            $this->json(['success' => false, 'error' => 'Неверные данные']);
        }

        if ($operation === 'add') {
            Task::addTag($id, $tag);
        } else {
            Task::removeTag($id, $tag);
        }

        $this->json(['success' => true]);
    }

    private function authRequired(): void
    {
        if (empty($_SESSION['user_id'])) {
            $this->json(['success' => false, 'error' => 'Требуется авторизация']);
        }
    }

    private function roleRequired(string $role): void
    {
        $this->authRequired();
        
        if ($_SESSION['role'] !== $role) {
            $this->json(['success' => false, 'error' => 'Доступ запрещён']);
        }
    }
}