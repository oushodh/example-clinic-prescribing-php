<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Db
{
    public static function open(string $path): PDO
    {
        $pdo = new PDO('sqlite:' . $path, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        // A prescription is your own record: a line keeps the uuid, the name as shown that day and the doctor's words.
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS prescriptions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                patient_ref TEXT NOT NULL,
                created_at TEXT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS prescription_lines (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                prescription_id INTEGER NOT NULL REFERENCES prescriptions(id),
                oushodh_uuid TEXT NOT NULL,
                product_name TEXT NOT NULL,
                dose TEXT NOT NULL,
                directions TEXT NOT NULL
            );
        SQL);

        return $pdo;
    }
}
