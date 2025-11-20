<?php

namespace app\Models;

use app\Core\Database;
use PDO;

class Task
{
    private static function db(): PDO
    {
        return Database::getInstance()->getConnection();
    }

    public static function create(int $user_id, string $description): void
    {
        $sql = "INSERT INTO tasks (user_id, description) VALUES (?, ?)";
        $stmt = self::db()->prepare($sql);
        $stmt->execute([$user_id, $description]);
    }

    public static function listClient(int $user_id, string $search = ''): array
    {
        $like = $search !== '' ? '%' . $search . '%' : '%';

        $sql = "SELECT id, description, status, created_at, updated_at, admin_response
                FROM tasks 
                WHERE user_id = ? 
                  AND (description LIKE ? OR admin_response LIKE ?)
                ORDER BY id DESC";

        $stmt = self::db()->prepare($sql);
        $stmt->execute([$user_id, $like, $like]);

        return $stmt->fetchAll();
    }

    public static function listAdmin(string $search = ''): array
    {
        $like = $search !== '' ? '%' . $search . '%' : '%';

        $sql = "SELECT t.id, t.description, t.status, t.created_at, t.updated_at, t.admin_response, u.login AS userlogin, GROUP_CONCAT(tag.name) AS tags
                FROM tasks t
                LEFT JOIN users u ON t.user_id = u.id
                LEFT JOIN task_tags tt ON t.id = tt.task_id
                LEFT JOIN tags tag ON tt.tag_id = tag.id
                WHERE u.login LIKE ? OR t.description LIKE ? OR t.admin_response LIKE ?
                GROUP BY t.id 
                ORDER BY t.id DESC";

        $stmt = self::db()->prepare($sql);
        $stmt->execute([$like, $like, $like]);

        $tasks = $stmt->fetchAll();

        foreach ($tasks as &$task) {
            $task['tags'] = $task['tags'] ?? '';
        }

        return $tasks;
    }

    public static function updateAdmin($id, string $status, ?string $response): void
    {
        $sql = "UPDATE tasks 
                SET status = ?, 
                    admin_response = ?, 
                    updated_at = NOW() 
                WHERE id = ?";

        $stmt = self::db()->prepare($sql);
        $stmt->execute([$status, $response ?? null, $id]);
    }

    public static function addTag(int $task_id, string $tag_name): void
    {
        $tag_name = trim($tag_name);
        if ($tag_name === '') return;

        $stmt = self::db()->prepare("SELECT id FROM tags WHERE name = ?");
        $stmt->execute([$tag_name]);
        $tag_id = $stmt->fetchColumn();

        if (!$tag_id) {
            $stmt = self::db()->prepare("INSERT INTO tags (name) VALUES (?)");
            $stmt->execute([$tag_name]);
            $tag_id = self::db()->lastInsertId();
        }

        $stmt = self::db()->prepare("INSERT IGNORE INTO task_tags (task_id, tag_id) VALUES (?, ?)");
        $stmt->execute([$task_id, $tag_id]);
    }

    public static function removeTag(int $task_id, string $tag_name): void
    {
        $stmt = self::db()->prepare("
            DELETE tt FROM task_tags tt
            JOIN tags t ON tt.tag_id = t.id
            WHERE tt.task_id = ? AND t.name = ?
        ");
        $stmt->execute([$task_id, $tag_name]);
    }

    public static function listTags(): array
    {
        $stmt = self::db()->query("SELECT name FROM tags ORDER BY name");
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}