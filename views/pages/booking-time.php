<section class="booking-page page-wrap">
    <div class="booking-breadcrumb">ĐẶT LỊCH TRỰC TUYẾN / BƯỚC 3 TRÊN 4</div>
    <header class="booking-heading"><h1>CHỌN NGÀY &amp; GIỜ</h1><p>Dành một chút thời gian cho chính mình.</p></header>
    <div class="booking-steps">
        <div class="booking-step done"><span>✓</span><b>Dịch vụ</b></div>
        <div class="booking-step done"><span>✓</span><b>Thợ cắt tóc</b></div>
        <div class="booking-step active"><span>3</span><b>Ngày &amp; Giờ</b></div>
        <div class="booking-step"><span>4</span><b>Thanh toán</b></div>
    </div>
    <div class="booking-layout">
        <div class="booking-main time-main">
            <div class="calendar-head"><h2>Tháng 11, 2026</h2><div><button type="button" aria-label="Tháng trước">←</button><button type="button" aria-label="Tháng sau">→</button></div></div>
            <div class="date-strip">
                <?php
                $dates = [['T6','20'],['T7','21'],['CN','22'],['T2','23'],['T3','24'],['T4','25'],['T5','26']];
                foreach ($dates as $i => $date): ?>
                    <button class="date-choice <?= $i === 1 ? 'selected' : '' ?>" type="button" data-date="<?= $date[0] ?>, 21/11/2026"><span><?= $date[0] ?></span><b><?= $date[1] ?></b></button>
                <?php endforeach; ?>
            </div>
            <h2 class="calendar-service-name">Khung giờ còn trống</h2>
            <p class="booking-muted">Thời lượng dịch vụ: 30 phút · Thứ Bảy, 21/11/2026</p>
            <div class="time-grid" data-time-grid>
                <?php foreach (['08:30','09:00','09:30','10:00','10:30','11:00','13:00','13:30','14:00','14:30','15:00','15:30'] as $i => $time): ?>
                    <button class="time-choice <?= $i === 3 ? 'selected' : '' ?> <?= in_array($i, [1,5,10], true) ? 'unavailable' : '' ?>" type="button" <?= in_array($i, [1,5,10], true) ? 'disabled' : '' ?> data-time="<?= $time ?>"><?= $time ?></button>
                <?php endforeach; ?>
            </div>
            <div class="time-legend"><span><i class="selected-dot"></i> Đang chọn</span><span><i></i> Còn trống</span><span><i class="busy-dot"></i> Đã kín lịch</span></div>
        </div>
        <?php include __DIR__ . '/booking-summary.php'; ?>
    </div>
    <div class="booking-bottom">
        <a class="booking-back" href="<?= BASE_URL ?>?act=booking-barber">← Quay lại</a>
        <a class="button button-dark booking-next" href="<?= BASE_URL ?>?act=booking-payment">Tiếp tục: Thanh toán <span>→</span></a>
    </div>
</section>
