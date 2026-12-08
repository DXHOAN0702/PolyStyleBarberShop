<?php

require_once __DIR__ . '/../models/StaffPortalModel.php';
require_once __DIR__ . '/../helpers/response.php';

class StaffPortalController
{
    private StaffPortalModel $model;

    /**
     * Khởi tạo controller API dành riêng cho nhân viên.
     */
    public function __construct(?StaffPortalModel $model = null)
    {
        $this->model = $model ?? new StaffPortalModel();
    }

    /**
     * Trả về lịch hẹn của nhân viên hiện tại.
     */
    public function appointments(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            jsonError('Phương thức không được hỗ trợ.', 405);
        }

        $staffId = $this->staffId();
        $date = $_GET['appointment_date'] ?? null;
        $status = $_GET['status'] ?? null;
        if (($date !== null && !is_string($date)) || ($status !== null && !is_string($status))) {
            jsonError('Bộ lọc ngày hoặc trạng thái không hợp lệ.', 422);
        }
        jsonSuccess($this->model->getAppointments($staffId, $date, $status));
    }

    /**
     * Cập nhật trạng thái lịch của nhân viên hiện tại.
     */
    public function updateAppointmentStatus(): void
    {
        $input = $this->readPostInput();
        if (!isPositiveInteger($input['appointment_id'] ?? null) || !is_string($input['status'] ?? null)) {
            jsonError('appointment_id hoặc status không hợp lệ.', 422);
        }

        try {
            $result = $this->model->updateAppointmentStatus(
                $this->staffId(),
                (int) $input['appointment_id'],
                $input['status']
            );
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 422);
            exit;
        }

        jsonSuccess($result, 'Đã cập nhật trạng thái lịch hẹn.');
    }

    /**
     * Trả về thống kê cá nhân theo ngày hoặc tháng được chọn.
     */
    public function stats(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            jsonError('Phương thức không được hỗ trợ.', 405);
        }

        $date = $_GET['date'] ?? null;
        $month = $_GET['month'] ?? null;
        if (($date !== null && !is_string($date)) || ($month !== null && !is_string($month))) {
            jsonError('Bộ lọc thống kê không hợp lệ.', 422);
        }

        try {
            $stats = $this->model->getStats($this->staffId(), $date, $month);
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 422);
            exit;
        }

        jsonSuccess($stats);
    }

    /**
     * Lấy lịch tuần và lịch theo ngày của nhân viên.
     */
    public function schedules(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            jsonError('Phương thức không được hỗ trợ.', 405);
        }

        $staffId = $this->staffId();
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        if (
            ($startDate !== null && !is_string($startDate))
            || ($endDate !== null && !is_string($endDate))
        ) {
            jsonError('Bộ lọc khoảng ngày không hợp lệ.', 422);
        }
        jsonSuccess([
            'weekly' => $this->model->getWeeklySchedules($staffId),
            'daily' => $this->model->getDailySchedules(
                $staffId,
                $startDate,
                $endDate
            ),
        ]);
    }

    /**
     * Lưu lịch làm việc tuần cho nhân viên hiện tại.
     */
    public function saveWeeklySchedule(): void
    {
        $input = $this->readPostInput();
        try {
            $result = $this->model->saveWeeklySchedule($this->staffId(), $input);
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 422);
            exit;
        }

        jsonSuccess($result, 'Đã lưu lịch làm việc tuần.');
    }

    /**
     * Lưu lịch làm việc của một ngày cho nhân viên hiện tại.
     */
    public function saveDailySchedule(): void
    {
        $input = $this->readPostInput();
        try {
            $result = $this->model->saveDailySchedule($this->staffId(), $input);
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 422);
        }

        jsonSuccess($result, 'Đã lưu lịch làm việc theo ngày.');
    }

    /**
     * Lấy staff_profiles.id từ tài khoản trong session, không nhận staff_id từ request.
     */
    private function staffId(): int
    {
        startSecureSession();
        $userId = $_SESSION['user']['id'] ?? null;
        if (!isPositiveInteger($userId)) {
            jsonError('Tài khoản nhân viên không hợp lệ.', 403);
            exit;
        }

        try {
            return $this->model->getStaffIdForUser((int) $userId);
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 403);
            exit;
        }
    }

    /**
     * Đọc JSON body hoặc form body của request POST.
     */
    private function readPostInput(): array
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            jsonError('Phương thức không được hỗ trợ.', 405);
            exit;
        }

        try {
            return readInput();
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 400);
            exit;
        }
    }
}
