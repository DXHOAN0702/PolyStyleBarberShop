<?php

class StaffModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo === null) {
            $pdo = require __DIR__ . '/../config/database.php';
        }

        $this->pdo = $pdo;
    }

    public function getActiveStaff(?int $locationId = null, ?int $serviceId = null): array
    {
        $sql = "SELECT
                    sp.id AS staff_id,
                    u.id AS user_id,
                    sp.location_id,
                    u.full_name,
                    u.avatar_url,
                    sp.title,
                    sp.bio,
                    sp.experience_years,
                    sp.rating_avg,
                    sp.rating_count
                FROM staff_profiles AS sp
                INNER JOIN users AS u ON u.id = sp.user_id
                WHERE u.role = 'staff'
                    AND u.status = 'active'
                    AND u.deleted_at IS NULL
                    AND sp.is_active = 1";
        $parameters = [];

        if ($locationId !== null) {
            $sql .= ' AND sp.location_id = :location_id';
            $parameters['location_id'] = $locationId;
        }

        if ($serviceId !== null) {
            $sql .= ' AND EXISTS (
                        SELECT 1
                        FROM staff_services AS ss
                        WHERE ss.staff_id = sp.id
                            AND ss.service_id = :service_id
                    )';
            $parameters['service_id'] = $serviceId;
        }

        $sql .= ' ORDER BY sp.id ASC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }
}
