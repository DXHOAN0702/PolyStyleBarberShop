<?php

require_once __DIR__ . '/../models/SiteModel.php';

class AdminController
{
    private $model;

    public function __construct()
    {
        $this->model = new SiteModel();
    }

    private function render($page, $title, $role = 'admin', $data = [])
    {
        extract($data);
        $pageTitle = $title;
        $adminRole = $role;
        $pageView = __DIR__ . '/../views/admin/' . $page . '.php';

        ob_start();
        require $pageView;
        $content = ob_get_clean();

        require __DIR__ . '/../views/admin/layout.php';
    }

    public function staffAppointments()
    {
        $this->render('staff-appointments', 'Lịch hẹn nhân viên', 'staff');
    }

    public function staffIncome()
    {
        $this->render('staff-income', 'Lịch làm việc và thu nhập', 'staff');
    }

    public function overview()
    {
        $this->render('overview', 'Tổng quan quản trị', 'admin');
    }

    public function appointments()
    {
        $this->render('appointments', 'Quản lý lịch hẹn', 'admin');
    }

    public function services()
    {
        $this->render('services', 'Dịch vụ và giá', 'admin', [
            'services' => $this->model->services(),
        ]);
    }

    public function staff()
    {
        $this->render('staff', 'Quản lý nhân sự', 'admin', [
            'barbers' => $this->model->barbers(),
        ]);
    }

    public function customers()
    {
        $this->render('customers', 'Quản lý khách hàng', 'admin');
    }

    public function revenue()
    {
        $this->render('revenue', 'Báo cáo doanh thu', 'admin');
    }
}
