<?php

require_once __DIR__ . '/../models/AuthModel.php';
require_once __DIR__ . '/../helpers/response.php';

class AuthController
{
    private ?AuthModel $model;

    public function __construct(?AuthModel $model = null)
    {
        $this->model = $model;
    }

    /**
     * Đăng ký tài khoản khách hàng mới.
     */
    public function register(): void
    {
        try {
            $input = readInput();
        } catch (InvalidArgumentException $exception) {
            $this->respond(false, $exception->getMessage(), 400, null, ['request' => 'JSON không hợp lệ.'], 'register');
        }

        $fullName = $input['full_name'] ?? null;
        if (is_string($fullName)) {
            $fullName = trim($fullName);
        }

        $phone = $input['phone'] ?? null;
        $phoneNormalizationError = null;
        if (is_string($phone) && trim($phone) !== '') {
            try {
                $phone = normalizePhone($phone);
            } catch (InvalidArgumentException $exception) {
                $phoneNormalizationError = $exception->getMessage();
            }
        }

        $email = $input['email'] ?? null;
        if (is_string($email)) {
            $email = strtolower(trim($email));
            if ($email === '') {
                $email = null;
            }
        }

        $password = $input['password'] ?? null;
        $validationData = [
            'full_name' => $fullName,
            'phone' => $phone,
            'password' => $password,
        ];
        $rules = [
            'full_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'phone', 'max:15'],
            'password' => ['required', 'string', 'min:6'],
        ];

        if ($email !== null) {
            $validationData['email'] = $email;
            $rules['email'] = ['email', 'max:100'];
        }

        $errors = validateInput($validationData, $rules);
        if (!in_array($input['terms'] ?? null, ['1', 'on', 1, true], true)) {
            $errors['terms'] = 'Bạn cần đồng ý với điều khoản sử dụng để đăng ký.';
        }
        if ($phoneNormalizationError !== null) {
            $errors['phone'] = $phoneNormalizationError;
        }
        if (
            array_key_exists('confirm_password', $input)
            && $input['confirm_password'] !== $password
        ) {
            $errors['confirm_password'] = 'Mật khẩu xác nhận không khớp.';
        }

        if ($errors !== []) {
            $this->respond(false, 'Vui lòng kiểm tra lại thông tin.', 422, null, $errors, 'register');
        }

        $model = $this->model();
        if ($model->phoneExists($phone)) {
            $errors['phone'] = 'Số điện thoại đã được sử dụng.';
        }
        if ($email !== null && $model->emailExists($email)) {
            $errors['email'] = 'Email đã được sử dụng.';
        }
        if ($errors !== []) {
            $this->respond(false, 'Thông tin đăng ký đã tồn tại.', 409, null, $errors, 'register');
        }

        try {
            $userId = $model->createCustomer($fullName, $phone, $email, $password);
        } catch (PDOException $exception) {
            $errorInfo = $exception->errorInfo ?? [];
            $isDuplicateKey = ($errorInfo[0] ?? null) === '23000'
                && (int) ($errorInfo[1] ?? 0) === 1062;

            if (!$isDuplicateKey) {
                throw $exception;
            }

            $this->respond(
                false,
                'Số điện thoại hoặc email đã được sử dụng.',
                409,
                null,
                ['account' => 'Thông tin đăng ký đã tồn tại.'],
                'register'
            );
        }

        $this->respond(
            true,
            'Đăng ký thành công. Vui lòng đăng nhập.',
            201,
            ['user_id' => $userId],
            null,
            'login'
        );
    }

    /**
     * Đăng nhập bằng số điện thoại hoặc email.
     */
    public function login(): void
    {
        try {
            $input = readInput();
        } catch (InvalidArgumentException $exception) {
            $this->respond(false, $exception->getMessage(), 400, null, ['request' => 'JSON không hợp lệ.'], 'login');
        }

        $remember = in_array($input['remember'] ?? null, ['1', 'on', 1, true], true);
        $login = $input['login'] ?? null;
        if (is_string($login)) {
            $login = trim($login);
        }

        $password = $input['password'] ?? null;
        $errors = validateInput(
            ['login' => $login, 'password' => $password],
            ['login' => ['required', 'string', 'max:100'], 'password' => ['required', 'string']]
        );
        if ($errors !== []) {
            $this->respond(false, 'Vui lòng nhập thông tin đăng nhập.', 422, null, $errors, 'login');
        }

        $user = $this->model()->findByLogin($login);
        if ($user === null) {
            $this->respond(false, 'Thông tin đăng nhập không chính xác.', 401, null, null, 'login');
        }

        if ($user['status'] === 'banned') {
            $this->respond(false, 'Tài khoản đã bị khóa.', 403, null, null, 'login');
        }

        if ($user['status'] !== 'active') {
            $this->respond(false, 'Tài khoản hiện không thể đăng nhập.', 403, null, null, 'login');
        }

        if (!password_verify($password, $user['password_hash'])) {
            $this->respond(false, 'Thông tin đăng nhập không chính xác.', 401, null, null, 'login');
        }

        startSecureSession();
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Không thể tạo session đăng nhập mới.');
        }

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'phone' => $user['phone'],
            'email' => $user['email'],
            'avatar_url' => $user['avatar_url'],
            'staff_profile_id' => $user['staff_profile_id'] === null ? null : (int) $user['staff_profile_id'],
            'location_id' => $user['location_id'] === null ? null : (int) $user['location_id'],
        ];
        setRememberedSession($remember);

        $redirectsByRole = [
            'customer' => 'home',
            'staff' => 'staff-appointments',
            'admin' => 'admin-overview',
        ];
        if (!isset($redirectsByRole[$user['role']])) {
            throw new UnexpectedValueException('Role tài khoản không được hỗ trợ.');
        }

        $redirectAct = $redirectsByRole[$user['role']];
        $baseUrl = defined('BASE_URL') ? BASE_URL : '/';

        $this->respond(
            true,
            'Đăng nhập thành công.',
            200,
            [
                'user' => $_SESSION['user'],
                'redirect_url' => $baseUrl . '?act=' . rawurlencode($redirectAct),
            ],
            null,
            $redirectAct
        );
    }

    /**
     * Đăng xuất bằng POST để không làm thay đổi trạng thái qua liên kết GET.
     */
    public function logout(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->respond(false, 'Phương thức không được hỗ trợ.', 405, null, null, 'home');
        }

        destroySession();
        if (isApiRequest()) {
            jsonSuccess(null, 'Đăng xuất thành công.');
        }

        $baseUrl = defined('BASE_URL') ? BASE_URL : '/';
        header('Location: ' . $baseUrl . '?act=home', true, 303);
        exit;
    }

    private function model(): AuthModel
    {
        if ($this->model === null) {
            $this->model = new AuthModel();
        }

        return $this->model;
    }

    /** @return never */
    private function respond(
        bool $success,
        string $message,
        int $statusCode,
        mixed $data,
        mixed $errors,
        string $redirectAct
    ): void {
        if (isApiRequest()) {
            if ($success) {
                jsonSuccess($data, $message, $statusCode);
            }

            jsonError($message, $statusCode, $errors);
        }

        if (!$success && is_array($errors)) {
            $details = array_values(array_unique(array_filter($errors, 'is_string')));
            if ($details !== []) {
                $message .= ' ' . implode(' ', $details);
            }
        }

        $type = $success ? 'success' : 'error';
        $baseUrl = defined('BASE_URL') ? BASE_URL : '/';
        redirectWithFlash($baseUrl . '?act=' . rawurlencode($redirectAct), $type, $message);
    }
}
