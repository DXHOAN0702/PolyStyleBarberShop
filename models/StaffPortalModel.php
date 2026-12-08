<?php

require_once __DIR__ . '/../helpers/response.php';

class StaffPortalModel
{
    private PDO $pdo;

    /**
     * Khởi tạo model khu vực nhân viên.
     */
    public function __construct(?PDO $pdo = null)
    {
        if ($pdo === null) {
            $pdo = require __DIR__ . '/../config/database.php';
        }

        $this->pdo = $pdo;
    }

    /**
     * Tìm staff_profiles.id của tài khoản nhân viên đang đăng nhập.
     */
    public function getStaffIdForUser(int $userId): int
    {
        $statement = $this->pdo->prepare(
            "SELECT sp.id
             FROM staff_profiles AS sp
             INNER JOIN users AS u ON u.id = sp.user_id
             WHERE sp.user_id = :user_id
                AND sp.is_active = 1
                AND u.role = 'staff'
                AND u.status = 'active'
                AND u.deleted_at IS NULL
             LIMIT 1"
        );
        $statement->execute(['user_id' => $userId]);
        $staffId = $statement->fetchColumn();

        if ($staffId === false) {
            throw new InvalidArgumentException('Không tìm thấy hồ sơ nhân viên đang hoạt động.');
        }

        return (int) $staffId;
    }

    /**
     * Lấy lịch hẹn của thợ theo ngày và trạng thái, kèm khách cùng các dịch vụ.
     */
    public function getAppointments(int $staffId, ?string $appointmentDate = null, ?string $status = null): array
    {
        if ($appointmentDate === null) {
            $appointmentDate = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
        } elseif (!isValidDateYmd($appointmentDate)) {
            throw new InvalidArgumentException('appointment_date phải đúng định dạng Y-m-d.');
        }

        if ($status !== null && !in_array($status, self::appointmentStatuses(), true)) {
            throw new InvalidArgumentException('status không hợp lệ.');
        }

        $sql = 'SELECT
                    a.id AS appointment_id,
                    a.customer_id,
                    a.guest_name,
                    a.guest_phone,
                    a.location_id,
                    a.appointment_date,
                    a.start_time,
                    a.end_time,
                    a.subtotal,
                    a.discount_amount,
                    a.total_price,
                    a.commission_amount,
                    a.status,
                    a.notes,
                    COALESCE(c.full_name, a.guest_name) AS customer_name,
                    COALESCE(c.phone, a.guest_phone) AS customer_phone,
                    l.name AS location_name
                FROM appointments AS a
                LEFT JOIN users AS c ON c.id = a.customer_id
                INNER JOIN locations AS l ON l.id = a.location_id
                WHERE a.staff_id = :staff_id
                    AND a.appointment_date = :appointment_date';
        $parameters = [
            'staff_id' => $staffId,
            'appointment_date' => $appointmentDate,
        ];

        if ($status !== null) {
            $sql .= ' AND a.status = :status';
            $parameters['status'] = $status;
        }

        $sql .= ' ORDER BY a.start_time ASC, a.id ASC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $this->attachServices($statement->fetchAll());
    }

    /**
     * Chuyển trạng thái lịch hẹn của thợ theo các bước cho phép và ghi lịch sử.
     */
    public function updateAppointmentStatus(int $staffId, int $appointmentId, string $newStatus): array
    {
        if (!in_array($newStatus, self::appointmentStatuses(), true)) {
            throw new InvalidArgumentException('Trạng thái lịch hẹn không hợp lệ.');
        }

        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'SELECT status
                 FROM appointments
                 WHERE id = :appointment_id AND staff_id = :staff_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $statement->execute([
                'appointment_id' => $appointmentId,
                'staff_id' => $staffId,
            ]);
            $currentStatus = $statement->fetchColumn();

            if ($currentStatus === false) {
                throw new InvalidArgumentException('Không tìm thấy lịch hẹn của nhân viên này.');
            }

            $allowedTransitions = [
                'pending' => ['confirmed'],
                'confirmed' => ['in_progress', 'no_show'],
                'in_progress' => ['completed', 'no_show'],
                'completed' => [],
                'cancelled' => [],
                'no_show' => [],
            ];
            if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
                throw new InvalidArgumentException('Không thể chuyển trạng thái lịch hẹn theo yêu cầu.');
            }

            $updateStatement = $this->pdo->prepare(
                'UPDATE appointments SET status = :new_status WHERE id = :appointment_id'
            );
            $updateStatement->execute([
                'new_status' => $newStatus,
                'appointment_id' => $appointmentId,
            ]);

