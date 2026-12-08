<?php

require_once __DIR__ . '/../models/AdminModel.php';
require_once __DIR__ . '/../models/StaffPortalModel.php';

class AdminController
{
    private AdminModel $model;
    private ?StaffPortalModel $staffModel;

    /**
     * Khởi tạo các model cho trang quản trị và nhân viên.
     */
    public function __construct(?AdminModel $model = null, ?StaffPortalModel $staffModel = null)
    {
        $this->model = $model ?? new AdminModel();
        $this->staffModel = $staffModel;
    }

    /**
     * Kết xuất một trang quản trị cùng thông tin tài khoản hiện tại.
     */
    private function render(string $page, string $title, string $role = 'admin', array $data = []): void
    {
        startSecureSession();
        $data['currentUser'] = $_SESSION['user'] ?? [];
        extract($data);
        $pageTitle = $title;
        $adminRole = $role;
        $pageView = __DIR__ . '/../views/admin/' . $page . '.php';

        ob_start();
        require $pageView;
        $content = ob_get_clean();

        require __DIR__ . '/../views/admin/layout.php';
    }

    /**
     * Hiển thị lịch hẹn của nhân viên đang đăng nhập.
     */
    public function staffAppointments(): void
    {
        $staffId = $this->currentStaffId();
        $date = $_GET['appointment_date'] ?? null;
        $status = $_GET['status'] ?? null;
        if (($date !== null && !is_string($date)) || ($status !== null && !is_string($status))) {
            throw new InvalidArgumentException('Bộ lọc lịch hẹn không hợp lệ.');
        }
        $appointments = $this->staffModel()->getAppointments($staffId, $date, $status);
        $this->render('staff-appointments', 'Lịch hẹn nhân viên', 'staff', [
            'appointments' => $appointments,
            'appointmentDate' => $date ?? (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d'),
        ]);
    }

    /**
     * Hiển thị thống kê thu nhập và lịch làm việc của nhân viên.
     */
    public function staffIncome(): void
    {
        $staffId = $this->currentStaffId();
        $month = $_GET['month'] ?? (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m');
        if (!is_string($month)) {
            throw new InvalidArgumentException('month không hợp lệ.');
        }
        $today = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $weekStart = $today->modify('monday this week');
        $weekEnd = $weekStart->modify('+6 days');

        $this->render('staff-income', 'Lịch làm việc và thu nhập', 'staff', [
            'stats' => $this->staffModel()->getStats($staffId, null, $month),
            'month' => $month,
            'weeklySchedules' => $this->staffModel()->getWeeklySchedules($staffId),
            'dailySchedules' => $this->staffModel()->getDailySchedules(
                $staffId,
                $weekStart->format('Y-m-d'),
                $weekEnd->format('Y-m-d')
            ),
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
        ]);
    }

    /**
     * Hiển thị tổng quan từ số liệu lịch hẹn và doanh thu trong cơ sở dữ liệu.
     */
    public function overview(): void
    {
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
        $stats = $this->model->getOverviewStats();
        $revenueReport = $this->model->getRevenueReport();
        $todayAppointments = $this->model->getAppointments(['appointment_date' => $today]);
        $this->render('overview', 'Tổng quan quản trị', 'admin', [
            'stats' => $stats,
            'monthlyStats' => $revenueReport['monthly_stats'],
            'monthlyRevenue' => $revenueReport['monthly_revenue'],
            'todayAppointments' => $todayAppointments,
        ]);
    }

    /**
     * Hiển thị và lọc lịch hẹn toàn hệ thống.
     */
    public function appointments(): void
    {
        $filters = array_intersect_key($_GET, array_flip(['location_id', 'staff_id', 'appointment_date', 'status']));
        foreach ($filters as $value) {
            if (!is_string($value)) {
                throw new InvalidArgumentException('Bộ lọc lịch hẹn không hợp lệ.');
            }
        }
        $this->render('appointments', 'Quản lý lịch hẹn', 'admin', [
            'appointments' => $this->model->getAppointments($filters),
            'locations' => $this->model->getLocations(),
            'staffProfiles' => $this->model->getStaff(),
            'filters' => $filters,
        ]);
    }

    /**
     * Hiển thị dịch vụ từ cơ sở dữ liệu.
     */
    public function services(): void
    {
        $this->render('services', 'Dịch vụ và giá', 'admin', [
            'services' => $this->model->getServices(),
        ]);
    }

    /**
     * Hiển thị tài khoản staff và hồ sơ nhân viên từ cơ sở dữ liệu.
     */
    public function staff(): void
    {
        $this->render('staff', 'Quản lý nhân sự', 'admin', [
            'staffProfiles' => $this->model->getStaff(),
            'locations' => $this->model->getLocations(),
            'services' => $this->model->getServices(),
        ]);
    }

    /**
     * Hiển thị danh sách khách hàng và lịch sử đặt lịch.
     */
    public function customers(): void
    {
        $this->render('customers', 'Quản lý khách hàng', 'admin', [
            'customers' => $this->model->getCustomers(),
        ]);
    }

    /**
     * Hiển thị báo cáo doanh thu theo tháng, dịch vụ và chi nhánh.
     */
    public function revenue(): void
    {
        $this->render('revenue', 'Báo cáo doanh thu', 'admin', [
            'report' => $this->model->getRevenueReport(),
        ]);
    }

    /**
     * Hiển thị danh sách chi nhánh quản trị.
     */
    public function locations(): void
    {
        $this->render('locations', 'Quản lý chi nhánh', 'admin', [
            'locations' => $this->model->getLocations(),
        ]);
    }

    /**
     * Hiển thị danh sách mã khuyến mãi quản trị.
     */
    public function promotions(): void
    {
        $this->render('promotions', 'Quản lý khuyến mãi', 'admin', [
            'promotions' => $this->model->getPromotions(),
        ]);
    }

    /**
     * Lấy hồ sơ thợ gắn với tài khoản đang đăng nhập.
     */
    private function currentStaffId(): int
    {
        startSecureSession();

        $userId = $_SESSION['user']['id'] ?? null;
        if (!isPositiveInteger($userId)) {
            throw new InvalidArgumentException('Tài khoản nhân viên không hợp lệ.');
        }

        return $this->staffModel()->getStaffIdForUser((int) $userId);
    }

    /**
     * Khởi tạo model nhân viên khi trang staff cần truy vấn dữ liệu.
     */
    private function staffModel(): StaffPortalModel
    {
        return $this->staffModel ??= new StaffPortalModel();
    }
}
