<?php
/** @var array<int, array{id: int|string, name: string, address: string, phone: string|null, open_time: string, close_time: string}> $branches */
/** @var array<int, array{id: int|string, name: string, description: string|null, price: int|float|string, duration_minutes: int|string, image_url: string|null}> $services */
/** @var int|null $selectedLocationId */
/** @var int|null $selectedServiceId */
?>
<section class="booking-page page-wrap" data-booking-flow data-booking-step="service" data-catalog-url="<?= BASE_URL ?>?act=getBookingInitData">
    <div class="booking-breadcrumb">ĐẶT LỊCH TRỰC TUYẾN / BƯỚC 1 TRÊN 4</div>
    <header class="booking-heading">
        <h1>CHỌN DỊCH VỤ</h1>
        <p>Chọn một hoặc nhiều dịch vụ trong danh mục hiện đang hoạt động.</p>
    </header>
    <div class="booking-steps" aria-label="Tiến trình đặt lịch">
        <div class="booking-step active"><span>1</span><b>Dịch vụ</b></div>
        <div class="booking-step"><span>2</span><b>Thợ cắt tóc</b></div>
        <div class="booking-step"><span>3</span><b>Ngày &amp; Giờ</b></div>
        <div class="booking-step"><span>4</span><b>Xác nhận</b></div>
    </div>
    <div class="booking-layout">
        <div class="booking-main">
            <?php if ($branches === []): ?>
                <p class="empty-state">Hiện chưa có chi nhánh đang hoạt động.</p>
            <?php else: ?>
                <h2><b>01</b> Chọn chi nhánh</h2>
                <label class="branch-select-label visually-hidden" for="booking-branch">Chi nhánh</label>
                <select id="booking-branch" class="booking-select" data-booking-location>
                    <option value="">-- Chọn chi nhánh --</option>
                    <?php foreach ($branches as $branch): ?>
                        <option
                            value="<?= (int) $branch['id'] ?>"
                            data-name="<?= htmlspecialchars($branch['name'], ENT_QUOTES, 'UTF-8') ?>"
                            data-address="<?= htmlspecialchars($branch['address'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= htmlspecialchars($selectedLocationId === (int) $branch['id'] ? 'selected' : '', ENT_QUOTES, 'UTF-8') ?>
                        ><?= htmlspecialchars($branch['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <h2 class="booking-subtitle"><b>02</b> Bạn muốn trải nghiệm dịch vụ nào?</h2>
            <div class="booking-options" data-booking-options>
                <?php if ($services === []): ?>
                    <p class="empty-state">Hiện chưa có dịch vụ đang hoạt động.</p>
                <?php else: ?>
                    <?php foreach ($services as $service): ?>
                        <button
                            class="booking-option <?= htmlspecialchars($selectedServiceId === (int) $service['id'] ? 'selected' : '', ENT_QUOTES, 'UTF-8') ?>"
                            type="button"
                            aria-pressed="<?= htmlspecialchars($selectedServiceId === (int) $service['id'] ? 'true' : 'false', ENT_QUOTES, 'UTF-8') ?>"
                            data-service-id="<?= (int) $service['id'] ?>"
                            data-name="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>"
                            data-price="<?= (float) $service['price'] ?>"
                            data-duration="<?= (int) $service['duration_minutes'] ?>"
                        >
                            <span class="radio-dot"></span>
                            <span><strong><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= (int) $service['duration_minutes'] ?> phút · <?= htmlspecialchars($service['description'] ?? 'Dịch vụ Poly Style', ENT_QUOTES, 'UTF-8') ?></small></span>
                            <b><?= number_format((float) $service['price'], 0, ',', '.') ?>đ</b>
                        </button>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php include __DIR__ . '/booking-summary.php'; ?>
    </div>
    <p class="booking-flow-message" data-booking-message role="status" aria-live="polite"></p>
    <div class="booking-bottom">
        <a class="booking-back" href="<?= BASE_URL ?>?act=home">← Về trang chủ</a>
        <a class="button button-dark booking-next" data-booking-next href="<?= BASE_URL ?>?act=booking-barber">Tiếp tục: Chọn thợ <span>→</span></a>
    </div>
</section>
