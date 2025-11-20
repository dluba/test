<?php

namespace app\Models;

use app\Core\Database;
use PDO;

class User
{
    private static function db(): PDO
    {
        return Database::getInstance()->getConnection();
    }

    public static function findByLogin(string $login): ?array
    {
        $stmt = self::db()->prepare("SELECT id, login, password, role FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public static function create(string $login, string $hashedPassword): bool
    {
        $stmt = self::db()->prepare("INSERT INTO users (login, password, role) VALUES (?, ?, 'client')");

        return $stmt->execute([$login, $hashedPassword]);
    }

    public static function loginExists(string $login): bool
    {
        $stmt = self::db()->prepare("SELECT 1 FROM users WHERE login = ?");
        $stmt->execute([$login]);
        
        return $stmt->fetchColumn() !== false;
    }
}