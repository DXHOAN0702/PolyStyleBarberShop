<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Poly Style Barber</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css">
</head>
<body class="admin-body">
    <aside class="admin-sidebar">
        <a class="brand brand-light admin-brand" href="<?= BASE_URL ?>?act=<?= $adminRole === 'staff' ? 'staff-appointments' : 'admin-overview' ?>">
            <span class="brand-mark">P</span>
            <span class="brand-name">POLY<br>STYLE<br>BARBER</span>
        </a>
        <?php if ($adminRole === 'staff'): ?>
            <div class="admin-sidebar-menu">
                <small>KHÔNG GIAN NHÂN VIÊN</small>
                <a class="<?= ($_GET['act'] ?? '') === 'staff-appointments' ? 'active' : '' ?>" href="<?= BASE_URL ?>?act=staff-appointments">Lịch hẹn của tôi</a>
                <a class="<?= ($_GET['act'] ?? '') === 'staff-income' ? 'active' : '' ?>" href="<?= BASE_URL ?>?act=staff-income">Lịch làm việc &amp; Thu nhập</a>
            </div>
            <div class="admin-profile">
                <small>CHI NHÁNH QUẬN 1</small>
                <strong>Minh Khang</strong>
                <span>Master barber</span>
                <form action="<?= BASE_URL ?>?act=logout" method="post">
                    <button type="submit">Đăng xuất</button>
                </form>
            </div>
        <?php else: ?>
            <div class="admin-sidebar-menu">
                <small>QUẢN TRỊ HỆ THỐNG</small>
                <?php
                $links = [
                    'admin-overview' => '01 · Tổng quan',
                    'admin-appointments' => '02 · Lịch hẹn',
                    'admin-services' => '03 · Dịch vụ &amp; Giá',
                    'admin-staff' => '04 · Nhân sự',
                    'admin-customers' => '05 · Khách hàng',
                    'admin-revenue' => '06 · Báo cáo doanh thu',
                ];
                foreach ($links as $route => $label):
                ?>
                    <a class="<?= ($_GET['act'] ?? '') === $route ? 'active' : '' ?>" href="<?= BASE_URL ?>?act=<?= $route ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </div>
            <div class="admin-profile">
                <small>03 CHI NHÁNH ĐANG HOẠT ĐỘNG</small>
                <strong>Quản trị viên</strong>
                <span>admin@polystyle.vn</span>
                <a href="<?= BASE_URL ?>?act=home">Về website</a>
                <form action="<?= BASE_URL ?>?act=logout" method="post">
                    <button type="submit">Đăng xuất</button>
                </form>
            </div>
        <?php endif; ?>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <div><?= $adminRole === 'staff' ? 'NHÂN VIÊN' : 'QUẢN TRỊ' ?> / <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></div>
            <span>Thứ Sáu, 20 tháng 11, 2026</span>
        </header>
        <?= $content ?>
    </main>
</body>
</html>
