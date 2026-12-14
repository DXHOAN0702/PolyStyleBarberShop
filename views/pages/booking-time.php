<?php
$today = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
$weekdayLabels = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
?>
<section class="booking-page page-wrap" data-booking-flow data-booking-step="time" data-catalog-url="<?= BASE_URL ?>?act=getBookingInitData" data-availability-url="<?= BASE_URL ?>?act=getAvailableSlots">
    <div class="booking-breadcrumb">ĐẶT LỊCH TRỰC TUYẾN / BƯỚC 3 TRÊN 4</div>
    <header class="booking-heading"><h1>CHỌN NGÀY &amp; GIỜ</h1><p>Khung giờ hiển thị theo lịch làm việc và lịch hẹn thực tế.</p></header>
    <div class="booking-steps">
        <div class="booking-step done"><span>✓</span><b>Dịch vụ</b></div>
        <div class="booking-step done"><span>✓</span><b>Thợ cắt tóc</b></div>
        <div class="booking-step active"><span>3</span><b>Ngày &amp; Giờ</b></div>
        <div class="booking-step"><span>4</span><b>Xác nhận</b></div>
    </div>
    <div class="booking-layout">
        <div class="booking-main time-main">
            <div class="calendar-head"><h2>7 ngày tiếp theo</h2></div>
            <div class="date-strip">
                <?php for ($offset = 0; $offset < 7; $offset++): ?>
                    <?php $date = $today->modify('+' . $offset . ' days'); ?>
                    <button class="date-choice" type="button" data-date="<?= htmlspecialchars($date->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>">
                        <span><?= htmlspecialchars($weekdayLabels[(int) $date->format('w')], ENT_QUOTES, 'UTF-8') ?></span>
                        <b><?= htmlspecialchars($date->format('d'), ENT_QUOTES, 'UTF-8') ?></b>
                    </button>
                <?php endfor; ?>
            </div>
            <h2 class="calendar-service-name">Khung giờ còn trống</h2>
            <p class="booking-muted" data-booking-duration>Chọn ngày để xem khung giờ khả dụng.</p>
            <div class="time-grid" data-time-grid aria-live="polite">
                <p class="empty-state">Đang tải khung giờ...</p>
            </div>
            <p class="time-reason" data-time-reason role="status"></p>
            <div class="time-legend"><span><i class="selected-dot"></i> Đang chọn</span><span><i></i> Còn trống</span><span><i class="busy-dot"></i> Đã kín lịch</span></div>
        </div>
        <?php include __DIR__ . '/booking-summary.php'; ?>
    </div>
    <p class="booking-flow-message" data-booking-message role="status" aria-live="polite"></p>
    <div class="booking-bottom">
        <a class="booking-back" href="<?= BASE_URL ?>?act=booking-barber">← Quay lại</a>
        <a class="button button-dark booking-next" data-booking-next href="<?= BASE_URL ?>?act=booking-payment">Tiếp tục: Xác nhận <span>→</span></a>
    </div>
</section>
