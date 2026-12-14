<?php
/** @var string $pageTitle */
/** @var string $adminRole */
/** @var array<string, mixed> $currentUser */
/** @var string $content */
?><!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#20201e">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Poly Style Barber</title>
    <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>assets/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>assets/css/admin.css">
</head>
<body class="admin-body">
    <aside class="admin-sidebar">
        <a class="brand brand-light admin-brand" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=<?= htmlspecialchars($adminRole === 'staff' ? 'staff-appointments' : 'admin-overview', ENT_QUOTES, 'UTF-8') ?>">
            <span class="brand-mark">P</span>
            <span class="brand-name">POLY<br>STYLE<br>BARBER</span>
        </a>
        <?php if ($adminRole === 'staff'): ?>
            <div class="admin-sidebar-menu">
                <small>KHÔNG GIAN NHÂN VIÊN</small>
                <a class="<?= ($_GET['act'] ?? '') === 'staff-appointments' ? 'active' : '' ?>" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=staff-appointments">Lịch hẹn của tôi</a>
                <a class="<?= ($_GET['act'] ?? '') === 'staff-income' ? 'active' : '' ?>" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=staff-income">Lịch làm việc &amp; Thu nhập</a>
            </div>
            <div class="admin-profile">
                <small>NHÂN VIÊN · CHI NHÁNH #<?= (int) ($currentUser['location_id'] ?? 0) ?></small>
                <strong><?= htmlspecialchars($currentUser['full_name'] ?? 'Nhân viên', ENT_QUOTES, 'UTF-8') ?></strong>
                <span><?= htmlspecialchars($currentUser['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                <form action="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=logout" method="post">
                    <?= csrfHiddenInput() ?>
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
                    'admin-locations' => '03 · Chi nhánh',
                    'admin-services' => '04 · Dịch vụ & Giá',
                    'admin-promotions' => '05 · Khuyến mãi',
                    'admin-staff' => '06 · Nhân sự',
                    'admin-customers' => '07 · Khách hàng',
                    'admin-revenue' => '08 · Báo cáo doanh thu',
                ];
                foreach ($links as $route => $label):
                ?>
                    <a class="<?= ($_GET['act'] ?? '') === $route ? 'active' : '' ?>" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=<?= htmlspecialchars($route, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
                <?php endforeach; ?>
            </div>
            <div class="admin-profile">
                <small>QUẢN TRỊ VIÊN</small>
                <strong><?= htmlspecialchars($currentUser['full_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></strong>
                <span><?= htmlspecialchars($currentUser['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                <a href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=home">Về website</a>
                <form action="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=logout" method="post">
                    <?= csrfHiddenInput() ?>
                    <button type="submit">Đăng xuất</button>
                </form>
            </div>
        <?php endif; ?>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <div><?= htmlspecialchars($adminRole === 'staff' ? 'NHÂN VIÊN' : 'QUẢN TRỊ', ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></div>
            <span><?= (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('d/m/Y') ?></span>
        </header>
        <?= $content ?>
    </main>
    <script src="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>assets/js/admin.js?v=<?= (int) filemtime(__DIR__ . '/../../assets/js/admin.js') ?>"></script>
</body>
</html>
