<?php

namespace App;

use PDO;

class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $c): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset={$c['charset']}";
        self::$pdo = new PDO($dsn, $c['username'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return self::$pdo;
    }

    public static function pdo(): PDO
    {
        return self::$pdo;
    }
}