            $historyStatement = $this->pdo->prepare(
                'INSERT INTO appointment_status_history (appointment_id, old_status, new_status)
                 VALUES (:appointment_id, :old_status, :new_status)'
            );
            $historyStatement->execute([
                'appointment_id' => $appointmentId,
                'old_status' => $currentStatus,
                'new_status' => $newStatus,
            ]);

            $this->pdo->commit();

            return [
                'appointment_id' => $appointmentId,
                'old_status' => $currentStatus,
                'new_status' => $newStatus,
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Tổng hợp lịch hoàn tất và doanh thu/hoa hồng theo ngày hoặc tháng.
     */
    public function getStats(int $staffId, ?string $date = null, ?string $month = null): array
    {
        if ($date !== null && $month !== null) {
            throw new InvalidArgumentException('Chỉ chọn date hoặc month.');
        }

        $where = "staff_id = :staff_id AND status = 'completed'";
        $parameters = ['staff_id' => $staffId];

        if ($month !== null) {
            if (!preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D', $month)) {
                throw new InvalidArgumentException('month phải đúng định dạng Y-m.');
            }
            $start = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
            $where .= ' AND appointment_date >= :start_date AND appointment_date < :end_date';
            $parameters['start_date'] = $start->format('Y-m-d');
            $parameters['end_date'] = $start->modify('+1 month')->format('Y-m-d');
        } else {
            if ($date === null) {
                $date = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
            } elseif (!isValidDateYmd($date)) {
                throw new InvalidArgumentException('date phải đúng định dạng Y-m-d.');
            }
            $where .= ' AND appointment_date = :appointment_date';
            $parameters['appointment_date'] = $date;
        }

        $statement = $this->pdo->prepare(
            'SELECT
                COUNT(*) AS completed_count,
                COALESCE(SUM(total_price), 0) AS total_price,
                COALESCE(SUM(commission_amount), 0) AS commission_amount
             FROM appointments
             WHERE ' . $where
        );
        $statement->execute($parameters);
        $stats = $statement->fetch();
        $stats['completed_count'] = (int) $stats['completed_count'];

        return $stats;
    }

    /**
     * Lấy lịch làm việc tuần của thợ.
     */
    public function getWeeklySchedules(int $staffId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, day_of_week, start_time, end_time, break_start, break_end
             FROM staff_weekly_schedules
             WHERE staff_id = :staff_id
             ORDER BY day_of_week ASC'
        );
        $statement->execute(['staff_id' => $staffId]);

        return $statement->fetchAll();
    }

    /**
     * Thêm hoặc cập nhật giờ làm và giờ nghỉ của một ngày trong tuần.
     */
    public function saveWeeklySchedule(int $staffId, array $data): array
    {
        $dayOfWeek = $data['day_of_week'] ?? null;
        if (!isPositiveOrZeroInteger($dayOfWeek) || (int) $dayOfWeek > 6) {
            throw new InvalidArgumentException('day_of_week phải nằm trong khoảng 0 đến 6.');
        }

        [$startTime, $endTime, $breakStart, $breakEnd] = $this->validateScheduleTimes($data);
        $statement = $this->pdo->prepare(
            'INSERT INTO staff_weekly_schedules (
                staff_id, day_of_week, start_time, end_time, break_start, break_end
             ) VALUES (
                :staff_id, :day_of_week, :start_time, :end_time, :break_start, :break_end
             )
             ON DUPLICATE KEY UPDATE
                start_time = VALUES(start_time),
                end_time = VALUES(end_time),
                break_start = VALUES(break_start),
                break_end = VALUES(break_end)'
        );
        $statement->execute([
            'staff_id' => $staffId,
            'day_of_week' => (int) $dayOfWeek,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'break_start' => $breakStart,
            'break_end' => $breakEnd,
        ]);

