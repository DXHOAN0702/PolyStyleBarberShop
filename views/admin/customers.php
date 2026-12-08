<?php
/** @var array<int, array{customer_id: int|string, full_name: string, phone: string, email: string|null, appointment_count: int|string, last_appointment_date: string|null, total_spent: int|float|string}> $customers */
$recordedAppointments = array_sum(array_map(static fn(array $customer): int => (int) $customer['appointment_count'], $customers));
$customerRevenue = array_sum(array_map(static fn(array $customer): float => (float) $customer['total_spent'], $customers));
?>
<section class="admin-content">
    <header class="admin-heading"><h1>QUẢN LÝ KHÁCH HÀNG</h1><p>Thông tin khách hàng và lịch sử sử dụng dịch vụ.</p></header>
    <div class="admin-stat-grid three-small">
        <article><span>Tổng khách hàng</span><strong><?= number_format(count($customers)) ?></strong></article>
        <article><span>Lượt đặt đã ghi nhận</span><strong><?= number_format($recordedAppointments) ?></strong></article>
        <article><span>Chi tiêu trên lịch hoàn tất</span><strong><?= number_format($customerRevenue, 0, ',', '.') ?>đ</strong></article>
    </div>
    <section class="admin-panel table-panel">
        <div class="admin-table customer-table">
            <div class="thead"><span>KHÁCH HÀNG</span><span>SỐ ĐIỆN THOẠI</span><span>GẦN NHẤT</span><span>LƯỢT ĐẶT</span><span>TỔNG CHI TIÊU</span><span>EMAIL</span></div>
            <?php if ($customers === []): ?>
                <div class="empty-state">Chưa có khách hàng trong cơ sở dữ liệu.</div>
            <?php else: ?>
                <?php foreach ($customers as $customer): ?>
                    <div>
                        <span><?= htmlspecialchars($customer['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($customer['phone'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= $customer['last_appointment_date'] ? htmlspecialchars(date('d/m/Y', strtotime($customer['last_appointment_date'])), ENT_QUOTES, 'UTF-8') : 'Chưa đặt lịch' ?></span>
                        <span><?= number_format((int) $customer['appointment_count']) ?></span>
                        <span><?= number_format((float) $customer['total_spent'], 0, ',', '.') ?>đ</span>
                        <span><?= htmlspecialchars($customer['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="admin-pagination"><span><?= number_format(count($customers)) ?> khách hàng</span></div>
    </section>
</section>
