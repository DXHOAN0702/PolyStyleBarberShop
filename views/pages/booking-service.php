<section class="booking-page page-wrap">
    <div class="booking-breadcrumb">ĐẶT LỊCH TRỰC TUYẾN / BƯỚC 1 TRÊN 4</div>
    <header class="booking-heading">
        <h1>CHỌN DỊCH VỤ</h1>
        <p>Dành một chút thời gian cho chính mình.</p>
    </header>
    <div class="booking-steps" aria-label="Tiến trình đặt lịch">
        <div class="booking-step active"><span>1</span><b>Dịch vụ</b></div>
        <div class="booking-step"><span>2</span><b>Thợ cắt tóc</b></div>
        <div class="booking-step"><span>3</span><b>Ngày &amp; Giờ</b></div>
        <div class="booking-step"><span>4</span><b>Thanh toán</b></div>
    </div>
    <div class="booking-layout">
        <div class="booking-main">
            <h2><b>01</b> Chọn chi nhánh</h2>
            <label class="branch-select-label visually-hidden" for="booking-branch">Chi nhánh</label>
            <select id="booking-branch" class="booking-select">
                <?php foreach ($branches as $branch): ?>
                    <option><?= htmlspecialchars($branch['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
            <h2 class="booking-subtitle"><b>02</b> Bạn muốn trải nghiệm dịch vụ nào?</h2>
            <div class="booking-options" data-booking-options>
                <?php foreach (array_slice($services, 0, 3) as $index => $service): ?>
                    <button class="booking-option <?= $index === 0 ? 'selected' : '' ?>" type="button" data-name="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>" data-price="<?= htmlspecialchars($service['price'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="radio-dot"></span>
                        <span><strong><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($service['duration'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($service['detail'], ENT_QUOTES, 'UTF-8') ?></small></span>
                        <b><?= htmlspecialchars($service['price'], ENT_QUOTES, 'UTF-8') ?></b>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <?php include __DIR__ . '/booking-summary.php'; ?>
    </div>
    <div class="booking-bottom">
        <a class="booking-back" href="<?= BASE_URL ?>?act=home">← Về trang chủ</a>
        <a class="button button-dark booking-next" href="<?= BASE_URL ?>?act=booking-barber">Tiếp tục: Chọn thợ <span>→</span></a>
    </div>
</section>
