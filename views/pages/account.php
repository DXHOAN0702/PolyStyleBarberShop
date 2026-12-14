<?php
/** @var array<string, mixed> $currentUser */
/** @var array<int, array{appointment_id: int|string, appointment_date: string, start_time: string, end_time: string, services: array<int, array{name: string|null}>, status: string, location_name: string, location_address: string, staff_name: string, notes: string|null, total_price: int|float|string}> $appointments */
$currentDate = (new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'in_progress' => 'Đang thực hiện',
    'completed' => 'Hoàn tất',
    'cancelled' => 'Đã hủy',
    'no_show' => 'Khách không đến',
];
$appointmentGroups = [
    'upcoming' => array_values(array_filter($appointments, static fn(array $appointment): bool =>
        in_array($appointment['status'], ['pending', 'confirmed'], true) && $appointment['appointment_date'] >= $currentDate
    )),
    'completed' => array_values(array_filter($appointments, static fn(array $appointment): bool =>
        $appointment['status'] === 'completed'
    )),
    'other' => array_values(array_filter($appointments, static fn(array $appointment): bool =>
        !in_array($appointment['status'], ['pending', 'confirmed', 'completed'], true)
    )),
];
?>
<section class="account-page page-wrap">
    <header class="account-heading"><h1>TÀI KHOẢN CỦA BẠN</h1><p>Chào <?= htmlspecialchars($currentUser['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</p></header>
    <div class="account-layout">
        <aside class="account-sidebar">
            <h2><?= htmlspecialchars($currentUser['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($currentUser['email'] ?? $currentUser['phone'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <nav>
                <a class="selected" href="#profile">Thông tin cá nhân</a>
                <a href="#appointments">Lịch hẹn của tôi</a>
                <form action="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=logout" method="post">
                    <?= csrfHiddenInput() ?>
                    <button type="submit">Đăng xuất</button>
                </form>
            </nav>
        </aside>
        <div class="account-content">
            <section class="profile-card" id="profile">
                <div class="profile-title"><h2>THÔNG TIN CÁ NHÂN</h2></div>
                <div class="profile-fields">
                    <label>Họ và tên<input value="<?= htmlspecialchars($currentUser['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" readonly></label>
                    <label>Số điện thoại<input value="<?= htmlspecialchars($currentUser['phone'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" readonly></label>
                    <label>Email<input value="<?= htmlspecialchars($currentUser['email'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" readonly></label>
                </div>
                <p class="profile-note">Thông tin tài khoản được dùng để xác nhận lịch hẹn.</p>
            </section>
            <section class="appointments-card" id="appointments">
                <h2>LỊCH HẸN CỦA TÔI</h2>
                <div class="appointment-tabs" data-account-filters>
                    <button class="selected" type="button" data-account-filter="upcoming">Sắp tới (<?= count($appointmentGroups['upcoming']) ?>)</button>
                    <button type="button" data-account-filter="completed">Đã hoàn tất (<?= count($appointmentGroups['completed']) ?>)</button>
                    <button type="button" data-account-filter="other">Khác (<?= count($appointmentGroups['other']) ?>)</button>
                </div>
                <?php if ($appointments === []): ?>
                    <p class="empty-state">Bạn chưa có lịch hẹn. <a href="<?= BASE_URL ?>?act=booking-service">Đặt lịch ngay →</a></p>
                <?php else: ?>
                    <div class="account-appointment-list">
                        <?php foreach ($appointments as $appointment): ?>
                            <?php
                            $group = in_array($appointment['status'], ['pending', 'confirmed'], true) && $appointment['appointment_date'] >= $currentDate
                                ? 'upcoming'
                                : ($appointment['status'] === 'completed' ? 'completed' : 'other');
                            $serviceNames = array_map(static fn(array $service): string => (string) $service['name'], $appointment['services']);
                            ?>
                            <article class="account-appointment" data-account-appointment data-appointment-group="<?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?>">
                                <div class="account-appointment-date">
                                    <b><?= htmlspecialchars(date('d', strtotime($appointment['appointment_date'])), ENT_QUOTES, 'UTF-8') ?></b>
                                    <span><?= htmlspecialchars(date('m/Y', strtotime($appointment['appointment_date'])), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="account-appointment-details">
                                    <strong><?= htmlspecialchars(implode(', ', $serviceNames) ?: 'Dịch vụ', ENT_QUOTES, 'UTF-8') ?></strong>
                                    <small><?= htmlspecialchars(substr($appointment['start_time'], 0, 5) . ' – ' . substr($appointment['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($appointment['staff_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($appointment['location_name'], ENT_QUOTES, 'UTF-8') ?></small>
                                    <small><?= htmlspecialchars($appointment['location_address'], ENT_QUOTES, 'UTF-8') ?></small>
                                    <?php if (!empty($appointment['notes'])): ?><small>Ghi chú: <?= htmlspecialchars($appointment['notes'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                                </div>
                                <div class="account-appointment-meta">
                                    <strong><?= number_format((float) $appointment['total_price'], 0, ',', '.') ?>đ</strong>
                                    <span class="appointment-status status-<?= htmlspecialchars($appointment['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$appointment['status']] ?? $appointment['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if (in_array($appointment['status'], ['pending', 'confirmed'], true)): ?>
                                        <button type="button" class="cancel-appointment-button" data-cancel-appointment="<?= (int) $appointment['appointment_id'] ?>">Hủy lịch</button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p class="booking-flow-message" data-account-message role="status" aria-live="polite"></p>
                <?php endif; ?>
            </section>
        </div>
    </div>
</section>
