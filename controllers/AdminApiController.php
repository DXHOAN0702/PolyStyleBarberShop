<?php

require_once __DIR__ . '/../models/AdminModel.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/media.php';

class AdminApiController
{
    private AdminModel $model;

    /**
     * Khởi tạo controller API quản trị.
     */
    public function __construct(?AdminModel $model = null)
    {
        $this->model = $model ?? new AdminModel();
    }

    /**
     * Xử lý CRUD chi nhánh.
     */
    public function locations(): void
    {
        $this->handleCrud('locations');
    }

    /**
     * Xử lý CRUD dịch vụ.
     */
    public function services(): void
    {
        $this->handleCrud('services');
    }

    /**
     * Xử lý CRUD mã khuyến mãi.
     */
    public function promotions(): void
    {
        $this->handleCrud('promotions');
    }

    /**
     * Tạo, cập nhật hoặc ngừng hoạt động hồ sơ staff.
     */
    public function staff(): void
    {
        $this->handleCrud('staff');
    }

    /**
     * Lấy danh sách lịch hẹn theo chi nhánh, thợ, ngày và trạng thái.
     */
    public function appointments(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            jsonError('Phương thức không được hỗ trợ.', 405);
        }

        try {
            jsonSuccess($this->model->getAppointments($_GET));
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 422);
        }
    }

    /**
     * Đổi trạng thái hoặc phân công lại lịch hẹn.
     */
    public function updateAppointment(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            jsonError('Phương thức không được hỗ trợ.', 405);
        }

        $input = $this->readRequestData();
        try {
            jsonSuccess($this->model->updateAppointment($input), 'Đã cập nhật lịch hẹn.');
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 422);
        }
    }

    /**
     * Trả về thống kê tổng quan khu vực quản trị.
     */
    public function overviewStats(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            jsonError('Phương thức không được hỗ trợ.', 405);
        }

        jsonSuccess($this->model->getOverviewStats());
    }

    /**
     * Điều phối thao tác đọc, tạo, sửa và xóa cho resource quản trị.
     */
    private function handleCrud(string $resource): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (
            $method === 'POST'
            && in_array($_POST['_method'] ?? null, ['PUT', 'PATCH'], true)
        ) {
            $method = $_POST['_method'];
        }

        try {
            if ($method === 'GET') {
                $data = match ($resource) {
                    'locations' => $this->model->getLocations(),
                    'services' => $this->model->getServices(),
                    'promotions' => $this->model->getPromotions(),
                    'staff' => $this->model->getStaff(),
                    default => throw new LogicException('Resource quản trị không được hỗ trợ.'),
                };
                jsonSuccess($data);
            }

            if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
                $input = $this->readRequestData();
                unset($input['_method']);
                if ($resource === 'staff' && array_key_exists('service_ids_present', $input)) {
                    $input['service_ids'] = $input['service_ids'] ?? [];
                    unset($input['service_ids_present']);
                }

                $imageField = match ($resource) {
                    'services' => ['image_url', 'service_image', 'services'],
                    'staff' => ['avatar_url', 'staff_avatar', 'staff'],
                    default => null,
                };
                $previousImage = null;
                if ($imageField !== null && $method !== 'POST') {
                    $idField = $resource === 'staff' ? 'staff_id' : 'id';
                    if (!isPositiveInteger($input[$idField] ?? null)) {
                        jsonError($idField . ' phải là số nguyên dương.', 422);
                    }
                    $previousImage = match ($resource) {
                        'services' => $this->model->getServiceImage((int) $input[$idField]),
                        'staff' => $this->model->getStaffAvatar((int) $input[$idField]),
                    };
                }
                $removeImage = $imageField !== null && ($input['remove_image'] ?? null) === '1';
                $uploadedImage = $imageField === null
                    ? null
                    : storeUploadedImage($imageField[1], $imageField[2]);
                if ($uploadedImage !== null) {
                    $input[$imageField[0]] = $uploadedImage;
                } elseif ($removeImage) {
                    $input[$imageField[0]] = null;
                }

                try {
                    $data = match ($resource) {
                        'locations' => ['id' => $this->model->saveLocation($input)],
                        'services' => ['id' => $this->model->saveService($input)],
                        'promotions' => ['id' => $this->model->savePromotion($input)],
                        'staff' => $this->model->saveStaff($input),
                        default => throw new LogicException('Resource quản trị không được hỗ trợ.'),
                    };
                } catch (Throwable $exception) {
                    deleteUploadedImage($uploadedImage, $imageField[2] ?? null);
                    throw $exception;
                }

                $savedImage = $imageField === null ? null : ($input[$imageField[0]] ?? null);
                if (
                    is_string($previousImage)
                    && $previousImage !== $savedImage
                ) {
                    deleteUploadedImage($previousImage, $imageField[2]);
                }
                jsonSuccess($data, 'Đã lưu dữ liệu.', $method === 'POST' ? 201 : 200);
            }

            if ($method === 'DELETE') {
                $input = $this->readRequestData();
                $idField = $resource === 'staff' ? 'staff_id' : 'id';
                $idValue = $input[$idField] ?? $_GET[$idField] ?? null;
                if (!isPositiveInteger($idValue)) {
                    jsonError($idField . ' phải là số nguyên dương.', 422);
                }

                $id = (int) $idValue;
                switch ($resource) {
                    case 'locations':
                        $this->model->deleteLocation($id);
                        break;
                    case 'services':
                        $this->model->deleteService($id);
                        break;
                    case 'promotions':
                        $this->model->deletePromotion($id);
                        break;
                    case 'staff':
                        $this->model->deleteStaff($id);
                        break;
                }
                jsonSuccess(['id' => $id], 'Đã xóa hoặc ngừng hoạt động dữ liệu.');
            }

            jsonError('Phương thức không được hỗ trợ.', 405);
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 422);
        } catch (PDOException $exception) {
            $errorInfo = $exception->errorInfo ?? [];
            if (($errorInfo[0] ?? null) === '23000') {
                jsonError('Không thể lưu hoặc xóa dữ liệu do trùng lặp hoặc đang được tham chiếu.', 409);
            }

            throw $exception;
        } catch (RuntimeException $exception) {
            jsonError($exception->getMessage(), 500);
        }
    }

    /**
     * Đọc dữ liệu JSON hoặc form-urlencoded từ body, không trộn với query string.
     */
    private function readRequestData(): array
    {
        try {
            return readInput();
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 400);
            exit;
        }
    }
}
