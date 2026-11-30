<section class="booking-page page-wrap">
    <div class="booking-breadcrumb">ĐẶT LỊCH TRỰC TUYẾN / BƯỚC 2 TRÊN 4</div>
    <header class="booking-heading"><h1>CHỌN THỢ CỦA BẠN</h1><p>Dành một chút thời gian cho chính mình.</p></header>
    <div class="booking-steps">
        <div class="booking-step done"><span>✓</span><b>Dịch vụ</b></div>
        <div class="booking-step active"><span>2</span><b>Thợ cắt tóc</b></div>
        <div class="booking-step"><span>3</span><b>Ngày &amp; Giờ</b></div>
        <div class="booking-step"><span>4</span><b>Thanh toán</b></div>
    </div>
    <div class="booking-layout">
        <div class="booking-main">
            <h2>Chọn barber yêu thích</h2>
            <p class="booking-muted">Mỗi người thợ, mỗi dấu ấn riêng. Cùng một cam kết chất lượng.</p>
            <div class="booking-barber-grid" data-booking-options>
                <?php foreach ($barbers as $index => $barber): ?>
                    <button class="booking-barber-card <?= $index === 0 ? 'selected' : '' ?>" type="button" data-barber="<?= htmlspecialchars($barber['name'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="barber-choice-radio"></span>
                        <img src="https://images.unsplash.com/<?= htmlspecialchars($barber['image'], ENT_QUOTES, 'UTF-8') ?>?auto=format&fit=crop&w=500&q=85" alt="<?= htmlspecialchars($barber['name'], ENT_QUOTES, 'UTF-8') ?>">
                        <strong><?= htmlspecialchars($barber['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= htmlspecialchars($barber['title'], ENT_QUOTES, 'UTF-8') ?> · ★ 4.9</small>
                        <span class="barber-card-label"><?= $index === 0 ? 'Đã chọn' : 'Chọn barber' ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <button class="booking-any-button" type="button">Để Poly Style chọn thợ phù hợp</button>
        </div>
        <?php include __DIR__ . '/booking-summary.php'; ?>
    </div>
    <div class="booking-bottom">
        <a class="booking-back" href="<?= BASE_URL ?>?act=booking-service">← Quay lại</a>
        <a class="button button-dark booking-next" href="<?= BASE_URL ?>?act=booking-time">Tiếp tục: Chọn giờ <span>→</span></a>
    </div>
</section>
