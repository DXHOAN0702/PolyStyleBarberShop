<?php

require_once __DIR__ . '/../helpers/response.php';

class AppointmentModel
{
    private PDO $pdo;

    /**
     * Khởi tạo model lịch hẹn với kết nối cơ sở dữ liệu.
     */
    public function __construct(?PDO $pdo = null)
    {
        if ($pdo === null) {
            $pdo = require __DIR__ . '/../config/database.php';
        }

        $this->pdo = $pdo;
    }

    /**
     * Tạo lịch hẹn cùng dịch vụ, trạng thái và lượt dùng khuyến mãi trong một transaction.
     */
    public function createBooking(array $data): array
    {
        $booking = $this->validateBookingData($data);
        $this->pdo->beginTransaction();

        try {
            $locationStatement = $this->pdo->prepare(
                'SELECT id
                 FROM locations
                 WHERE id = :location_id AND is_active = 1
                 LIMIT 1'
            );
            $locationStatement->execute(['location_id' => $booking['location_id']]);
            if ($locationStatement->fetchColumn() === false) {
                throw new InvalidArgumentException('Chi nhánh không tồn tại hoặc đã ngừng hoạt động.');
            }

            // Serialize bookings per staff member, including when no conflicting row exists yet.
            $staffStatement = $this->pdo->prepare(
                "SELECT sp.commission_rate
                 FROM staff_profiles AS sp
                 INNER JOIN users AS u ON u.id = sp.user_id
                 WHERE sp.id = :staff_id
                    AND sp.location_id = :location_id
                    AND sp.is_active = 1
                    AND u.role = 'staff'
                    AND u.status = 'active'
                    AND u.deleted_at IS NULL
                 FOR UPDATE"
            );
            $staffStatement->execute([
                'staff_id' => $booking['staff_id'],
                'location_id' => $booking['location_id'],
            ]);
            $staff = $staffStatement->fetch();
            if ($staff === false) {
                throw new InvalidArgumentException('Thợ không hợp lệ tại chi nhánh đã chọn.');
            }

            if ($booking['customer_id'] !== null) {
                $customerStatement = $this->pdo->prepare(
                    "SELECT id
                     FROM users
                     WHERE id = :customer_id
                        AND role = 'customer'
                        AND status = 'active'
                        AND deleted_at IS NULL
                     LIMIT 1
                     FOR UPDATE"
                );
                $customerStatement->execute(['customer_id' => $booking['customer_id']]);
                if ($customerStatement->fetchColumn() === false) {
                    throw new InvalidArgumentException('Tài khoản khách hàng không hợp lệ.');
                }
            }

            [$services, $totalDuration, $subtotal] = $this->getActiveServiceTotals($booking['service_ids']);
            if ($totalDuration < 1) {
                throw new InvalidArgumentException('Tổng thời lượng dịch vụ không hợp lệ.');
            }

            $startDateTime = new DateTimeImmutable(
                $booking['appointment_date'] . ' ' . $booking['start_time'],
                new DateTimeZone('Asia/Ho_Chi_Minh')
            );
            $endDateTime = $startDateTime->modify('+' . $totalDuration . ' minutes');
            if ($endDateTime->format('Y-m-d') !== $booking['appointment_date']) {
                throw new InvalidArgumentException('Thời lượng dịch vụ vượt quá ngày hẹn.');
            }
            $endTime = $endDateTime->format('H:i:s');

            $conflictStatement = $this->pdo->prepare(
                "SELECT id
                 FROM appointments
                 WHERE staff_id = :staff_id
                    AND appointment_date = :appointment_date
                    AND status != 'cancelled'
                    AND start_time < :end_time
                    AND end_time > :start_time
                 LIMIT 1
                 FOR UPDATE"
            );
            $conflictStatement->execute([
                'staff_id' => $booking['staff_id'],
                'appointment_date' => $booking['appointment_date'],
                'end_time' => $endTime,
                'start_time' => $booking['start_time'],
            ]);
            if ($conflictStatement->fetchColumn() !== false) {
                throw new InvalidArgumentException('Khung giờ này vừa có người đặt');
            }

            $promotion = null;
            $discountAmount = 0;
            if ($booking['promotion_code'] !== null) {
                $promotion = $this->findAvailablePromotion(
                    $booking['promotion_code'],
                    $booking['customer_id'],
                    $booking['guest_phone'],
                    $subtotal
                );
                $discountAmount = $this->calculateDiscount($promotion, $subtotal);
            }

            $totalPrice = max(0, $subtotal - $discountAmount);
            $commissionAmount = (int) round(
                $totalPrice * (float) $staff['commission_rate'] / 100
            );

            $appointmentStatement = $this->pdo->prepare(
                "INSERT INTO appointments (
                    customer_id,
                    guest_name,
                    guest_phone,
                    staff_id,
                    location_id,
                    promotion_id,
                    appointment_date,
                    start_time,
                    end_time,
                    subtotal,
                    discount_amount,
                    total_price,
                    commission_amount,
                    status,
                    notes
                ) VALUES (
                    :customer_id,
                    :guest_name,
                    :guest_phone,
                    :staff_id,
                    :location_id,
                    :promotion_id,
                    :appointment_date,
                    :start_time,
                    :end_time,
                    :subtotal,
                    :discount_amount,
                    :total_price,
                    :commission_amount,
                    'pending',
                    :notes
                )"
            );
            $appointmentStatement->execute([
                'customer_id' => $booking['customer_id'],
                'guest_name' => $booking['guest_name'],
                'guest_phone' => $booking['guest_phone'],
                'staff_id' => $booking['staff_id'],
                'location_id' => $booking['location_id'],
                'promotion_id' => $promotion['id'] ?? null,
                'appointment_date' => $booking['appointment_date'],
                'start_time' => $booking['start_time'],
                'end_time' => $endTime,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'total_price' => $totalPrice,
                'commission_amount' => $commissionAmount,
                'notes' => $booking['notes'],
            ]);
            $appointmentId = (int) $this->pdo->lastInsertId();

            $appointmentServiceStatement = $this->pdo->prepare(
                'INSERT INTO appointment_services (
                    appointment_id,
                    service_id,
                    price_at_booking,
                    duration_at_booking
                ) VALUES (
                    :appointment_id,
                    :service_id,
                    :price_at_booking,
                    :duration_at_booking
                )'
            );
            foreach ($booking['service_ids'] as $serviceId) {
                $service = $services[$serviceId];
                $appointmentServiceStatement->execute([
                    'appointment_id' => $appointmentId,
                    'service_id' => $serviceId,
                    'price_at_booking' => $service['price'],
                    'duration_at_booking' => $service['duration_minutes'],
                ]);
            }

