<?php

require_once __DIR__ . '/../helpers/response.php';

class AuthMiddleware
{
    private const ALLOWED_ROLES = ['customer', 'staff', 'admin'];

    /**
     * Chặn request nếu chưa có người dùng đăng nhập.
     */
    public function requireLogin(): void
    {
        startSecureSession();

        if (
            !isset($_SESSION['user'])
            || !is_array($_SESSION['user'])
            || !isset($_SESSION['user']['id'])
            || !isset($_SESSION['user']['role'])
        ) {
            if (isApiRequest()) {
                jsonError('Vui lòng đăng nhập để tiếp tục.', 401);
            }

            $baseUrl = defined('BASE_URL') ? BASE_URL : '/';
            redirectWithFlash($baseUrl . '?act=login', 'error', 'Vui lòng đăng nhập để tiếp tục.');
        }
    }

    /**
     * Chỉ cho phép các role hợp lệ được truy cập tài nguyên.
     *
     * @param string[] $roles
     */
    public function requireRole(array $roles): void
    {
        $this->requireLogin();

        foreach ($roles as $role) {
            if (!in_array($role, self::ALLOWED_ROLES, true)) {
                throw new InvalidArgumentException('Role được yêu cầu không hợp lệ.');
            }
        }

        if (!in_array($_SESSION['user']['role'], $roles, true)) {
            if (isApiRequest()) {
                jsonError('Bạn không có quyền thực hiện thao tác này.', 403);
            }

            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            exit('Bạn không có quyền truy cập trang này.');
        }
    }
}
