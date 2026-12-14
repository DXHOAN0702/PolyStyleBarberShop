<?php 

// Require file Common
require_once './commons/env.php'; // Khai báo biến môi trường
require_once './commons/function.php'; // Hàm hỗ trợ
require_once './helpers/response.php';
require_once './helpers/media.php';

require_once './controllers/SiteController.php';
require_once './controllers/AdminController.php';
require_once './controllers/AuthController.php';
require_once './controllers/CatalogController.php';
require_once './controllers/AppointmentController.php';
require_once './controllers/StaffPortalController.php';
require_once './controllers/AdminApiController.php';
require_once './middleware/AuthMiddleware.php';

$controller = new SiteController();
$adminController = new AdminController();
$authMiddleware = new AuthMiddleware();
$act = $_GET['act'] ?? 'home';
$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$effectiveMethod = $requestMethod;
if (
    $requestMethod === 'POST'
    && is_string($_POST['_method'] ?? null)
    && in_array(strtoupper($_POST['_method']), ['PUT', 'PATCH', 'DELETE'], true)
) {
    $effectiveMethod = strtoupper($_POST['_method']);
}

if (in_array($effectiveMethod, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !hasValidCsrfToken()) {
    if (isApiRequest()) {
        jsonError('Yêu cầu không hợp lệ hoặc CSRF token đã hết hạn.', 403);
    }

    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Yêu cầu không hợp lệ hoặc CSRF token đã hết hạn.');
}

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
    case 'staff-api-appointments':
        $authMiddleware->requireRole(['staff']);
        (new StaffPortalController())->appointments();
        break;
    case 'staff-api-update-status':
        $authMiddleware->requireRole(['staff']);
        (new StaffPortalController())->updateAppointmentStatus();
        break;
    case 'staff-api-stats':
        $authMiddleware->requireRole(['staff']);
        (new StaffPortalController())->stats();
        break;
    case 'staff-api-schedules':
        $authMiddleware->requireRole(['staff']);
        (new StaffPortalController())->schedules();
        break;
    case 'staff-api-save-weekly-schedule':
        $authMiddleware->requireRole(['staff']);
        (new StaffPortalController())->saveWeeklySchedule();
        break;
    case 'staff-api-save-daily-schedule':
        $authMiddleware->requireRole(['staff']);
        (new StaffPortalController())->saveDailySchedule();
        break;
    case 'admin-api-locations':
        $authMiddleware->requireRole(['admin']);
        (new AdminApiController())->locations();
        break;
    case 'admin-api-services':
        $authMiddleware->requireRole(['admin']);
        (new AdminApiController())->services();
        break;
    case 'admin-api-promotions':
        $authMiddleware->requireRole(['admin']);
        (new AdminApiController())->promotions();
        break;
    case 'admin-api-staff':
        $authMiddleware->requireRole(['admin']);
        (new AdminApiController())->staff();
        break;
    case 'admin-api-appointments':
        $authMiddleware->requireRole(['admin']);
        (new AdminApiController())->appointments();
        break;
    case 'admin-api-update-appointment':
        $authMiddleware->requireRole(['admin']);
        (new AdminApiController())->updateAppointment();
        break;
    case 'admin-api-overview-stats':
        $authMiddleware->requireRole(['admin']);
        (new AdminApiController())->overviewStats();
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
        $authMiddleware->requireRole(['staff']);
        $adminController->staffAppointments();
        break;
    case 'staff-income':
        $authMiddleware->requireRole(['staff']);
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
    case 'admin-locations':
        $authMiddleware->requireRole(['admin']);
        $adminController->locations();
        break;
    case 'admin-services':
        $authMiddleware->requireRole(['admin']);
        $adminController->services();
        break;
    case 'admin-promotions':
        $authMiddleware->requireRole(['admin']);
        $adminController->promotions();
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