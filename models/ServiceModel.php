<?php

class ServiceModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo === null) {
            $pdo = require __DIR__ . '/../config/database.php';
        }

        $this->pdo = $pdo;
    }

    /**
     * Lấy dịch vụ đang hoạt động; null nghĩa là lấy tất cả, mảng rỗng trả về rỗng.
     */
    public function getActiveServices(?array $serviceIds = null): array
    {
        $sql = 'SELECT id, name, description, price, duration_minutes, image_url
                FROM services
                WHERE is_active = 1';
        $parameters = [];

        if ($serviceIds !== null) {
            if ($serviceIds === []) {
                return [];
            }

            $placeholders = [];
            foreach (array_values($serviceIds) as $index => $serviceId) {
                if (is_string($serviceId) && preg_match('/^[0-9]+$/D', $serviceId) === 1) {
                    $serviceId = filter_var($serviceId, FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => 1],
                    ]);
                }

                if (!is_int($serviceId) || $serviceId < 1) {
                    throw new InvalidArgumentException('Mã dịch vụ phải là số nguyên dương.');
                }

                $placeholder = ':service_id_' . $index;
                $placeholders[] = $placeholder;
                $parameters[$placeholder] = $serviceId;
            }

            $sql .= ' AND id IN (' . implode(', ', $placeholders) . ')';
        }

        $sql .= ' ORDER BY id ASC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }
}
