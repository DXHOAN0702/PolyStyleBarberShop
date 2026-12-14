<?php
/** @var array<int, array{id: int|string, name: string}> $locations */
/** @var array<int, array{staff_id: int|string, is_active: int|string, status: string, full_name: string, location_id: int|string}> $staffProfiles */
/** @var array<int, array{appointment_id: int|string, appointment_date: string, start_time: string, services: array<int, array{name: string|null}>, customer_name: string|null, customer_phone: string|null, staff_name: string, location_name: string, status: string, location_id: int|string, staff_id: int|string}> $appointments */
/** @var array{location_id?: string, staff_id?: string, appointment_date?: string, status?: string} $filters */
$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'in_progress' => 'Đang thực hiện',
    'completed' => 'Hoàn tất',
    'cancelled' => 'Đã hủy',
    'no_show' => 'Khách không đến',
];
?>
<section class="admin-content">
    <header class="admin-heading"><h1>QUẢN LÝ LỊCH HẸN</h1><p>Theo dõi, cập nhật trạng thái và phân công nhân viên.</p></header>
    <form class="admin-toolbar filter-toolbar" method="get" action="<?= BASE_URL ?>">
        <input type="hidden" name="act" value="admin-appointments">
        <label>Chi nhánh
            <select name="location_id">
                <option value="">Tất cả chi nhánh</option>
                <?php foreach ($locations as $location): ?>
                    <option value="<?= (int) $location['id'] ?>" <?= (string) ($filters['location_id'] ?? '') === (string) $location['id'] ? 'selected' : '' ?>><?= htmlspecialchars($location['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Nhân viên
            <select name="staff_id">
                <option value="">Tất cả nhân viên</option>
                <?php foreach ($staffProfiles as $staff): ?>
                    <?php if ((int) $staff['is_active'] === 1 && $staff['status'] === 'active'): ?>
                        <option value="<?= (int) $staff['staff_id'] ?>" <?= (string) ($filters['staff_id'] ?? '') === (string) $staff['staff_id'] ? 'selected' : '' ?>><?= htmlspecialchars($staff['full_name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Ngày <input type="date" name="appointment_date" value="<?= htmlspecialchars($filters['appointment_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label>
        <label>Trạng thái
            <select name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($statusLabels as $status => $label): ?>
                    <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="dark" type="submit">Lọc lịch</button>
    </form>
    <section class="admin-panel table-panel">
        <div class="admin-table appointment-table">
            <div class="thead"><span>NGÀY / GIỜ</span><span>KHÁCH HÀNG</span><span>DỊCH VỤ</span><span>BARBER / CHI NHÁNH</span><span>TRẠNG THÁI</span><span>CẬP NHẬT</span></div>
            <?php if ($appointments === []): ?>
                <div class="empty-state">Không có lịch hẹn phù hợp với bộ lọc.</div>
            <?php else: ?>
                <?php foreach ($appointments as $appointment): ?>
                    <?php $serviceNames = array_column($appointment['services'], 'name'); ?>
                    <div class="appointment-admin-row">
                        <span><?= htmlspecialchars(date('d/m/Y', strtotime($appointment['appointment_date'])) . ' · ' . substr($appointment['start_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($appointment['customer_name'] ?? 'Khách vãng lai', ENT_QUOTES, 'UTF-8') ?><small><?= htmlspecialchars($appointment['customer_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></small></span>
                        <span><?= htmlspecialchars(implode(', ', $serviceNames) ?: '—', ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($appointment['staff_name'], ENT_QUOTES, 'UTF-8') ?><small><?= htmlspecialchars($appointment['location_name'], ENT_QUOTES, 'UTF-8') ?></small></span>
                        <span><?= htmlspecialchars($statusLabels[$appointment['status']] ?? $appointment['status'], ENT_QUOTES, 'UTF-8') ?></span>
                        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-update-appointment" data-method="POST" class="appointment-update-form">
                            <?= csrfHiddenInput() ?>
                            <input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>">
                            <select name="status" aria-label="Trạng thái">
                                <?php foreach ($statusLabels as $status => $label): ?>
                                    <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= htmlspecialchars($appointment['status'] === $status ? 'selected' : '', ENT_QUOTES, 'UTF-8') ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="staff_id" aria-label="Nhân viên phụ trách">
                                <?php foreach ($staffProfiles as $staff): ?>
                                    <?php if ((int) $staff['is_active'] === 1 && $staff['status'] === 'active' && (int) $staff['location_id'] === (int) $appointment['location_id']): ?>
                                        <option value="<?= (int) $staff['staff_id'] ?>" <?= (int) $appointment['staff_id'] === (int) $staff['staff_id'] ? 'selected' : '' ?>><?= htmlspecialchars($staff['full_name'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Lưu</button>
                            <small data-form-message aria-live="polite"></small>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="admin-pagination"><span><?= number_format(count($appointments)) ?> lịch hẹn</span></div>
    </section>
</section>