        return ['day_of_week' => (int) $dayOfWeek];
    }

    /**
     * Lấy các lịch làm việc theo ngày của thợ trong một khoảng ngày.
     */
    public function getDailySchedules(int $staffId, ?string $startDate = null, ?string $endDate = null): array
    {
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
        $startDate = $startDate ?? $today;
        $endDate = $endDate ?? (new DateTimeImmutable($today))->modify('+30 days')->format('Y-m-d');

        if (!isValidDateYmd($startDate) || !isValidDateYmd($endDate) || $startDate > $endDate) {
            throw new InvalidArgumentException('Khoảng ngày lịch làm việc không hợp lệ.');
        }

        $statement = $this->pdo->prepare(
            'SELECT id, work_date, start_time, end_time, break_start, break_end, is_day_off, note
             FROM staff_schedules
             WHERE staff_id = :staff_id
                AND work_date BETWEEN :start_date AND :end_date
             ORDER BY work_date ASC'
        );
        $statement->execute([
            'staff_id' => $staffId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        return $statement->fetchAll();
    }

    /**
     * Thêm hoặc cập nhật lịch làm việc cho một ngày cụ thể.
     */
    public function saveDailySchedule(int $staffId, array $data): array
    {
        $workDate = $data['work_date'] ?? null;
        if (!isValidDateYmd($workDate)) {
            throw new InvalidArgumentException('work_date phải đúng định dạng Y-m-d.');
        }

        $isDayOff = $this->toBooleanFlag($data['is_day_off'] ?? null, 'is_day_off');
        if ($isDayOff === 1) {
            $startTime = '08:30:00';
            $endTime = '21:00:00';
            $breakStart = null;
            $breakEnd = null;
        } else {
            [$startTime, $endTime, $breakStart, $breakEnd] = $this->validateScheduleTimes($data);
        }

        $note = $data['note'] ?? null;
        if ($note !== null && (!is_string($note) || mb_strlen($note, 'UTF-8') > 255)) {
            throw new InvalidArgumentException('note không được vượt quá 255 ký tự.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO staff_schedules (
                staff_id, work_date, start_time, end_time, break_start, break_end, is_day_off, note
             ) VALUES (
                :staff_id, :work_date, :start_time, :end_time, :break_start, :break_end, :is_day_off, :note
             )
             ON DUPLICATE KEY UPDATE
                start_time = VALUES(start_time),
                end_time = VALUES(end_time),
                break_start = VALUES(break_start),
                break_end = VALUES(break_end),
                is_day_off = VALUES(is_day_off),
                note = VALUES(note)'
        );
        $statement->execute([
            'staff_id' => $staffId,
            'work_date' => $workDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'break_start' => $breakStart,
            'break_end' => $breakEnd,
            'is_day_off' => $isDayOff,
            'note' => $note,
        ]);

        return ['work_date' => $workDate, 'is_day_off' => $isDayOff];
    }

    /**
     * Gắn danh sách dịch vụ đã đặt vào từng lịch hẹn.
     */
    private function attachServices(array $appointments): array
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

        $statement = $this->pdo->prepare(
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

    /**
     * Kiểm tra khung giờ và giờ nghỉ của một lịch làm việc.
     */
    private function validateScheduleTimes(array $data): array
    {
        $startTime = $data['start_time'] ?? null;
        $endTime = $data['end_time'] ?? null;
        if (!isValidTime($startTime) || !isValidTime($endTime)) {
            throw new InvalidArgumentException('start_time và end_time phải đúng định dạng H:i hoặc H:i:s.');
        }

        $startTime = $this->normalizeTime($startTime);
        $endTime = $this->normalizeTime($endTime);
        if ($startTime >= $endTime) {
            throw new InvalidArgumentException('end_time phải sau start_time.');
        }

        $breakStart = $data['break_start'] ?? null;
        $breakEnd = $data['break_end'] ?? null;
        if (($breakStart === null || $breakStart === '') && ($breakEnd === null || $breakEnd === '')) {
            return [$startTime, $endTime, null, null];
        }

        if (!isValidTime($breakStart) || !isValidTime($breakEnd)) {
            throw new InvalidArgumentException('break_start và break_end phải cùng hợp lệ.');
        }
        $breakStart = $this->normalizeTime($breakStart);
        $breakEnd = $this->normalizeTime($breakEnd);
        if ($breakStart < $startTime || $breakEnd > $endTime || $breakStart >= $breakEnd) {
            throw new InvalidArgumentException('Giờ nghỉ phải nằm trong ca làm việc.');
        }

        return [$startTime, $endTime, $breakStart, $breakEnd];
    }

    /**
     * Chuyển giờ hợp lệ về định dạng H:i:s để lưu vào MySQL.
     */
    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time . ':00' : $time;
    }

    /**
     * Chuyển cờ ngày nghỉ từ request về số 0 hoặc 1.
     */
    private function toBooleanFlag(mixed $value, string $field): int
    {
        if ($value === true || $value === 1 || $value === '1') {
            return 1;
        }
        if ($value === false || $value === 0 || $value === '0') {
            return 0;
        }

        throw new InvalidArgumentException($field . ' phải là 0 hoặc 1.');
    }

    /**
     * Xác định các trạng thái lịch hẹn hợp lệ trong schema.
     */
    private static function appointmentStatuses(): array
    {
        return ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show'];
    }

    /**
     * Chấp nhận số nguyên không âm từ request.
     */
    private function isPositiveOrZeroInteger(mixed $value): bool
    {
        if (is_int($value)) {
            return $value >= 0;
        }

        return is_string($value) && preg_match('/^[0-9]+$/D', $value) === 1;
    }
}
