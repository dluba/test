<?php
session_start();
require_once __DIR__ . '/../db/db.php';

header('Content-Type: application/json; charset=utf-8');

function json($data)
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    json(['success' => false, 'error' => 'Войдите в систему']);
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {

        //client
        case 'create':
            if ($_SESSION['role'] !== 'client') {
                json(['success' => false, 'error' => 'Доступ запрещён']);
            }
            $description = $_POST['description'] ?? '';
            if (!$description) json(['success' => false, 'error' => 'Описание проблемы...']);

            $stmt = $pdo->prepare("INSERT INTO tasks (user_id, description) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $description]);
            json(['success' => true]);
            break;

        case 'list_client':
            $search = $_POST['search'] ?? '';
            $sql = "SELECT t.id, t.description, t.status, t.created_at, t.updated_at, t.admin_response
            FROM tasks t
            WHERE t.user_id = ?
              AND (? = '' OR t.description LIKE ? OR t.admin_response LIKE ?)
            ORDER BY t.id DESC";

            $stmt = $pdo->prepare($sql);
            $like = $search !== '' ? '%' . $search . '%' : '';
            $stmt->execute([$_SESSION['user_id'], $search, $like, $like]);

            json($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        //admin
        case 'list_admin':
            if ($_SESSION['role'] !== 'admin') {
                json(['success' => false, 'error' => 'Доступ запрещён']);
            }

            $search = $_POST['search'] ?? '';
            $sql = "SELECT t.id, t.description, t.status, t.created_at, t.updated_at,
                   t.admin_response,
                   u.login AS userlogin,
                   GROUP_CONCAT(tag.name) AS tags
            FROM tasks t
            LEFT JOIN users u ON t.user_id = u.id
            LEFT JOIN task_tags tt ON t.id = tt.task_id
            LEFT JOIN tags tag ON tt.tag_id = tag.id
            WHERE (? = '' OR t.description LIKE ? OR u.login LIKE ?)
            GROUP BY t.id
            ORDER BY t.id DESC";

            $stmt = $pdo->prepare($sql);
            $like = $search !== '' ? '%' . $search . '%' : '';
            $stmt->execute([$search, $like, $like]);

            $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($tasks as &$t) {
                $t['tags'] = $t['tags'] ?: '';
            }
            json($tasks);
            break;

        case 'get':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) json(['success' => false, 'error' => 'Нет ID']);

            $sql = "SELECT t.*, u.login AS userlogin,
                           GROUP_CONCAT(tag.name) AS tags
                    FROM tasks t
                    LEFT JOIN users u ON t.user_id = u.id
                    LEFT JOIN task_tags tt ON t.id = tt.task_id
                    LEFT JOIN tags tag ON tt.tag_id = tag.id
                    WHERE t.id = ?
                    GROUP BY t.id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            $task = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$task) json(['success' => false, 'error' => 'Обращение не найдено']);
            if ($_SESSION['role'] === 'client' && $task['user_id'] != $_SESSION['user_id']) {
                json(['success' => false, 'error' => 'Доступ запрещён']);
            }

            $task['tags'] = $task['tags'] ?: '';
            json($task);
            break;

        case 'update_admin':
            if ($_SESSION['role'] !== 'admin') json(['success' => false, 'error' => 'Доступ запрещён']);
            $id = (int)($_POST['task_id'] ?? 0);
            $status = $_POST['status'] ?? '';
            $response = trim($_POST['admin_response'] ?? '');

            $allowed = ['ToDo', 'InProgress', 'Ready For Review', 'Done'];
            if (!$id || !in_array($status, $allowed)) {
                json(['success' => false, 'error' => 'Ошибка данных']);
            }

            $stmt = $pdo->prepare("UPDATE tasks SET status = ?, admin_response = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $response ?: null, $id]);
            json(['success' => true]);
            break;

        case 'add_tag':
            if ($_SESSION['role'] !== 'admin') {
                json(['success' => false, 'error' => 'Доступ запрещён']);
            }

            $task_id = (int)($_POST['task_id'] ?? 0);
            $tag_name = trim($_POST['tag'] ?? '');
            if (!$task_id || !$tag_name) {
                json(['success' => false, 'error' => 'Ошибка данных']);
            }
            
            $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
            $stmt->execute([$tag_name]);
            $tag_id = $stmt->fetchColumn();

            if (!$tag_id) {
                $stmt = $pdo->prepare("INSERT INTO tags (name) VALUES (?)");
                $stmt->execute([$tag_name]);
                $tag_id = $pdo->lastInsertId();
            }

            $stmt = $pdo->prepare("INSERT IGNORE INTO task_tags (task_id, tag_id) VALUES (?, ?)");
            $stmt->execute([$task_id, $tag_id]);

            json(['success' => true]);
            break;

        case 'remove_tag':
            if ($_SESSION['role'] !== 'admin') json(['success' => false, 'error' => 'Доступ запрещён']);
            $task_id = (int)($_POST['task_id'] ?? 0);
            $tag_name = trim($_POST['tag'] ?? '');
            if (!$task_id || !$tag_name) json(['success' => false, 'error' => 'Ошибка данных']);

            $stmt = $pdo->prepare("DELETE tt FROM task_tags tt
                                   JOIN tags tag ON tt.tag_id = tag.id
                                   WHERE tt.task_id = ? AND tag.name = ?");
            $stmt->execute([$task_id, $tag_name]);

            json(['success' => true]);
            break;

        case 'list_tags':
            if ($_SESSION['role'] !== 'admin') {
                json(['success' => false, 'error' => 'Доступ запрещён']);
            }
            $stmt = $pdo->query("SELECT id, name FROM tags ORDER BY name ASC");
            json($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        default:
            json(['success' => false, 'error' => 'Неизвестное действие']);
    }
} catch (Exception $e) {
    json(['success' => false, 'error' => 'Ошибка: ' . $e->getMessage()]);
}