            $historyStatement = $this->pdo->prepare(
                "INSERT INTO appointment_status_history (appointment_id, old_status, new_status)
                 VALUES (:appointment_id, NULL, 'pending')"
            );
            $historyStatement->execute(['appointment_id' => $appointmentId]);

            if ($promotion !== null) {
                $updatePromotionStatement = $this->pdo->prepare(
                    'UPDATE promotions
                     SET used_count = used_count + 1
                     WHERE id = :promotion_id AND used_count < usage_limit'
                );
                $updatePromotionStatement->execute(['promotion_id' => $promotion['id']]);
                if ($updatePromotionStatement->rowCount() !== 1) {
                    throw new InvalidArgumentException('Mã khuyến mãi đã hết lượt sử dụng.');
                }

                $usageStatement = $this->pdo->prepare(
                    'INSERT INTO promotion_usages (
                        promotion_id,
                        customer_id,
                        guest_phone,
                        appointment_id
                    ) VALUES (
                        :promotion_id,
                        :customer_id,
                        :guest_phone,
                        :appointment_id
                    )'
                );
                $usageStatement->execute([
                    'promotion_id' => $promotion['id'],
                    'customer_id' => $booking['customer_id'],
                    'guest_phone' => $booking['guest_phone'],
                    'appointment_id' => $appointmentId,
                ]);
            }

            $this->pdo->commit();

            return [
                'appointment_id' => $appointmentId,
                'customer_id' => $booking['customer_id'],
                'guest_name' => $booking['guest_name'],
                'guest_phone' => $booking['guest_phone'],
                'location_id' => $booking['location_id'],
                'staff_id' => $booking['staff_id'],
                'promotion_id' => $promotion['id'] ?? null,
                'appointment_date' => $booking['appointment_date'],
                'start_time' => $booking['start_time'],
                'end_time' => $endTime,
                'service_ids' => $booking['service_ids'],
                'total_duration' => $totalDuration,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'total_price' => $totalPrice,
                'commission_amount' => $commissionAmount,
                'status' => 'pending',
                'notes' => $booking['notes'],
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Lấy lịch hẹn của một khách hàng hoặc một số điện thoại khách vãng lai.
     */
    public function getAppointments(?int $customerId = null, ?string $guestPhone = null): array
    {
        if (($customerId === null) === ($guestPhone === null)) {
            throw new InvalidArgumentException('Cần cung cấp customer_id hoặc guest_phone.');
        }

        if ($customerId !== null && $customerId < 1) {
            throw new InvalidArgumentException('customer_id phải là số nguyên dương.');
        }

        $parameters = [];
        if ($customerId !== null) {
            $where = 'a.customer_id = :customer_id';
            $parameters['customer_id'] = $customerId;
        } else {
            $guestPhone = $this->normalizePhone($guestPhone);
            $where = 'a.guest_phone = :guest_phone';
            $parameters['guest_phone'] = $guestPhone;
        }

        $statement = $this->pdo->prepare(
            'SELECT
                a.id AS appointment_id,
                a.customer_id,
                a.guest_name,
                a.guest_phone,
                a.staff_id,
                a.location_id,
                a.promotion_id,
                a.appointment_date,
                a.start_time,
                a.end_time,
                a.subtotal,
                a.discount_amount,
                a.total_price,
                a.commission_amount,
                a.status,
                a.notes,
                a.cancel_reason,
                l.name AS location_name,
                l.address AS location_address,
                u.full_name AS staff_name,
                u.avatar_url AS staff_avatar_url,
                sp.title AS staff_title
             FROM appointments AS a
             INNER JOIN locations AS l ON l.id = a.location_id
             INNER JOIN staff_profiles AS sp ON sp.id = a.staff_id
             INNER JOIN users AS u ON u.id = sp.user_id
             WHERE ' . $where . '
             ORDER BY a.appointment_date DESC, a.start_time DESC'
        );
        $statement->execute($parameters);
        $appointments = $statement->fetchAll();

        if ($appointments === []) {
            return [];
        }

        $appointmentIds = array_column($appointments, 'appointment_id');
        $placeholders = [];
        $serviceParameters = [];
        foreach ($appointmentIds as $index => $appointmentId) {
            $placeholder = ':appointment_id_' . $index;
            $placeholders[] = $placeholder;
            $serviceParameters[$placeholder] = $appointmentId;
        }

        $serviceStatement = $this->pdo->prepare(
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
        $serviceStatement->execute($serviceParameters);
        $servicesByAppointment = [];
        foreach ($serviceStatement->fetchAll() as $service) {
            $appointmentId = (int) $service['appointment_id'];
            $servicesByAppointment[$appointmentId][] = [
                'service_id' => (int) $service['service_id'],
                'name' => $service['service_name'],
                'price_at_booking' => $service['price_at_booking'],
                'duration_at_booking' => (int) $service['duration_at_booking'],
            ];
        }

        foreach ($appointments as &$appointment) {
            $appointmentId = (int) $appointment['appointment_id'];
            $appointment['services'] = $servicesByAppointment[$appointmentId] ?? [];
        }
        unset($appointment);

        return $appointments;
    }

    /**
     * Hủy lịch thuộc khách hàng hoặc số điện thoại khách vãng lai trong transaction.
     */
    public function cancelAppointment(
        int $appointmentId,
        ?int $customerId = null,
        ?string $guestPhone = null,
        ?string $cancelReason = null,
        ?int $cancelledBy = null
    ): array {
        if ($appointmentId < 1) {
            throw new InvalidArgumentException('appointment_id phải là số nguyên dương.');
        }

        if (($customerId === null) === ($guestPhone === null)) {
            throw new InvalidArgumentException('Cần cung cấp customer_id hoặc guest_phone.');
        }

        if ($customerId !== null && $customerId < 1) {
            throw new InvalidArgumentException('customer_id phải là số nguyên dương.');
        }

        if ($guestPhone !== null) {
            $guestPhone = $this->normalizePhone($guestPhone);
        }

        if ($cancelReason !== null) {
            $cancelReason = trim($cancelReason);
            if (mb_strlen($cancelReason, 'UTF-8') > 255) {
                throw new InvalidArgumentException('Lý do hủy không được vượt quá 255 ký tự.');
            }
        }

        $where = $customerId !== null
            ? 'customer_id = :customer_id'
            : 'guest_phone = :guest_phone';
        $parameters = ['appointment_id' => $appointmentId];
        if ($customerId !== null) {
            $parameters['customer_id'] = $customerId;
        } else {
            $parameters['guest_phone'] = $guestPhone;
        }

        $this->pdo->beginTransaction();
        try {
            $appointmentStatement = $this->pdo->prepare(
                'SELECT id, status, promotion_id
                 FROM appointments
                 WHERE id = :appointment_id AND ' . $where . '
                 LIMIT 1
                 FOR UPDATE'
            );
            $appointmentStatement->execute($parameters);
            $appointment = $appointmentStatement->fetch();

            if ($appointment === false) {
                throw new InvalidArgumentException('Không tìm thấy lịch hẹn hoặc bạn không có quyền hủy lịch này.');
            }

            if (!in_array($appointment['status'], ['pending', 'confirmed'], true)) {
                throw new InvalidArgumentException('Chỉ có thể hủy lịch đang chờ hoặc đã xác nhận.');
            }

            $cancelledBy = $cancelledBy ?? $customerId;
            if ($cancelledBy !== null && $cancelledBy < 1) {
                throw new InvalidArgumentException('cancelled_by phải là số nguyên dương.');
            }

            $updateStatement = $this->pdo->prepare(
                "UPDATE appointments
                 SET status = 'cancelled',
                    cancelled_at = NOW(),
                    cancelled_by = :cancelled_by,
                    cancel_reason = :cancel_reason
                 WHERE id = :appointment_id
                    AND status IN ('pending', 'confirmed')"
            );
            $updateStatement->execute([
                'cancelled_by' => $cancelledBy,
                'cancel_reason' => $cancelReason === '' ? null : $cancelReason,
                'appointment_id' => $appointmentId,
            ]);

            $historyStatement = $this->pdo->prepare(
                'INSERT INTO appointment_status_history (appointment_id, old_status, new_status)
                 VALUES (:appointment_id, :old_status, :new_status)'
            );
            $historyStatement->execute([
                'appointment_id' => $appointmentId,
                'old_status' => $appointment['status'],
                'new_status' => 'cancelled',
            ]);

            if ($appointment['promotion_id'] !== null) {
                $deleteUsageStatement = $this->pdo->prepare(
                    'DELETE FROM promotion_usages
                     WHERE appointment_id = :appointment_id
                        AND promotion_id = :promotion_id'
                );
                $deleteUsageStatement->execute([
                    'appointment_id' => $appointmentId,
                    'promotion_id' => $appointment['promotion_id'],
                ]);

                if ($deleteUsageStatement->rowCount() > 0) {
                    $refundPromotionStatement = $this->pdo->prepare(
                        'UPDATE promotions
                         SET used_count = GREATEST(0, used_count - 1)
                         WHERE id = :promotion_id'
                    );
                    $refundPromotionStatement->execute(['promotion_id' => $appointment['promotion_id']]);
                }
            }

            $this->pdo->commit();

            return [
                'appointment_id' => $appointmentId,
                'status' => 'cancelled',
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Kiểm tra dữ liệu đặt lịch và chuẩn hóa các giá trị trước khi mở transaction.
     */
    private function validateBookingData(array $data): array
    {
        foreach (['location_id', 'staff_id'] as $field) {
            if (!isPositiveInteger($data[$field] ?? null)) {
                throw new InvalidArgumentException($field . ' phải là số nguyên dương.');
            }
            $data[$field] = (int) $data[$field];
        }

        if (!isValidDateYmd($data['appointment_date'] ?? null)) {
            throw new InvalidArgumentException('appointment_date phải đúng định dạng Y-m-d.');
        }

        if (!isValidTime($data['start_time'] ?? null)) {
            throw new InvalidArgumentException('start_time phải đúng định dạng H:i hoặc H:i:s.');
        }
        if (strlen($data['start_time']) === 5) {
            $data['start_time'] .= ':00';
        }

        $serviceIds = $data['service_ids'] ?? null;
        if (!is_array($serviceIds) || $serviceIds === []) {
            throw new InvalidArgumentException('Vui lòng chọn ít nhất một dịch vụ.');
        }

        $validatedServiceIds = [];
        foreach ($serviceIds as $serviceId) {
            if (!isPositiveInteger($serviceId)) {
                throw new InvalidArgumentException('Mỗi service_id phải là số nguyên dương.');
            }
            $validatedServiceIds[] = (int) $serviceId;
        }
        $data['service_ids'] = array_values(array_unique($validatedServiceIds));

        $customerId = $data['customer_id'] ?? null;
        if ($customerId !== null && $customerId !== '') {
            if (!isPositiveInteger($customerId)) {
                throw new InvalidArgumentException('customer_id phải là số nguyên dương.');
            }
            $customerId = (int) $customerId;
        } else {
            $customerId = null;
        }

        $guestName = $data['guest_name'] ?? null;
        $guestPhone = $data['guest_phone'] ?? null;
        if ($customerId !== null) {
            if ($guestName !== null || $guestPhone !== null) {
                throw new InvalidArgumentException('Không thể gửi thông tin khách vãng lai cùng customer_id.');
            }
            $guestName = null;
            $guestPhone = null;
        } else {
            if (!is_string($guestName) || trim($guestName) === '') {
                throw new InvalidArgumentException('guest_name là bắt buộc khi đặt lịch vãng lai.');
            }
            $guestName = trim($guestName);
            if (mb_strlen($guestName, 'UTF-8') > 100) {
                throw new InvalidArgumentException('guest_name không được vượt quá 100 ký tự.');
            }

            if (!is_string($guestPhone)) {
                throw new InvalidArgumentException('guest_phone là bắt buộc khi đặt lịch vãng lai.');
            }
            $guestPhone = $this->normalizePhone($guestPhone);
        }

        $notes = $data['notes'] ?? null;
        if ($notes !== null && !is_string($notes)) {
            throw new InvalidArgumentException('notes phải là chuỗi.');
        }

        $promotionCode = $data['promotion_code'] ?? null;
        if ($promotionCode !== null) {
            if (!is_string($promotionCode)) {
                throw new InvalidArgumentException('promotion_code phải là chuỗi.');
            }
            $promotionCode = trim($promotionCode);
            if ($promotionCode === '') {
                $promotionCode = null;
            } elseif (mb_strlen($promotionCode, 'UTF-8') > 50) {
                throw new InvalidArgumentException('promotion_code không được vượt quá 50 ký tự.');
            }
        }

        return [
            'location_id' => $data['location_id'],
            'staff_id' => $data['staff_id'],
            'appointment_date' => $data['appointment_date'],
            'start_time' => $data['start_time'],
            'service_ids' => $data['service_ids'],
            'customer_id' => $customerId,
            'guest_name' => $guestName,
            'guest_phone' => $guestPhone,
            'notes' => $notes,
            'promotion_code' => $promotionCode,
        ];
    }

    /**
     * Lấy giá và thời lượng hiện hành của mọi dịch vụ được chọn.
     */
    private function getActiveServiceTotals(array $serviceIds): array
    {
        $placeholders = [];
        $parameters = [];
        foreach ($serviceIds as $index => $serviceId) {
            $placeholder = ':service_id_' . $index;
            $placeholders[] = $placeholder;
            $parameters[$placeholder] = $serviceId;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, price, duration_minutes
             FROM services
             WHERE is_active = 1 AND id IN (' . implode(', ', $placeholders) . ')'
        );
        $statement->execute($parameters);

        $services = [];
        foreach ($statement->fetchAll() as $service) {
            $services[(int) $service['id']] = [
                'price' => (int) $service['price'],
                'duration_minutes' => (int) $service['duration_minutes'],
            ];
        }

        if (count($services) !== count($serviceIds)) {
            throw new InvalidArgumentException('Một hoặc nhiều dịch vụ không tồn tại hoặc đã ngừng hoạt động.');
        }

        $totalDuration = 0;
        $subtotal = 0;
        foreach ($serviceIds as $serviceId) {
            $totalDuration += $services[$serviceId]['duration_minutes'];
            $subtotal += $services[$serviceId]['price'];
        }

        return [$services, $totalDuration, $subtotal];
    }

    /**
     * Kiểm tra mã khuyến mãi còn hiệu lực và chưa được chủ thể này sử dụng.
     */
    private function findAvailablePromotion(
        string $code,
        ?int $customerId,
        ?string $guestPhone,
        int $subtotal
    ): array {
        $statement = $this->pdo->prepare(
            'SELECT id, discount_type, discount_value, max_discount
             FROM promotions
             WHERE code = :code
                AND is_active = 1
                AND NOW() BETWEEN start_date AND end_date
                AND used_count < usage_limit
                AND min_order_value <= :subtotal
             LIMIT 1
             FOR UPDATE'
        );
        $statement->execute([
            'code' => $code,
            'subtotal' => $subtotal,
        ]);
        $promotion = $statement->fetch();
        if ($promotion === false) {
            throw new InvalidArgumentException('Mã khuyến mãi không hợp lệ hoặc không đủ điều kiện sử dụng.');
        }

        $usageSql = $customerId !== null
            ? 'SELECT 1 FROM promotion_usages WHERE promotion_id = :promotion_id AND customer_id = :customer_id LIMIT 1'
            : 'SELECT 1 FROM promotion_usages WHERE promotion_id = :promotion_id AND guest_phone = :guest_phone LIMIT 1';
        $usageStatement = $this->pdo->prepare($usageSql);
        $usageParameters = ['promotion_id' => $promotion['id']];
        if ($customerId !== null) {
            $usageParameters['customer_id'] = $customerId;
        } else {
            $usageParameters['guest_phone'] = $guestPhone;
        }
        $usageStatement->execute($usageParameters);

        if ($usageStatement->fetchColumn() !== false) {
            throw new InvalidArgumentException('Bạn đã sử dụng mã khuyến mãi này.');
        }

        return $promotion;
    }

    /**
     * Tính tiền giảm theo loại khuyến mãi và giới hạn max_discount nếu có.
     */
    private function calculateDiscount(array $promotion, int $subtotal): int
    {
        $discountValue = (float) $promotion['discount_value'];
        if ($promotion['discount_type'] === 'percentage') {
            $discountAmount = (int) round($subtotal * $discountValue / 100);
            if ($promotion['max_discount'] !== null) {
                $discountAmount = min($discountAmount, (int) $promotion['max_discount']);
            }

            return $discountAmount;
        }

        if ($promotion['discount_type'] === 'fixed_amount') {
            return (int) $promotion['discount_value'];
        }

        throw new UnexpectedValueException('Loại khuyến mãi trong cơ sở dữ liệu không hợp lệ.');
    }

    /**
     * Chuẩn hóa và xác thực số điện thoại trước khi lưu hoặc tra cứu.
     */
    private function normalizePhone(?string $phone): string
    {
        if (!is_string($phone)) {
            throw new InvalidArgumentException('guest_phone không hợp lệ.');
        }

        $phone = preg_replace('/[\s().-]+/', '', trim($phone));
        if (!is_string($phone) || !isValidPhoneNumber($phone) || strlen($phone) > 15) {
            throw new InvalidArgumentException('guest_phone không hợp lệ.');
        }

        return $phone;
    }
}
