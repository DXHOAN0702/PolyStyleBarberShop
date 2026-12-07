<?php

require_once __DIR__ . '/../models/LocationModel.php';
require_once __DIR__ . '/../models/ServiceModel.php';
require_once __DIR__ . '/../models/StaffModel.php';
require_once __DIR__ . '/../models/AvailabilityModel.php';
require_once __DIR__ . '/../helpers/response.php';

class CatalogController
{
    private LocationModel $locationModel;
    private ServiceModel $serviceModel;
    private StaffModel $staffModel;
    private AvailabilityModel $availabilityModel;

    /**
     * Khởi tạo các model danh mục và dùng chung kết nối cơ sở dữ liệu.
     */
    public function __construct(
        ?LocationModel $locationModel = null,
        ?ServiceModel $serviceModel = null,
        ?StaffModel $staffModel = null,
        ?AvailabilityModel $availabilityModel = null
    ) {
        if (
            $locationModel !== null
            && $serviceModel !== null
            && $staffModel !== null
            && $availabilityModel !== null
        ) {
            $this->locationModel = $locationModel;
            $this->serviceModel = $serviceModel;
            $this->staffModel = $staffModel;
            $this->availabilityModel = $availabilityModel;
            return;
        }

        $pdo = require __DIR__ . '/../config/database.php';
        $this->locationModel = $locationModel ?? new LocationModel($pdo);
        $this->serviceModel = $serviceModel ?? new ServiceModel($pdo);
        $this->staffModel = $staffModel ?? new StaffModel($pdo);
        $this->availabilityModel = $availabilityModel ?? new AvailabilityModel($pdo);
    }

    /**
     * Trả về danh sách chi nhánh đang hoạt động dưới dạng JSON.
     */
    public function getLocations(): void
    {
        jsonSuccess($this->locationModel->getActiveLocations());
    }

    /**
     * Trả về danh sách dịch vụ đang hoạt động dưới dạng JSON.
     */
    public function getServices(): void
    {
        $serviceIds = $this->requestedServiceIds();
        jsonSuccess($this->serviceModel->getActiveServices($serviceIds));
    }

    /**
     * Trả về danh sách thợ theo bộ lọc chi nhánh hoặc dịch vụ.
     */
    public function getStaff(): void
    {
        [$locationId, $serviceId] = $this->requestedStaffFilters();
        jsonSuccess($this->staffModel->getActiveStaff($locationId, $serviceId));
    }

    /**
     * Trả về dữ liệu ban đầu cần thiết cho giao diện đặt lịch.
     */
    public function getBookingInitData(): void
    {
        [$locationId, $serviceId] = $this->requestedStaffFilters();
        $serviceIds = $this->requestedServiceIds();

        jsonSuccess([
            'locations' => $this->locationModel->getActiveLocations(),
            'services' => $this->serviceModel->getActiveServices($serviceIds),
            'staff' => $this->staffModel->getActiveStaff($locationId, $serviceId),
        ]);
    }

    /**
     * Kiểm tra dữ liệu đặt lịch và trả về các khung giờ còn trống.
     */
    public function getAvailableSlots(): void
    {
        try {
            $input = array_merge($_GET, readInput());
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 400);
        }

        $errors = [];
        foreach (['location_id', 'staff_id'] as $field) {
            if (!isPositiveInteger($input[$field] ?? null)) {
                $errors[$field] = $field . ' phải là số nguyên dương.';
            }
        }

        $appointmentDate = $input['appointment_date'] ?? null;
        if (!isValidDateYmd($appointmentDate)) {
            $errors['appointment_date'] = 'Ngày hẹn phải đúng định dạng Y-m-d.';
        }

        $serviceIds = $input['service_ids'] ?? null;
        if (is_string($serviceIds)) {
            $serviceIds = explode(',', $serviceIds);
        }

        if (!is_array($serviceIds) || $serviceIds === []) {
            $errors['service_ids'] = 'Vui lòng chọn ít nhất một dịch vụ.';
        } else {
            $validatedIds = [];
            foreach ($serviceIds as $serviceId) {
                if (!isPositiveInteger($serviceId)) {
                    $errors['service_ids'] = 'Mỗi service_id phải là số nguyên dương.';
                    break;
                }

                $validatedIds[] = (int) $serviceId;
            }
            $serviceIds = array_values(array_unique($validatedIds));
        }

        if ($errors !== []) {
            jsonError('Dữ liệu đặt lịch không hợp lệ.', 422, $errors);
        }

        try {
            $data = $this->availabilityModel->getAvailableSlots(
                (int) $input['location_id'],
                (int) $input['staff_id'],
                $appointmentDate,
                $serviceIds
            );
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 422);
        }

        jsonSuccess($data);
    }

    /**
     * Đọc và kiểm tra danh sách service_ids từ query string.
     */
    private function requestedServiceIds(): ?array
    {
        if (!array_key_exists('service_ids', $_GET)) {
            return null;
        }

        $serviceIds = $_GET['service_ids'];
        if (is_string($serviceIds)) {
            $serviceIds = explode(',', $serviceIds);
        }

        if (!is_array($serviceIds) || $serviceIds === []) {
            jsonError('service_ids phải là danh sách mã dịch vụ.', 400);
        }

        $validatedIds = [];
        foreach ($serviceIds as $serviceId) {
            if (!isPositiveInteger($serviceId)) {
                jsonError('Mỗi service_id phải là số nguyên dương.', 400);
            }

            $validatedIds[] = (int) $serviceId;
        }

        return array_values(array_unique($validatedIds));
    }

    /**
     * Đọc các bộ lọc chi nhánh và dịch vụ dành cho danh sách thợ.
     */
    private function requestedStaffFilters(): array
    {
        return [
            $this->requestedOptionalPositiveInteger('location_id'),
            $this->requestedOptionalPositiveInteger('service_id'),
        ];
    }

    /**
     * Đọc một query parameter tùy chọn và kiểm tra số nguyên dương.
     */
    private function requestedOptionalPositiveInteger(string $key): ?int
    {
        if (!array_key_exists($key, $_GET)) {
            return null;
        }

        if (!isPositiveInteger($_GET[$key])) {
            jsonError($key . ' phải là số nguyên dương.', 400);
        }

        return (int) $_GET[$key];
    }
}
