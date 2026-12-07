<?php

require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../helpers/response.php';

class AppointmentController
{
    private AppointmentModel $model;

    /**
     * Khởi tạo controller lịch hẹn.
     */
    public function __construct(?AppointmentModel $model = null)
    {
        $this->model = $model ?? new AppointmentModel();
    }

    /**
     * Tạo lịch hẹn cho khách đã đăng nhập hoặc khách vãng lai.
     */
    public function createBooking(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            jsonError('Phương thức không được hỗ trợ.', 405);
        }

        try {
            $input = readInput();
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 400);
        }

        startSecureSession();
        $user = $_SESSION['user'] ?? null;
        if (is_array($user) && ($user['role'] ?? null) === 'customer') {
            $input['customer_id'] = $user['id'];
            unset($input['guest_name'], $input['guest_phone']);
        } else {
            unset($input['customer_id']);
        }

        try {
            $booking = $this->model->createBooking($input);
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 422);
        }

        jsonSuccess($booking, 'Đặt lịch thành công.', 201);
    }

    /**
     * Trả về lịch của khách đăng nhập hoặc khách vãng lai theo số điện thoại.
     */
    public function getAppointments(): void
    {
        startSecureSession();
        $user = $_SESSION['user'] ?? null;

        if (is_array($user) && ($user['role'] ?? null) === 'customer') {
            jsonSuccess($this->model->getAppointments((int) $user['id']));
        }

        if (is_array($user)) {
            jsonError('Bạn không có quyền xem lịch khách hàng.', 403);
        }

        $guestPhone = $_GET['guest_phone'] ?? null;
        if (!is_string($guestPhone) || !isValidPhoneNumber($guestPhone)) {
            jsonError('guest_phone không hợp lệ.', 422);
        }

        jsonSuccess($this->model->getAppointments(null, $guestPhone));
    }

    /**
     * Hủy lịch thuộc tài khoản hiện tại hoặc số điện thoại khách vãng lai.
     */
    public function cancelAppointment(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            jsonError('Phương thức không được hỗ trợ.', 405);
        }

        try {
            $input = readInput();
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 400);
        }

        $appointmentId = $input['appointment_id'] ?? null;
        if (!isPositiveInteger($appointmentId)) {
            jsonError('appointment_id phải là số nguyên dương.', 422);
        }

        $cancelReason = $input['cancel_reason'] ?? null;
        if ($cancelReason !== null && !is_string($cancelReason)) {
            jsonError('cancel_reason phải là chuỗi.', 422);
        }
        if (is_string($cancelReason) && mb_strlen(trim($cancelReason), 'UTF-8') > 255) {
            jsonError('cancel_reason không được vượt quá 255 ký tự.', 422);
        }

        startSecureSession();
        $user = $_SESSION['user'] ?? null;
        if (is_array($user) && ($user['role'] ?? null) === 'customer') {
            $customerId = (int) $user['id'];
            $guestPhone = null;
            $cancelledBy = $customerId;
        } else {
            if (is_array($user)) {
                jsonError('Bạn không có quyền hủy lịch khách hàng.', 403);
            }

            $customerId = null;
            $guestPhone = $input['guest_phone'] ?? null;
            if (!is_string($guestPhone) || !isValidPhoneNumber($guestPhone)) {
                jsonError('guest_phone không hợp lệ.', 422);
            }
            $cancelledBy = null;
        }

        try {
            $result = $this->model->cancelAppointment(
                (int) $appointmentId,
                $customerId,
                $guestPhone,
                $cancelReason,
                $cancelledBy
            );
        } catch (InvalidArgumentException $exception) {
            jsonError($exception->getMessage(), 422);
        }

        jsonSuccess($result, 'Đã hủy lịch hẹn.');
    }
}
