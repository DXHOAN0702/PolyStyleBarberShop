<?php

require_once __DIR__ . '/../helpers/response.php';

class AdminModel
{
    private PDO $pdo;

    /**
     * Khởi tạo model quản trị.
     */
    public function __construct(?PDO $pdo = null)
    {
        if ($pdo === null) {
            $pdo = require __DIR__ . '/../config/database.php';
        }

        $this->pdo = $pdo;
    }

    /**
     * Lấy danh sách chi nhánh.
     */
    public function getLocations(): array
    {
        return $this->pdo->query(
            'SELECT id, name, address, phone, open_time, close_time, is_active
             FROM locations
             ORDER BY id ASC'
        )->fetchAll();
    }

    /**
     * Tạo hoặc cập nhật chi nhánh.
     */
    public function saveLocation(array $data): int
    {
        $locationId = $this->optionalId($data['id'] ?? null, 'id');
        $name = $this->requiredText($data, 'name', 100);
        $address = $this->requiredText($data, 'address');
        $phone = $this->normalizePhone($data['phone'] ?? null);
        $openTime = $this->requiredTime($data, 'open_time');
        $closeTime = $this->requiredTime($data, 'close_time');
        if ($openTime >= $closeTime) {
            throw new InvalidArgumentException('close_time phải sau open_time.');
        }
        $isActive = $this->booleanFlag($data['is_active'] ?? 1, 'is_active');

        if ($locationId === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO locations (name, address, phone, open_time, close_time, is_active)
                 VALUES (:name, :address, :phone, :open_time, :close_time, :is_active)'
            );
            $statement->execute([
                'name' => $name,
                'address' => $address,
                'phone' => $phone,
                'open_time' => $openTime,
                'close_time' => $closeTime,
                'is_active' => $isActive,
            ]);

            return (int) $this->pdo->lastInsertId();
        }

        $statement = $this->pdo->prepare(
            'UPDATE locations
             SET name = :name, address = :address, phone = :phone,
                open_time = :open_time, close_time = :close_time, is_active = :is_active
             WHERE id = :id'
        );
        $statement->execute([
            'name' => $name,
            'address' => $address,
            'phone' => $phone,
            'open_time' => $openTime,
            'close_time' => $closeTime,
            'is_active' => $isActive,
            'id' => $locationId,
        ]);
        $this->ensureRowExists($statement, 'locations', $locationId);

