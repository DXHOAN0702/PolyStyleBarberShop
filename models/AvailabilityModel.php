<?php

class AvailabilityModel
{
    private PDO $pdo;

    /**
     * Khởi tạo model tính lịch trống với kết nối cơ sở dữ liệu.
     */
    public function __construct(?PDO $pdo = null)
    {
        if ($pdo === null) {
            $pdo = require __DIR__ . '/../config/database.php';
        }

        $this->pdo = $pdo;
    }

    /**
     * Tính tổng dịch vụ, lịch làm và các khung giờ còn trống của thợ.
     */
    public function getAvailableSlots(
        int $locationId,
        int $staffId,
        string $appointmentDate,
        array $serviceIds
    ): array {
        if ($serviceIds === []) {
            throw new InvalidArgumentException('Vui lòng chọn ít nhất một dịch vụ.');
        }

        $serviceIds = array_values(array_unique($serviceIds));
        $servicePlaceholders = [];
        $serviceParameters = [];
        foreach ($serviceIds as $index => $serviceId) {
            if (!is_int($serviceId) || $serviceId < 1) {
                throw new InvalidArgumentException('Mỗi service_id phải là số nguyên dương.');
            }

            $placeholder = ':service_id_' . $index;
            $servicePlaceholders[] = $placeholder;
            $serviceParameters[$placeholder] = $serviceId;
        }

        $serviceStatement = $this->pdo->prepare(
            'SELECT id, duration_minutes, price
             FROM services
             WHERE is_active = 1 AND id IN (' . implode(', ', $servicePlaceholders) . ')'
        );
        $serviceStatement->execute($serviceParameters);
        $services = $serviceStatement->fetchAll();

        if (count($services) !== count($serviceIds)) {
            throw new InvalidArgumentException('Một hoặc nhiều dịch vụ không tồn tại hoặc đã ngừng hoạt động.');
        }

        $totalDuration = 0;
        $subtotalCents = 0;
        foreach ($services as $service) {
            $totalDuration += (int) $service['duration_minutes'];
            $subtotalCents += (int) round((float) $service['price'] * 100);
        }

        $locationStatement = $this->pdo->prepare(
            'SELECT open_time, close_time
             FROM locations
             WHERE id = :location_id AND is_active = 1
             LIMIT 1'
        );
        $locationStatement->execute(['location_id' => $locationId]);
        $location = $locationStatement->fetch();
        if ($location === false) {
            throw new InvalidArgumentException('Chi nhánh không tồn tại hoặc đã ngừng hoạt động.');
        }

        $staffStatement = $this->pdo->prepare(
            "SELECT sp.id
             FROM staff_profiles AS sp
             INNER JOIN users AS u ON u.id = sp.user_id
             WHERE sp.id = :staff_id
                AND sp.location_id = :location_id
                AND sp.is_active = 1
                AND u.role = 'staff'
                AND u.status = 'active'
                AND u.deleted_at IS NULL
             LIMIT 1"
        );
        $staffStatement->execute([
            'staff_id' => $staffId,
            'location_id' => $locationId,
        ]);
        if ($staffStatement->fetch() === false) {
            throw new InvalidArgumentException('Thợ không hợp lệ tại chi nhánh đã chọn.');
        }

        $date = new DateTimeImmutable($appointmentDate, new DateTimeZone('Asia/Ho_Chi_Minh'));
        $dailyScheduleStatement = $this->pdo->prepare(
            'SELECT start_time, end_time, break_start, break_end, is_day_off
             FROM staff_schedules
             WHERE staff_id = :staff_id AND work_date = :work_date
             ORDER BY id ASC
             LIMIT 1'
        );
        $dailyScheduleStatement->execute([
            'staff_id' => $staffId,
            'work_date' => $appointmentDate,
        ]);
        $schedule = $dailyScheduleStatement->fetch();

        if ($schedule !== false && (int) $schedule['is_day_off'] === 1) {
            return [
                'total_duration' => $totalDuration,
                'subtotal' => $subtotalCents / 100,
                'slots' => [],
                'reason' => 'Thợ nghỉ ngày này',
            ];
        }

        if ($schedule === false) {
            $weeklyScheduleStatement = $this->pdo->prepare(
                'SELECT start_time, end_time, break_start, break_end
                 FROM staff_weekly_schedules
                 WHERE staff_id = :staff_id AND day_of_week = :day_of_week
                 ORDER BY id ASC
                 LIMIT 1'
            );
            $weeklyScheduleStatement->execute([
                'staff_id' => $staffId,
                'day_of_week' => (int) $date->format('w'),
            ]);
            $schedule = $weeklyScheduleStatement->fetch();
        }

        $workStartTime = $schedule === false ? $location['open_time'] : $schedule['start_time'];
        $workEndTime = $schedule === false ? $location['close_time'] : $schedule['end_time'];
        $breakStartTime = $schedule === false ? null : $schedule['break_start'];
        $breakEndTime = $schedule === false ? null : $schedule['break_end'];
        $timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
        $workStart = $this->atDate($appointmentDate, $workStartTime, $timezone);
        $workEnd = $this->atDate($appointmentDate, $workEndTime, $timezone);

        $breakStart = $breakStartTime === null
            ? null
            : $this->atDate($appointmentDate, $breakStartTime, $timezone);
        $breakEnd = $breakEndTime === null
            ? null
            : $this->atDate($appointmentDate, $breakEndTime, $timezone);

        $appointmentsStatement = $this->pdo->prepare(
            "SELECT start_time, end_time
             FROM appointments
             WHERE staff_id = :staff_id
                AND appointment_date = :appointment_date
                AND status != 'cancelled'
             ORDER BY start_time ASC"
        );
        $appointmentsStatement->execute([
            'staff_id' => $staffId,
            'appointment_date' => $appointmentDate,
        ]);
        $appointments = $appointmentsStatement->fetchAll();

        $now = new DateTimeImmutable('now', $timezone);
        $isToday = $appointmentDate === $now->format('Y-m-d');
        $slots = [];

        for ($slotStart = $workStart; $slotStart < $workEnd; $slotStart = $slotStart->modify('+30 minutes')) {
            $slotEnd = $slotStart->modify('+' . $totalDuration . ' minutes');
            if ($slotEnd > $workEnd || ($isToday && $slotStart <= $now)) {
                continue;
            }

            if (
                $breakStart !== null
                && $breakEnd !== null
                && $slotStart < $breakEnd
                && $slotEnd > $breakStart
            ) {
                continue;
            }

            $isBooked = false;
            foreach ($appointments as $appointment) {
                $appointmentStart = $this->atDate($appointmentDate, $appointment['start_time'], $timezone);
                $appointmentEnd = $this->atDate($appointmentDate, $appointment['end_time'], $timezone);

                if ($slotStart < $appointmentEnd && $slotEnd > $appointmentStart) {
                    $isBooked = true;
                    break;
                }
            }

            if (!$isBooked) {
                $slots[] = [
                    'start_time' => $slotStart->format('H:i'),
                    'end_time' => $slotEnd->format('H:i'),
                    'label' => $slotStart->format('H:i') . ' - ' . $slotEnd->format('H:i'),
                ];
            }
        }

        return [
            'total_duration' => $totalDuration,
            'subtotal' => $subtotalCents / 100,
            'slots' => $slots,
            'reason' => null,
        ];
    }

    /**
     * Tạo thời điểm từ ngày và giờ trong múi giờ của cửa hàng.
     */
    private function atDate(string $date, string $time, DateTimeZone $timezone): DateTimeImmutable
    {
        if (strlen($time) === 5) {
            $time .= ':00';
        }

        $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date . ' ' . $time, $timezone);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $dateTime === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        ) {
            throw new UnexpectedValueException('Ngày hoặc giờ lịch làm việc trong cơ sở dữ liệu không hợp lệ.');
        }

        return $dateTime;
    }
}
