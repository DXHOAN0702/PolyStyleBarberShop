<?php 

// Require file Common
require_once './commons/env.php'; // Khai báo biến môi trường
require_once './commons/function.php'; // Hàm hỗ trợ

require_once './controllers/SiteController.php';
require_once './controllers/AdminController.php';
require_once './controllers/AuthController.php';
require_once './controllers/CatalogController.php';
require_once './controllers/AppointmentController.php';
require_once './middleware/AuthMiddleware.php';

$controller = new SiteController();
$adminController = new AdminController();
$authMiddleware = new AuthMiddleware();
$act = $_GET['act'] ?? 'home';

switch ($act) {
    case 'getLocations':
        (new CatalogController())->getLocations();
        break;
    case 'getServices':
        (new CatalogController())->getServices();
        break;
    case 'getStaff':
        (new CatalogController())->getStaff();
        break;
    case 'getBookingInitData':
        (new CatalogController())->getBookingInitData();
        break;
    case 'getAvailableSlots':
        (new CatalogController())->getAvailableSlots();
        break;
    case 'createBooking':
        (new AppointmentController())->createBooking();
        break;
    case 'getAppointments':
        (new AppointmentController())->getAppointments();
        break;
    case 'cancelAppointment':
        (new AppointmentController())->cancelAppointment();
        break;
    case 'services':
        $controller->services();
        break;
    case 'barbers':
        $controller->barbers();
        break;
    case 'branches':
        $controller->branches();
        break;
    case 'styles':
        $controller->styles();
        break;
    case 'account':
        $authMiddleware->requireLogin();
        $controller->account();
        break;
    case 'login':
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            (new AuthController())->login();
        } else {
            $controller->login();
        }
        break;
    case 'register':
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            (new AuthController())->register();
        } else {
            $controller->register();
        }
        break;
    case 'logout':
        (new AuthController())->logout();
        break;
    case 'booking-service':
        $controller->bookingService();
        break;
    case 'booking-barber':
        $controller->bookingBarber();
        break;
    case 'booking-time':
        $controller->bookingTime();
        break;
    case 'booking-payment':
        $controller->bookingPayment();
        break;
    case 'staff-appointments':
        $authMiddleware->requireRole(['staff', 'admin']);
        $adminController->staffAppointments();
        break;
    case 'staff-income':
        $authMiddleware->requireRole(['staff', 'admin']);
        $adminController->staffIncome();
        break;
    case 'admin-overview':
        $authMiddleware->requireRole(['admin']);
        $adminController->overview();
        break;
    case 'admin-appointments':
        $authMiddleware->requireRole(['admin']);
        $adminController->appointments();
        break;
    case 'admin-services':
        $authMiddleware->requireRole(['admin']);
        $adminController->services();
        break;
    case 'admin-staff':
        $authMiddleware->requireRole(['admin']);
        $adminController->staff();
        break;
    case 'admin-customers':
        $authMiddleware->requireRole(['admin']);
        $adminController->customers();
        break;
    case 'admin-revenue':
        $authMiddleware->requireRole(['admin']);
        $adminController->revenue();
        break;
    case 'home':
    default:
        $controller->home();
        break;
}