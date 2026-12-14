<?php

/**
 * Gắn danh sách dịch vụ đã đặt vào các lịch hẹn.
 *
 * @param array<int, array<string, mixed>> $appointments
 * @return array<int, array<string, mixed>>
 */
function attachAppointmentServices(PDO $pdo, array $appointments): array
{
    if ($appointments === []) {
        return [];
    }

    $placeholders = [];
    $parameters = [];
    foreach ($appointments as $index => $appointment) {
        $placeholder = ':appointment_id_' . $index;
        $placeholders[] = $placeholder;
        $parameters[$placeholder] = $appointment['appointment_id'];
    }

    $statement = $pdo->prepare(
        'SELECT
            aps.appointment_id,
            aps.service_id,
            s.name AS service_name,
            aps.price_at_booking,
            aps.duration_at_booking
         FROM appointment_services AS aps
         LEFT JOIN services AS s ON s.id = aps.service_id
         WHERE aps.appointment_id IN (' . implode(', ', $placeholders) . ')
         ORDER BY aps.id ASC'
    );
    $statement->execute($parameters);
    $servicesByAppointment = [];
    foreach ($statement->fetchAll() as $service) {
        $servicesByAppointment[(int) $service['appointment_id']][] = [
            'service_id' => (int) $service['service_id'],
            'name' => $service['service_name'],
            'price_at_booking' => $service['price_at_booking'],
            'duration_at_booking' => (int) $service['duration_at_booking'],
        ];
    }

    foreach ($appointments as &$appointment) {
        $appointment['services'] = $servicesByAppointment[(int) $appointment['appointment_id']] ?? [];
    }
    unset($appointment);

    return $appointments;
}
