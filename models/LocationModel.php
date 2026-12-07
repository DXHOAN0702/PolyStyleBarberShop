<?php

class LocationModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo === null) {
            $pdo = require __DIR__ . '/../config/database.php';
        }

        $this->pdo = $pdo;
    }

    public function getActiveLocations(): array
    {
        $statement = $this->pdo->query(
            'SELECT id, name, address, phone, open_time, close_time
             FROM locations
             WHERE is_active = 1
             ORDER BY id ASC'
        );

        return $statement->fetchAll();
    }
}
