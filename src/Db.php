<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Db
{
    /** Opens the SQLite file (or ':memory:'), creates the tables, and adds one prescription when it is new. */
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

        if ($pdo->query('SELECT COUNT(*) FROM prescriptions')->fetchColumn() === 0) {
            $pdo->prepare('INSERT INTO prescriptions (patient_ref, created_at) VALUES (?, ?)')->execute(['PT-0001', gmdate('Y-m-d\TH:i:s\Z')]);
            $pdo->prepare('INSERT INTO prescription_lines (prescription_id, oushodh_uuid, product_name, dose, directions) VALUES (1, ?, ?, ?, ?)')
                ->execute(['01a1ba6f-f4d6-7143-ac84-9376f520eef8', 'Napa 500 mg Tablet', 'The doctor writes the dose here.', 'The doctor writes the directions here.']);
        }

        return $pdo;
    }
}
