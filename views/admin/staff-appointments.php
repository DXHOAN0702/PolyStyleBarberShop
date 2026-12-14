<?php
/** @var array<int, array{appointment_id: int|string, start_time: string, end_time: string, services: array<int, array{name: string, duration_at_booking: int|string}>, customer_name: string|null, customer_phone: string|null, location_name: string, status: string, notes: string|null}> $appointments */
/** @var string $appointmentDate */
$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'in_progress' => 'Đang thực hiện',
    'completed' => 'Hoàn tất',
    'cancelled' => 'Đã hủy',
    'no_show' => 'Khách không đến',
];
$nextStatuses = [
    'pending' => ['confirmed' => 'Xác nhận'],
    'confirmed' => ['in_progress' => 'Bắt đầu dịch vụ', 'no_show' => 'Khách không đến'],
    'in_progress' => ['completed' => 'Hoàn tất', 'no_show' => 'Khách không đến'],
];
?>
<section class="admin-content">
    <header class="admin-heading"><h1>LỊCH HẸN CỦA TÔI</h1><p>Quản lý các lịch hẹn được phân công cho bạn.</p></header>
    <form class="admin-toolbar filter-toolbar" method="get" action="<?= BASE_URL ?>">
        <input type="hidden" name="act" value="staff-appointments">
        <label>Ngày <input type="date" name="appointment_date" value="<?= htmlspecialchars($appointmentDate, ENT_QUOTES, 'UTF-8') ?>"></label>
        <label>Trạng thái
            <select name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($statusLabels as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= ($_GET['status'] ?? '') === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="dark" type="submit">Lọc lịch</button>
    </form>
    <section class="admin-panel">
        <div class="panel-heading"><h2>LỊCH NGÀY <?= htmlspecialchars(date('d/m/Y', strtotime($appointmentDate)), ENT_QUOTES, 'UTF-8') ?></h2></div>
        <div class="staff-appointment-list">
            <?php if ($appointments === []): ?>
                <p class="empty-state">Không có lịch hẹn phù hợp với bộ lọc.</p>
            <?php else: ?>
                <?php foreach ($appointments as $appointment): ?>
                    <?php
                    $services = array_map(
                        static fn(array $service): string => $service['name'] . ' · ' . $service['duration_at_booking'] . ' phút',
                        $appointment['services']
                    );
                    $transitions = $nextStatuses[$appointment['status']] ?? [];
                    ?>
                    <article class="staff-appointment">
                        <b><?= htmlspecialchars(substr($appointment['start_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?><br><small><?= htmlspecialchars(substr($appointment['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></small></b>
                        <div>
                            <strong><?= htmlspecialchars($appointment['customer_name'] ?? 'Khách vãng lai', ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= htmlspecialchars(implode(' · ', $services) ?: 'Không có dịch vụ', ENT_QUOTES, 'UTF-8') ?></span>
                            <span><?= htmlspecialchars($appointment['customer_phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($appointment['location_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <em class="<?= htmlspecialchars($appointment['status'] === 'completed' ? 'done' : '', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$appointment['status']] ?? $appointment['status'], ENT_QUOTES, 'UTF-8') ?></em>
                        <?php if ($transitions !== []): ?>
                            <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=staff-api-update-status" data-method="POST" class="inline-api-form">
                                <?= csrfHiddenInput() ?>
                                <input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>">
                                <select name="status" required aria-label="Trạng thái mới">
                                    <?php foreach ($transitions as $status => $label): ?>
                                        <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="dark" type="submit">Cập nhật</button>
                                <small data-form-message aria-live="polite"></small>
                            </form>
                        <?php else: ?>
                            <span class="appointment-readonly"><?= htmlspecialchars($appointment['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</section>
