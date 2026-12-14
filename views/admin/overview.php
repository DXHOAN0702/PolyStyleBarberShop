<?php
/** @var array{total_revenue: int, total_commission: int, appointments_by_status: array<string, int>, top_services: array<int, array{service_id: int, name: string, booking_count: int}>} $stats */
/** @var array{revenue: int, completed_count: int, average_order: int, commission: int} $monthlyStats */
/** @var array<int, array{month: string, label: string, revenue: int}> $monthlyRevenue */
/** @var array<int, array{start_time: string, customer_name: string|null, services: array<int, array{name: string|null}>, staff_name: string, location_name: string}> $todayAppointments */
$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'in_progress' => 'Đang thực hiện',
    'completed' => 'Hoàn tất',
    'cancelled' => 'Đã hủy',
    'no_show' => 'Khách không đến',
];
$appointmentCount = array_sum($stats['appointments_by_status']);
$maxRevenue = max(array_column($monthlyRevenue, 'revenue') ?: [0]);
$maxRevenue = max(1, $maxRevenue);
?>
<section class="admin-content">
    <header class="admin-heading"><h1>TỔNG QUAN KINH DOANH</h1><p>Số liệu được lấy từ lịch hẹn thực tế.</p></header>
    <div class="admin-stat-grid four">
        <article><span>Doanh thu tháng này</span><strong><?= number_format($monthlyStats['revenue'], 0, ',', '.') ?>đ</strong><small><?= number_format($monthlyStats['completed_count']) ?> lịch hoàn tất</small></article>
        <article><span>Lịch hẹn hôm nay</span><strong><?= number_format(count($todayAppointments)) ?></strong><small><?= htmlspecialchars((new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?></small></article>
        <article><span>Tổng lịch hẹn</span><strong><?= number_format($appointmentCount) ?></strong><small>Toàn hệ thống</small></article>
        <article><span>Tổng hoa hồng</span><strong><?= number_format($stats['total_commission'], 0, ',', '.') ?>đ</strong><small>Đã ghi nhận</small></article>
    </div>
    <div class="overview-grid">
        <section class="admin-panel chart-panel">
            <div class="panel-heading"><h2>DOANH THU 7 THÁNG GẦN NHẤT</h2></div>
            <div class="bar-chart">
                <?php foreach ($monthlyRevenue as $month): ?>
                    <?php $height = (int) round(((int) $month['revenue'] / $maxRevenue) * 145); ?>
                    <div><b><?= htmlspecialchars(number_format((int) $month['revenue'] / 1000000, 1, ',', '.'), ENT_QUOTES, 'UTF-8') ?>tr</b><i style="height:<?= (int) $height ?>px"></i><span><?= htmlspecialchars($month['label'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="admin-panel status-panel">
            <h2>LỊCH HẸN THEO TRẠNG THÁI</h2>
            <?php foreach ($stats['appointments_by_status'] as $status => $count): ?>
                <div>
                    <b><?= htmlspecialchars($statusLabels[$status] ?? $status, ENT_QUOTES, 'UTF-8') ?></b>
                    <strong><?= number_format($count) ?></strong>
                    <i><span style="width:<?= (int) ($appointmentCount > 0 ? round($count / $appointmentCount * 100) : 0) ?>%"></span></i>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
    <section class="admin-panel upcoming-panel">
        <div class="panel-heading"><h2>LỊCH HẸN HÔM NAY</h2><a href="<?= BASE_URL ?>?act=admin-appointments">Xem tất cả →</a></div>
        <div class="admin-table">
            <div class="thead"><span>GIỜ</span><span>KHÁCH HÀNG</span><span>DỊCH VỤ</span><span>BARBER</span><span>CHI NHÁNH</span></div>
            <?php if ($todayAppointments === []): ?>
                <div class="empty-state">Hôm nay chưa có lịch hẹn.</div>
            <?php else: ?>
                <?php foreach (array_slice($todayAppointments, 0, 8) as $appointment): ?>
                    <?php $serviceNames = array_column($appointment['services'], 'name'); ?>
                    <div>
                        <span><?= htmlspecialchars(substr($appointment['start_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($appointment['customer_name'] ?? 'Khách vãng lai', ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars(implode(', ', $serviceNames) ?: '—', ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($appointment['staff_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($appointment['location_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
    <?php if ($stats['top_services'] !== []): ?>
        <section class="admin-panel branch-results">
            <h2>DỊCH VỤ ĐƯỢC ĐẶT NHIỀU NHẤT</h2>
            <?php foreach ($stats['top_services'] as $service): ?>
                <div><span><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format($service['booking_count']) ?> lượt</strong><b>#<?= (int) $service['service_id'] ?></b></div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</section>
