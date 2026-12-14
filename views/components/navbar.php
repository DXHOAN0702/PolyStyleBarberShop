<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();

$currentPage = $_GET['act'] ?? 'home';
$isAdmin = isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
$navigation = [
    'home' => 'Trang chủ',
    'services' => 'Dịch vụ',
    'barbers' => 'Thợ cắt tóc',
    'branches' => 'Chi nhánh',
    'styles' => 'Mẫu tóc',
];
?>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= BASE_URL ?>?act=home" aria-label="Poly Style Barber - Trang chủ">
            <span class="brand-mark">P</span>
            <span class="brand-name">POLY<br>STYLE<br>BARBER</span>
        </a>
        <button class="menu-toggle" type="button" aria-label="Mở menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <nav class="main-nav" aria-label="Điều hướng chính">
            <?php foreach ($navigation as $route => $label): ?>
                <a class="<?= htmlspecialchars($currentPage === $route ? 'active' : '', ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=<?= htmlspecialchars($route, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
            <a class="account-link <?= in_array($currentPage, ['account', 'register'], true) ? 'active' : '' ?>" href="<?= BASE_URL ?>?act=account">Tài khoản</a>
            <?php if ($isAdmin): ?>
                <a class="button button-dark nav-admin-link" href="<?= BASE_URL ?>?act=admin-overview">Quay về trang quản lý <span>→</span></a>
            <?php endif; ?>
            <a class="button button-dark nav-booking" href="<?= BASE_URL ?>?act=booking-service">Đặt lịch ngay <span>→</span></a>
        </nav>
    </div>
</header>
