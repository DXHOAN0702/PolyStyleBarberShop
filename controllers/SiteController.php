<?php

require_once __DIR__ . '/../models/SiteModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';

class SiteController
{
    private SiteModel $model;

    /**
     * Khởi tạo model dữ liệu hiển thị công khai.
     */
    public function __construct()
    {
        $this->model = new SiteModel();
    }

    /**
     * Kết xuất trang cùng dữ liệu cần thiết từ controller.
     */
    private function render($page, $title, $data = [])
    {
        $data['footerBranches'] = $this->model->branches();
        extract($data);
        $pageTitle = $title;
        $pageView = __DIR__ . '/../views/pages/' . $page . '.php';

        ob_start();
        require $pageView;
        $content = ob_get_clean();

        require __DIR__ . '/../views/layout.php';
    }

    /**
     * Hiển thị trang chủ với danh mục hiện đang hoạt động.
     */
    public function home()
    {
        $services = $this->model->services();
        $branches = $this->model->branches();
        $barbers = $this->model->barbers();
        $ratingCount = array_sum(array_map(static fn(array $barber): int => (int) $barber['rating_count'], $barbers));
        $weightedRating = $ratingCount > 0
            ? array_sum(array_map(
                static fn(array $barber): float => (float) $barber['rating_avg'] * (int) $barber['rating_count'],
                $barbers
            )) / $ratingCount
            : null;

        $this->render('home', 'Trang chủ', [
            'featuredServices' => array_slice($services, 0, 3),
            'branch' => $branches[0] ?? null,
            'activePromotions' => $this->model->activePromotions(),
            'catalogStats' => [
                'services' => count($services),
                'branches' => count($branches),
                'staff' => count($barbers),
                'rating_count' => $ratingCount,
                'rating_avg' => $weightedRating,
            ],
        ]);
    }

    /**
     * Hiển thị dịch vụ đang được quản trị viên bật.
     */
    public function services()
    {
        $this->render('services', 'Dịch vụ', ['services' => $this->model->services()]);
    }

    /**
     * Hiển thị và lọc danh sách nhân viên đang hoạt động.
     */
    public function barbers()
    {
        $locationId = $this->optionalPositiveQuery('location_id');
        $serviceId = $this->optionalPositiveQuery('service_id');
        $this->render('barbers', 'Thợ cắt tóc', [
            'barbers' => $this->model->barbers($locationId, $serviceId),
            'branches' => $this->model->branches(),
            'selectedLocationId' => $locationId,
        ]);
    }

    /**
     * Hiển thị các chi nhánh đang hoạt động.
     */
    public function branches()
    {
        $this->render('branches', 'Chi nhánh', ['branches' => $this->model->branches()]);
    }

    /**
     * Hiển thị bộ sưu tập mẫu tóc biên tập.
     */
    public function styles()
    {
        $this->render('styles', 'Mẫu tóc', ['styles' => $this->model->styles()]);
    }

    /**
     * Hiển thị thông tin tài khoản và lịch hẹn của khách đã đăng nhập.
     */
    public function account()
    {
        startSecureSession();
        $user = $_SESSION['user'];
        $appointments = ($user['role'] ?? null) === 'customer'
            ? (new AppointmentModel())->getAppointments((int) $user['id'])
            : [];
        $this->render('account', 'Tài khoản', [
            'appointments' => $appointments,
            'currentUser' => $user,
        ]);
    }

    /**
     * Hiển thị trang đăng nhập.
     */
    public function login()
    {
        $this->render('login', 'Đăng nhập');
    }

    /**
     * Hiển thị trang đăng ký.
     */
    public function register()
    {
        $this->render('register', 'Đăng ký');
    }

    /**
     * Hiển thị bước chọn chi nhánh và dịch vụ đặt lịch.
     */
    public function bookingService()
    {
        $this->render('booking-service', 'Đặt lịch - Chọn dịch vụ', [
            'services' => $this->model->services(),
            'branches' => $this->model->branches(),
            'selectedServiceId' => $this->optionalPositiveQuery('service_id'),
            'selectedLocationId' => $this->optionalPositiveQuery('location_id'),
        ]);
    }

    /**
     * Hiển thị bước chọn nhân viên đang hoạt động.
     */
    public function bookingBarber()
    {
        $this->render('booking-barber', 'Đặt lịch - Chọn thợ', [
            'barbers' => $this->model->barbers(),
        ]);
    }

    /**
     * Hiển thị bước chọn ngày và khung giờ.
     */
    public function bookingTime()
    {
        $this->render('booking-time', 'Đặt lịch - Chọn giờ');
    }

    /**
     * Hiển thị bước xác nhận và thông tin liên hệ đặt lịch.
     */
    public function bookingPayment()
    {
        startSecureSession();
        $this->render('booking-payment', 'Đặt lịch - Thanh toán', [
            'currentUser' => $_SESSION['user'] ?? null,
        ]);
    }

    /**
     * Đọc một bộ lọc ID tùy chọn từ query string.
     */
    private function optionalPositiveQuery(string $key): ?int
    {
        if (!array_key_exists($key, $_GET) || $_GET[$key] === '') {
            return null;
        }

        $value = $_GET[$key];
        if (!is_string($value) && !is_int($value)) {
            throw new InvalidArgumentException($key . ' không hợp lệ.');
        }

        $validated = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($validated === false) {
            throw new InvalidArgumentException($key . ' phải là số nguyên dương.');
        }

        return (int) $validated;
    }
}
