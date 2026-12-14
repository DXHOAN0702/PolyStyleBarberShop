<?php
/** @var array{monthly_stats: array{revenue: int, completed_count: int, average_order: int, commission: int}, monthly_revenue: array<int, array{month: string, label: string, revenue: int}>, services: array<int, array{name: string, revenue: int|float|string, booking_count: int|string}>, branches: array<int, array{location_id: int|string, name: string, revenue: int|float|string}>} $report */
$monthlyStats = $report['monthly_stats'];
$monthlyRevenue = $report['monthly_revenue'];
$maxMonthlyRevenue = max(1, max(array_column($monthlyRevenue, 'revenue') ?: [0]));
$serviceRevenueTotal = array_sum(array_map(static fn(array $service): float => (float) $service['revenue'], $report['services']));
?>
<section class="admin-content">
    <header class="admin-heading"><h1>BÁO CÁO DOANH THU</h1><p>Số liệu doanh thu được tính từ các lịch đã hoàn tất.</p></header>
    <div class="admin-stat-grid four">
        <article><span>Doanh thu tháng này</span><strong><?= number_format($monthlyStats['revenue'], 0, ',', '.') ?>đ</strong><small>Chỉ tính lịch hoàn tất</small></article>
        <article><span>Lịch hẹn hoàn tất</span><strong><?= number_format($monthlyStats['completed_count']) ?></strong><small>Trong tháng hiện tại</small></article>
        <article><span>Giá trị trung bình / lịch</span><strong><?= number_format($monthlyStats['average_order'], 0, ',', '.') ?>đ</strong><small>Trên lịch đã hoàn tất</small></article>
        <article><span>Hoa hồng trong tháng</span><strong><?= number_format($monthlyStats['commission'], 0, ',', '.') ?>đ</strong><small>Đã ghi nhận</small></article>
    </div>
    <div class="overview-grid revenue-grid">
        <section class="admin-panel chart-panel">
            <div class="panel-heading"><h2>DOANH THU 7 THÁNG GẦN NHẤT</h2></div>
            <div class="bar-chart">
                <?php foreach ($monthlyRevenue as $month): ?>
                    <?php $height = (int) round(((int) $month['revenue'] / $maxMonthlyRevenue) * 145); ?>
                    <div><b><?= htmlspecialchars(number_format((int) $month['revenue'] / 1000000, 1, ',', '.'), ENT_QUOTES, 'UTF-8') ?>tr</b><i style="height:<?= (int) $height ?>px"></i><span><?= htmlspecialchars($month['label'], ENT_QUOTES, 'UTF-8') ?></span></div>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="admin-panel service-share">
            <h2>DOANH THU THEO DỊCH VỤ</h2>
            <?php if ($report['services'] === []): ?>
                <p class="empty-state">Chưa có doanh thu dịch vụ.</p>
            <?php else: ?>
                <?php foreach ($report['services'] as $service): ?>
                    <?php $share = $serviceRevenueTotal > 0 ? (int) round((float) $service['revenue'] / $serviceRevenueTotal * 100) : 0; ?>
                    <div>
                        <b><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></b>
                        <strong><?= number_format((float) $service['revenue'], 0, ',', '.') ?>đ</strong>
                        <i><span style="width:<?= (int) $share ?>%"></span></i>
                        <small><?= number_format((int) $service['booking_count']) ?> lượt</small>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
    <section class="admin-panel branch-results">
        <h2>DOANH THU THEO CHI NHÁNH · TOÀN THỜI GIAN</h2>
        <?php if ($report['branches'] === []): ?>
            <p class="empty-state">Chưa có dữ liệu chi nhánh.</p>
        <?php else: ?>
            <?php foreach ($report['branches'] as $branch): ?>
                <div><span><?= htmlspecialchars($branch['name'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((float) $branch['revenue'], 0, ',', '.') ?>đ</strong><b>#<?= (int) $branch['location_id'] ?></b></div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</section>