        return $locationId;
    }

    /**
     * Xóa chi nhánh nếu không bị dữ liệu khác tham chiếu.
     */
    public function deleteLocation(int $locationId): void
    {
        $this->deleteById('locations', $locationId);
    }

    /**
     * Lấy danh sách dịch vụ.
     */
    public function getServices(): array
    {
        return $this->pdo->query(
            'SELECT id, name, description, price, duration_minutes, image_url, is_active
             FROM services
             ORDER BY id ASC'
        )->fetchAll();
    }

    /**
     * Lấy đường dẫn ảnh dịch vụ hiện tại trước khi cập nhật.
     */
    public function getServiceImage(int $serviceId): ?string
    {
        $statement = $this->pdo->prepare('SELECT image_url FROM services WHERE id = :id');
        $statement->execute(['id' => $serviceId]);
        $service = $statement->fetch(PDO::FETCH_ASSOC);
        if ($service === false) {
            throw new InvalidArgumentException('Không tìm thấy dịch vụ.');
        }

        return is_string($service['image_url']) ? $service['image_url'] : null;
    }

    /**
     * Tạo hoặc cập nhật dịch vụ.
     */
    public function saveService(array $data): int
    {
        $serviceId = $this->optionalId($data['id'] ?? null, 'id');
        $name = $this->requiredText($data, 'name', 100);
        $description = $this->optionalText($data, 'description');
        $price = $this->nonNegativeInteger($data['price'] ?? null, 'price');
        $duration = $this->positiveInteger($data['duration_minutes'] ?? null, 'duration_minutes');
        $imageUrl = $this->optionalText($data, 'image_url', 255);
        $isActive = $this->booleanFlag($data['is_active'] ?? 1, 'is_active');

        if ($serviceId === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO services (name, description, price, duration_minutes, image_url, is_active)
                 VALUES (:name, :description, :price, :duration_minutes, :image_url, :is_active)'
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE services
                 SET name = :name, description = :description, price = :price,
                    duration_minutes = :duration_minutes, image_url = :image_url, is_active = :is_active
                 WHERE id = :id'
            );
        }

        $parameters = [
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'duration_minutes' => $duration,
            'image_url' => $imageUrl,
            'is_active' => $isActive,
        ];
        if ($serviceId !== null) {
            $parameters['id'] = $serviceId;
        }
        $statement->execute($parameters);

        if ($serviceId === null) {
            return (int) $this->pdo->lastInsertId();
        }

        $this->ensureRowExists($statement, 'services', $serviceId);
        return $serviceId;
    }

    /**
     * Xóa dịch vụ nếu không bị lịch hẹn tham chiếu.
     */
    public function deleteService(int $serviceId): void
    {
        $this->deleteById('services', $serviceId);
    }

    /**
     * Lấy danh sách mã khuyến mãi.
     */
    public function getPromotions(): array
    {
        return $this->pdo->query(
            'SELECT id, code, description, discount_type, discount_value, max_discount,
                    min_order_value, start_date, end_date, usage_limit, used_count, is_active
             FROM promotions
             ORDER BY id DESC'
        )->fetchAll();
    }

    /**
     * Tạo hoặc cập nhật mã khuyến mãi, giữ nguyên bộ đếm lượt đã dùng khi cập nhật.
     */
    public function savePromotion(array $data): int
    {
        $promotionId = $this->optionalId($data['id'] ?? null, 'id');
        $code = $this->requiredText($data, 'code', 50);
        $description = $this->optionalText($data, 'description', 255);
        $discountType = $data['discount_type'] ?? null;
        if (!in_array($discountType, ['percentage', 'fixed_amount'], true)) {
            throw new InvalidArgumentException('discount_type không hợp lệ.');
        }
        $discountValue = $this->nonNegativeInteger($data['discount_value'] ?? null, 'discount_value');
        $maxDiscount = $this->nullableNonNegativeInteger($data['max_discount'] ?? null, 'max_discount');
        $minOrderValue = $this->nonNegativeInteger($data['min_order_value'] ?? 0, 'min_order_value');
        $startDate = $this->dateTimeValue($data['start_date'] ?? null, 'start_date');
        $endDate = $this->dateTimeValue($data['end_date'] ?? null, 'end_date');
        if ($startDate >= $endDate) {
            throw new InvalidArgumentException('end_date phải sau start_date.');
        }
        $usageLimit = $this->positiveInteger($data['usage_limit'] ?? null, 'usage_limit');
        $isActive = $this->booleanFlag($data['is_active'] ?? 1, 'is_active');

        $parameters = [
            'code' => $code,
            'description' => $description,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'max_discount' => $maxDiscount,
            'min_order_value' => $minOrderValue,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'usage_limit' => $usageLimit,
            'is_active' => $isActive,
        ];

        if ($promotionId === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO promotions (
                    code, description, discount_type, discount_value, max_discount,
                    min_order_value, start_date, end_date, usage_limit, used_count, is_active
                 ) VALUES (
                    :code, :description, :discount_type, :discount_value, :max_discount,
                    :min_order_value, :start_date, :end_date, :usage_limit, 0, :is_active
                 )'
            );
            $statement->execute($parameters);

            return (int) $this->pdo->lastInsertId();
        }

        $currentStatement = $this->pdo->prepare('SELECT used_count FROM promotions WHERE id = :id');
        $currentStatement->execute(['id' => $promotionId]);
        $usedCount = $currentStatement->fetchColumn();
        if ($usedCount === false) {
            throw new InvalidArgumentException('Không tìm thấy mã khuyến mãi.');
        }
        if ($usageLimit < (int) $usedCount) {
            throw new InvalidArgumentException('usage_limit không thể nhỏ hơn used_count hiện tại.');
        }

        $parameters['id'] = $promotionId;
        $statement = $this->pdo->prepare(
            'UPDATE promotions
             SET code = :code, description = :description, discount_type = :discount_type,
                discount_value = :discount_value, max_discount = :max_discount,
                min_order_value = :min_order_value, start_date = :start_date,
                end_date = :end_date, usage_limit = :usage_limit, is_active = :is_active
             WHERE id = :id'
        );
        $statement->execute($parameters);

        return $promotionId;
    }

    /**
     * Xóa mã khuyến mãi nếu không bị lịch hẹn hoặc lượt dùng tham chiếu.
     */
    public function deletePromotion(int $promotionId): void
    {
        $this->deleteById('promotions', $promotionId);
    }

    /**
     * Lấy tài khoản và hồ sơ nhân viên.
     */
    public function getStaff(): array
    {
        $staff = $this->pdo->query(
            "SELECT
                sp.id AS staff_id,
                u.id AS user_id,
                u.full_name,
                u.phone,
                u.email,
                u.avatar_url,
                u.status,
                sp.location_id,
                sp.title,
                sp.bio,
                sp.experience_years,
                sp.commission_rate,
                sp.is_active
             FROM staff_profiles AS sp
             INNER JOIN users AS u ON u.id = sp.user_id
             WHERE u.role = 'staff' AND u.deleted_at IS NULL
             ORDER BY sp.id ASC"
        )->fetchAll();
        if ($staff === []) {
            return [];
        }

        $placeholders = [];
        $parameters = [];
        foreach ($staff as $index => $profile) {
            $placeholder = ':staff_id_' . $index;
            $placeholders[] = $placeholder;
            $parameters[$placeholder] = $profile['staff_id'];
        }
        $serviceStatement = $this->pdo->prepare(
            'SELECT staff_id, service_id
             FROM staff_services
             WHERE staff_id IN (' . implode(', ', $placeholders) . ')
             ORDER BY service_id ASC'
        );
        $serviceStatement->execute($parameters);
        $servicesByStaff = [];
        foreach ($serviceStatement->fetchAll() as $row) {
            $servicesByStaff[(int) $row['staff_id']][] = (int) $row['service_id'];
        }
        foreach ($staff as &$profile) {
            $profile['service_ids'] = $servicesByStaff[(int) $profile['staff_id']] ?? [];
        }
        unset($profile);

        return $staff;
    }

    /**
     * Lấy ảnh đại diện hiện tại của staff trước khi cập nhật.
     */
    public function getStaffAvatar(int $staffId): ?string
    {
        $statement = $this->pdo->prepare(
            "SELECT u.avatar_url
             FROM staff_profiles AS sp
             INNER JOIN users AS u ON u.id = sp.user_id
             WHERE sp.id = :staff_id AND u.role = 'staff' AND u.deleted_at IS NULL"
        );
        $statement->execute(['staff_id' => $staffId]);
        $staff = $statement->fetch(PDO::FETCH_ASSOC);
        if ($staff === false) {
            throw new InvalidArgumentException('Không tìm thấy hồ sơ staff.');
        }

        return is_string($staff['avatar_url']) ? $staff['avatar_url'] : null;
    }

    /**
     * Lấy khách hàng và các chỉ số sử dụng dịch vụ từ lịch hẹn thật.
     */
    public function getCustomers(): array
    {
        return $this->pdo->query(
            "SELECT
                u.id AS customer_id,
                u.full_name,
                u.phone,
                u.email,
                COUNT(a.id) AS appointment_count,
                MAX(a.appointment_date) AS last_appointment_date,
                COALESCE(SUM(CASE WHEN a.status = 'completed' THEN a.total_price ELSE 0 END), 0) AS total_spent
             FROM users AS u
             LEFT JOIN appointments AS a ON a.customer_id = u.id
             WHERE u.role = 'customer' AND u.deleted_at IS NULL
             GROUP BY u.id, u.full_name, u.phone, u.email
             ORDER BY last_appointment_date DESC, u.id DESC"
        )->fetchAll();
    }

    /**
     * Tạo hoặc cập nhật tài khoản staff cùng hồ sơ trong một transaction.
     */
    public function saveStaff(array $data): array
    {
        $staffId = $this->optionalId($data['staff_id'] ?? null, 'staff_id');
        $isNewStaff = $staffId === null;
        $fullName = $this->requiredText($data, 'full_name', 100);
        $phone = $this->normalizePhone($data['phone'] ?? null);
        $email = $this->optionalEmail($data['email'] ?? null);
        $avatarUrl = $this->optionalText($data, 'avatar_url', 255);
        $locationId = $this->positiveInteger($data['location_id'] ?? null, 'location_id');
        $title = $this->requiredText($data, 'title', 50);
        $bio = $this->optionalText($data, 'bio');
        $experienceYears = $this->nonNegativeInteger($data['experience_years'] ?? null, 'experience_years');
        $commissionRate = $this->percentageRate($data['commission_rate'] ?? null);
        $isActive = $this->booleanFlag($data['is_active'] ?? 1, 'is_active');
        $serviceIdsProvided = array_key_exists('service_ids', $data);
        $serviceIds = $this->validateStaffServiceIds($data['service_ids'] ?? []);
        $status = $data['status'] ?? 'active';
        if (!in_array($status, ['active', 'banned'], true)) {
            throw new InvalidArgumentException('status của tài khoản staff không hợp lệ.');
        }

        $password = $data['password'] ?? null;
        if ($password === '') {
            $password = null;
        }
        if ($staffId === null && (!is_string($password) || strlen($password) < 6)) {
            throw new InvalidArgumentException('Mật khẩu staff phải có ít nhất 6 ký tự.');
        }
        if ($password !== null && (!is_string($password) || strlen($password) < 6)) {
            throw new InvalidArgumentException('Mật khẩu staff phải có ít nhất 6 ký tự.');
        }

        $locationStatement = $this->pdo->prepare('SELECT 1 FROM locations WHERE id = :id AND is_active = 1');
        $locationStatement->execute(['id' => $locationId]);
        if ($locationStatement->fetchColumn() === false) {
            throw new InvalidArgumentException('Chi nhánh không tồn tại hoặc đã ngừng hoạt động.');
        }

        $this->pdo->beginTransaction();
        try {
            if ($staffId === null) {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                if ($passwordHash === false) {
                    throw new RuntimeException('Không thể băm mật khẩu staff.');
                }

                $userStatement = $this->pdo->prepare(
                    "INSERT INTO users (full_name, phone, email, password_hash, avatar_url, role, status)
                     VALUES (:full_name, :phone, :email, :password_hash, :avatar_url, 'staff', :status)"
                );
                $userStatement->execute([
                    'full_name' => $fullName,
                    'phone' => $phone,
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'avatar_url' => $avatarUrl,
                    'status' => $status,
                ]);
                $userId = (int) $this->pdo->lastInsertId();

                $profileStatement = $this->pdo->prepare(
                    'INSERT INTO staff_profiles (
                        user_id, location_id, title, bio, experience_years, commission_rate, is_active
                     ) VALUES (
                        :user_id, :location_id, :title, :bio, :experience_years, :commission_rate, :is_active
                     )'
                );
                $profileStatement->execute([
                    'user_id' => $userId,
                    'location_id' => $locationId,
                    'title' => $title,
                    'bio' => $bio,
                    'experience_years' => $experienceYears,
                    'commission_rate' => $commissionRate,
                    'is_active' => $isActive,
                ]);
                $staffId = (int) $this->pdo->lastInsertId();
            } else {
                $staffStatement = $this->pdo->prepare(
                    "SELECT sp.user_id
                     FROM staff_profiles AS sp
                     INNER JOIN users AS u ON u.id = sp.user_id
                     WHERE sp.id = :staff_id AND u.role = 'staff' AND u.deleted_at IS NULL
                     FOR UPDATE"
                );
                $staffStatement->execute(['staff_id' => $staffId]);
                $userId = $staffStatement->fetchColumn();
                if ($userId === false) {
                    throw new InvalidArgumentException('Không tìm thấy hồ sơ staff.');
                }

                $userSql = 'UPDATE users
                            SET full_name = :full_name, phone = :phone, email = :email,
                                avatar_url = :avatar_url, status = :status';
                $userParameters = [
                    'full_name' => $fullName,
                    'phone' => $phone,
                    'email' => $email,
                    'avatar_url' => $avatarUrl,
                    'status' => $status,
                    'user_id' => $userId,
                ];
                if ($password !== null) {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    if ($passwordHash === false) {
                        throw new RuntimeException('Không thể băm mật khẩu staff.');
                    }
                    $userSql .= ', password_hash = :password_hash';
                    $userParameters['password_hash'] = $passwordHash;
                }
                $userSql .= ' WHERE id = :user_id';
                $this->pdo->prepare($userSql)->execute($userParameters);

                $profileStatement = $this->pdo->prepare(
                    'UPDATE staff_profiles
                     SET location_id = :location_id, title = :title, bio = :bio,
                        experience_years = :experience_years, commission_rate = :commission_rate,
                        is_active = :is_active
                     WHERE id = :staff_id'
                );
                $profileStatement->execute([
                    'location_id' => $locationId,
                    'title' => $title,
                    'bio' => $bio,
                    'experience_years' => $experienceYears,
                    'commission_rate' => $commissionRate,
                    'is_active' => $isActive,
                    'staff_id' => $staffId,
                ]);
            }

            if ($serviceIdsProvided || $isNewStaff) {
                $this->saveStaffServices($staffId, $serviceIds);
            }

            $this->pdo->commit();

            return ['staff_id' => $staffId, 'user_id' => (int) $userId];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Ngừng hoạt động hồ sơ staff và khóa tài khoản tương ứng.
     */
    public function deleteStaff(int $staffId): void
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                "SELECT user_id
                 FROM staff_profiles
                 WHERE id = :staff_id
                 LIMIT 1
                 FOR UPDATE"
            );
            $statement->execute(['staff_id' => $staffId]);
            $userId = $statement->fetchColumn();
            if ($userId === false) {
                throw new InvalidArgumentException('Không tìm thấy hồ sơ staff.');
            }

            $this->pdo->prepare('UPDATE staff_profiles SET is_active = 0 WHERE id = :staff_id')
                ->execute(['staff_id' => $staffId]);
            $this->pdo->prepare("UPDATE users SET status = 'banned' WHERE id = :user_id")
                ->execute(['user_id' => $userId]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Lấy danh sách lịch hẹn toàn hệ thống theo bộ lọc.
     */
    public function getAppointments(array $filters = []): array
    {
        $sql = 'SELECT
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
                    COALESCE(c.full_name, a.guest_name) AS customer_name,
                    COALESCE(c.phone, a.guest_phone) AS customer_phone,
                    l.name AS location_name,
                    u.full_name AS staff_name
                FROM appointments AS a
                INNER JOIN locations AS l ON l.id = a.location_id
                INNER JOIN staff_profiles AS sp ON sp.id = a.staff_id
                INNER JOIN users AS u ON u.id = sp.user_id
                LEFT JOIN users AS c ON c.id = a.customer_id
                WHERE 1 = 1';
        $parameters = [];

        foreach (['location_id', 'staff_id'] as $field) {
            if (isset($filters[$field]) && $filters[$field] !== '') {
                $parameters[$field] = $this->positiveInteger($filters[$field], $field);
                $sql .= ' AND a.' . $field . ' = :' . $field;
            }
        }

        if (isset($filters['appointment_date']) && $filters['appointment_date'] !== '') {
            if (!isValidDateYmd($filters['appointment_date'])) {
                throw new InvalidArgumentException('appointment_date phải đúng định dạng Y-m-d.');
            }
            $sql .= ' AND a.appointment_date = :appointment_date';
            $parameters['appointment_date'] = $filters['appointment_date'];
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            if (!in_array($filters['status'], self::appointmentStatuses(), true)) {
                throw new InvalidArgumentException('status không hợp lệ.');
            }
            $sql .= ' AND a.status = :status';
            $parameters['status'] = $filters['status'];
        }

        $sql .= ' ORDER BY a.appointment_date DESC, a.start_time DESC, a.id DESC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $this->attachServices($statement->fetchAll());
    }

    /**
     * Đổi trạng thái hoặc thợ phụ trách lịch hẹn sau khi kiểm tra quyền quản trị và xung đột.
     */
    public function updateAppointment(array $data): array
    {
        $appointmentId = $this->positiveInteger($data['appointment_id'] ?? null, 'appointment_id');
        $newStaffId = $this->optionalId($data['staff_id'] ?? null, 'staff_id');
        $newStatus = $data['status'] ?? null;
        if ($newStatus !== null && !in_array($newStatus, self::appointmentStatuses(), true)) {
            throw new InvalidArgumentException('status không hợp lệ.');
        }
        if ($newStaffId === null && $newStatus === null) {
            throw new InvalidArgumentException('Cần gửi status hoặc staff_id để cập nhật.');
        }

        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'SELECT id, status, staff_id, location_id, appointment_date, start_time, end_time
                 FROM appointments
                 WHERE id = :appointment_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $statement->execute(['appointment_id' => $appointmentId]);
            $appointment = $statement->fetch();
            if ($appointment === false) {
                throw new InvalidArgumentException('Không tìm thấy lịch hẹn.');
            }

            $currentStaffId = (int) $appointment['staff_id'];
            $targetStaffId = $newStaffId ?? $currentStaffId;
            $staffChanged = $targetStaffId !== $currentStaffId;
            if ($staffChanged) {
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
                     FOR UPDATE"
                );
                $staffStatement->execute([
                    'staff_id' => $targetStaffId,
                    'location_id' => $appointment['location_id'],
                ]);
                if ($staffStatement->fetchColumn() === false) {
                    throw new InvalidArgumentException('Thợ mới không hợp lệ tại chi nhánh của lịch hẹn.');
                }

                $conflictStatement = $this->pdo->prepare(
                    "SELECT id
                     FROM appointments
                     WHERE staff_id = :staff_id
                        AND appointment_date = :appointment_date
                        AND status != 'cancelled'
                        AND id != :appointment_id
                        AND start_time < :end_time
                        AND end_time > :start_time
                     LIMIT 1
                     FOR UPDATE"
                );
                $conflictStatement->execute([
                    'staff_id' => $targetStaffId,
                    'appointment_date' => $appointment['appointment_date'],
                    'appointment_id' => $appointmentId,
                    'end_time' => $appointment['end_time'],
                    'start_time' => $appointment['start_time'],
                ]);
                if ($conflictStatement->fetchColumn() !== false) {
                    throw new InvalidArgumentException('Khung giờ này vừa có người đặt');
                }
            }

            $targetStatus = $newStatus ?? $appointment['status'];
            $statusChanged = $targetStatus !== $appointment['status'];
            if ($staffChanged || $statusChanged) {
                $updateStatement = $this->pdo->prepare(
                    'UPDATE appointments SET staff_id = :staff_id, status = :status WHERE id = :appointment_id'
                );
                $updateStatement->execute([
                    'staff_id' => $targetStaffId,
                    'status' => $targetStatus,
                    'appointment_id' => $appointmentId,
                ]);

                $historyStatement = $this->pdo->prepare(
                    'INSERT INTO appointment_status_history (appointment_id, old_status, new_status)
                     VALUES (:appointment_id, :old_status, :new_status)'
                );
                $historyStatement->execute([
                    'appointment_id' => $appointmentId,
                    'old_status' => $appointment['status'],
                    'new_status' => $targetStatus,
                ]);
            }

            $this->pdo->commit();

            return [
                'appointment_id' => $appointmentId,
                'staff_id' => $targetStaffId,
                'status' => $targetStatus,
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Tính doanh thu, hoa hồng, số lịch theo trạng thái và dịch vụ phổ biến.
     */
    public function getOverviewStats(): array
    {
        $revenue = $this->pdo->query(
            "SELECT COALESCE(SUM(total_price), 0)
             FROM appointments
             WHERE status = 'completed'"
        )->fetchColumn();
        $commission = $this->pdo->query(
            'SELECT COALESCE(SUM(commission_amount), 0) FROM appointments'
        )->fetchColumn();
        $statusRows = $this->pdo->query(
            'SELECT status, COUNT(*) AS appointment_count
             FROM appointments
             GROUP BY status'
        )->fetchAll();

        $appointmentsByStatus = array_fill_keys(self::appointmentStatuses(), 0);
        foreach ($statusRows as $row) {
            $appointmentsByStatus[$row['status']] = (int) $row['appointment_count'];
        }

        $topServices = $this->pdo->query(
            'SELECT s.id AS service_id, s.name, COUNT(*) AS booking_count
             FROM appointment_services AS aps
             INNER JOIN services AS s ON s.id = aps.service_id
             GROUP BY s.id, s.name
             ORDER BY booking_count DESC, s.id ASC
             LIMIT 10'
        )->fetchAll();
        foreach ($topServices as &$service) {
            $service['service_id'] = (int) $service['service_id'];
            $service['booking_count'] = (int) $service['booking_count'];
        }
        unset($service);

        return [
            'total_revenue' => (int) $revenue,
            'total_commission' => (int) $commission,
            'appointments_by_status' => $appointmentsByStatus,
            'top_services' => $topServices,
        ];
    }

    /**
     * Lấy số liệu báo cáo tháng hiện tại, doanh thu theo tháng, dịch vụ và chi nhánh.
     */
    public function getRevenueReport(): array
    {
        $today = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $monthStart = $today->modify('first day of this month')->setTime(0, 0);
        $nextMonth = $monthStart->modify('+1 month');
        $monthlyStatement = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS completed_count,
                COALESCE(SUM(total_price), 0) AS revenue,
                COALESCE(SUM(commission_amount), 0) AS commission,
                COALESCE(AVG(total_price), 0) AS average_order
             FROM appointments
             WHERE status = 'completed'
                AND appointment_date >= :month_start
                AND appointment_date < :next_month"
        );
        $monthlyStatement->execute([
            'month_start' => $monthStart->format('Y-m-d'),
            'next_month' => $nextMonth->format('Y-m-d'),
        ]);
        $monthlyStats = $monthlyStatement->fetch();

        $chartStart = $monthStart->modify('-6 months');
        $chartStatement = $this->pdo->prepare(
            "SELECT DATE_FORMAT(appointment_date, '%Y-%m') AS month, SUM(total_price) AS revenue
             FROM appointments
             WHERE status = 'completed'
                AND appointment_date >= :chart_start
                AND appointment_date < :next_month
             GROUP BY DATE_FORMAT(appointment_date, '%Y-%m')
             ORDER BY month ASC"
        );
        $chartStatement->execute([
            'chart_start' => $chartStart->format('Y-m-d'),
            'next_month' => $nextMonth->format('Y-m-d'),
        ]);
        $monthlyValues = [];
        foreach ($chartStatement->fetchAll() as $row) {
            $monthlyValues[$row['month']] = (int) $row['revenue'];
        }
        $monthlyRevenue = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $month = $chartStart->modify('+' . $offset . ' months');
            $key = $month->format('Y-m');
            $monthlyRevenue[] = [
                'month' => $key,
                'label' => 'T' . $month->format('n'),
                'revenue' => $monthlyValues[$key] ?? 0,
            ];
        }

        $serviceStatement = $this->pdo->query(
            "SELECT
                s.id AS service_id,
                s.name,
                COUNT(*) AS booking_count,
                COALESCE(SUM(aps.price_at_booking), 0) AS revenue
             FROM appointment_services AS aps
             INNER JOIN appointments AS a ON a.id = aps.appointment_id
             INNER JOIN services AS s ON s.id = aps.service_id
             WHERE a.status = 'completed'
             GROUP BY s.id, s.name
             ORDER BY booking_count DESC, s.id ASC
             LIMIT 5"
        );

        $branchStatement = $this->pdo->query(
            "SELECT l.id AS location_id, l.name, COALESCE(SUM(a.total_price), 0) AS revenue
             FROM locations AS l
             LEFT JOIN appointments AS a
                ON a.location_id = l.id AND a.status = 'completed'
             GROUP BY l.id, l.name
             ORDER BY revenue DESC, l.id ASC"
        );

        return [
            'monthly_stats' => [
                'completed_count' => (int) $monthlyStats['completed_count'],
                'revenue' => (int) $monthlyStats['revenue'],
                'commission' => (int) $monthlyStats['commission'],
                'average_order' => (int) round((float) $monthlyStats['average_order']),
            ],
            'monthly_revenue' => $monthlyRevenue,
            'services' => $serviceStatement->fetchAll(),
            'branches' => $branchStatement->fetchAll(),
        ];
    }

    /**
     * Gắn chi tiết dịch vụ đã đặt vào danh sách lịch hẹn.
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
            'SELECT aps.appointment_id, aps.service_id, s.name AS service_name,
                    aps.price_at_booking, aps.duration_at_booking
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
     * Chuẩn hóa dữ liệu hồ sơ và xác thực số điện thoại.
     */
    private function normalizePhone(mixed $value): string
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException('phone không hợp lệ.');
        }
        $phone = preg_replace('/[\s().-]+/', '', trim($value));
        if (!is_string($phone) || !isValidPhoneNumber($phone) || strlen($phone) > 15) {
            throw new InvalidArgumentException('phone không hợp lệ.');
        }

        return $phone;
    }

    /**
     * Đọc một trường chuỗi bắt buộc và áp dụng giới hạn độ dài nếu được chỉ định.
     */
    private function requiredText(array $data, string $field, ?int $maxLength = null): string
    {
        $value = $data[$field] ?? null;
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException($field . ' là bắt buộc.');
        }
        $value = trim($value);
        if ($maxLength !== null && mb_strlen($value, 'UTF-8') > $maxLength) {
            throw new InvalidArgumentException($field . ' vượt quá độ dài cho phép.');
        }

        return $value;
    }

    /**
     * Đọc trường chuỗi tùy chọn và chuyển chuỗi rỗng thành NULL.
     */
    private function optionalText(array $data, string $field, ?int $maxLength = null): ?string
    {
        $value = $data[$field] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            throw new InvalidArgumentException($field . ' phải là chuỗi.');
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if ($maxLength !== null && mb_strlen($value, 'UTF-8') > $maxLength) {
            throw new InvalidArgumentException($field . ' vượt quá độ dài cho phép.');
        }

        return $value;
    }

    /**
     * Xác thực email tùy chọn.
     */
    private function optionalEmail(mixed $email): ?string
    {
        if ($email === null || $email === '') {
            return null;
        }
        if (!is_string($email)) {
            throw new InvalidArgumentException('email không hợp lệ.');
        }
        $email = strtolower(trim($email));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email, 'UTF-8') > 100) {
            throw new InvalidArgumentException('email không hợp lệ.');
        }

        return $email;
    }

    /**
     * Kiểm tra giá trị là số nguyên dương.
     */
    private function positiveInteger(mixed $value, string $field): int
    {
        if (!isPositiveInteger($value)) {
            throw new InvalidArgumentException($field . ' phải là số nguyên dương.');
        }

        return (int) $value;
    }

    /**
     * Kiểm tra ID tùy chọn.
     */
    private function optionalId(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->positiveInteger($value, $field);
    }

    /**
     * Xác thực danh sách dịch vụ còn hoạt động có thể gán cho một nhân viên.
     */
    private function validateStaffServiceIds(mixed $serviceIds): array
    {
        if (!is_array($serviceIds)) {
            throw new InvalidArgumentException('service_ids phải là danh sách mã dịch vụ.');
        }

        $serviceIds = array_values(array_unique(array_map(
            fn(mixed $serviceId): int => $this->positiveInteger($serviceId, 'service_id'),
            $serviceIds
        )));
        if ($serviceIds === []) {
            return [];
        }

        $placeholders = [];
        $parameters = [];
        foreach ($serviceIds as $index => $serviceId) {
            $placeholder = ':service_id_' . $index;
            $placeholders[] = $placeholder;
            $parameters[$placeholder] = $serviceId;
        }
        $statement = $this->pdo->prepare(
            'SELECT id FROM services
             WHERE is_active = 1 AND id IN (' . implode(', ', $placeholders) . ')'
        );
        $statement->execute($parameters);
        $activeIds = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
        if (count($activeIds) !== count($serviceIds)) {
            throw new InvalidArgumentException('Một hoặc nhiều dịch vụ không tồn tại hoặc đã ngừng hoạt động.');
        }

        return $serviceIds;
    }

    /**
     * Đồng bộ danh sách dịch vụ được giao cho nhân viên trong transaction hiện tại.
     */
    private function saveStaffServices(int $staffId, array $serviceIds): void
    {
        $this->pdo->prepare('DELETE FROM staff_services WHERE staff_id = :staff_id')
            ->execute(['staff_id' => $staffId]);
        if ($serviceIds === []) {
            return;
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO staff_services (staff_id, service_id)
             VALUES (:staff_id, :service_id)'
        );
        foreach ($serviceIds as $serviceId) {
            $statement->execute([
                'staff_id' => $staffId,
                'service_id' => $serviceId,
            ]);
        }
    }

    /**
     * Kiểm tra số nguyên không âm trong phạm vi kiểu DECIMAL(10,0).
     */
    private function nonNegativeInteger(mixed $value, string $field): int
    {
        if (is_int($value)) {
            $number = $value;
        } elseif (is_string($value) && preg_match('/^[0-9]+$/D', $value) === 1) {
            $number = filter_var($value, FILTER_VALIDATE_INT);
            if ($number === false) {
                throw new InvalidArgumentException($field . ' vượt quá phạm vi cho phép.');
            }
        } else {
            throw new InvalidArgumentException($field . ' phải là số nguyên không âm.');
        }

        if ($number < 0 || $number > 9999999999) {
            throw new InvalidArgumentException($field . ' vượt quá phạm vi cho phép.');
        }

        return $number;
    }

    /**
     * Kiểm tra số nguyên không âm hoặc NULL.
     */
    private function nullableNonNegativeInteger(mixed $value, string $field): ?int
    {
        return $value === null || $value === ''
            ? null
            : $this->nonNegativeInteger($value, $field);
    }

    /**
     * Kiểm tra cờ boolean 0/1.
     */
    private function booleanFlag(mixed $value, string $field): int
    {
        if ($value === 1 || $value === true || $value === '1') {
            return 1;
        }
        if ($value === 0 || $value === false || $value === '0') {
            return 0;
        }

        throw new InvalidArgumentException($field . ' phải là 0 hoặc 1.');
    }

    /**
     * Kiểm tra giờ và chuẩn hóa về H:i:s.
     */
    private function requiredTime(array $data, string $field): string
    {
        $value = $data[$field] ?? null;
        if (!isValidTime($value)) {
            throw new InvalidArgumentException($field . ' phải đúng định dạng H:i hoặc H:i:s.');
        }

        return strlen($value) === 5 ? $value . ':00' : $value;
    }

    /**
     * Chuẩn hóa thời điểm nhận từ form datetime-local hoặc định dạng MySQL.
     */
    private function dateTimeValue(mixed $value, string $field): string
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException($field . ' không hợp lệ.');
        }

        $formats = ['!Y-m-d H:i:s', '!Y-m-d\TH:i:s', '!Y-m-d\TH:i'];
        foreach ($formats as $format) {
            $dateTime = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if (
                $dateTime !== false
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            ) {
                return $dateTime->format('Y-m-d H:i:s');
            }
        }

        throw new InvalidArgumentException($field . ' phải là ngày giờ hợp lệ.');
    }

    /**
     * Kiểm tra phần trăm hoa hồng từ 0 đến 100.
     */
    private function percentageRate(mixed $value): string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            throw new InvalidArgumentException('commission_rate không hợp lệ.');
        }
        if (!is_numeric($value) || (float) $value < 0 || (float) $value > 100) {
            throw new InvalidArgumentException('commission_rate phải nằm trong khoảng 0 đến 100.');
        }

        return number_format((float) $value, 2, '.', '');
    }

    /**
     * Xóa một bản ghi theo ID từ bảng cố định trong model.
     */
    private function deleteById(string $table, int $id): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException('ID phải là số nguyên dương.');
        }
        $statement = $this->pdo->prepare('DELETE FROM ' . $table . ' WHERE id = :id');
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() === 0) {
            throw new InvalidArgumentException('Không tìm thấy dữ liệu cần xóa.');
        }
    }

    /**
     * Phân biệt bản ghi cập nhật không đổi với ID không tồn tại.
     */
    private function ensureRowExists(PDOStatement $statement, string $table, int $id): void
    {
        if ($statement->rowCount() > 0) {
            return;
        }
        $check = $this->pdo->prepare('SELECT 1 FROM ' . $table . ' WHERE id = :id');
        $check->execute(['id' => $id]);
        if ($check->fetchColumn() === false) {
            throw new InvalidArgumentException('Không tìm thấy dữ liệu cần cập nhật.');
        }
    }

    /**
     * Gắn danh sách trạng thái hợp lệ theo enum appointments.status.
     */
    private static function appointmentStatuses(): array
    {
        return ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show'];
    }
}
