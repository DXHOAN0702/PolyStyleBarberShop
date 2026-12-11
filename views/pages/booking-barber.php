<?php
/** @var array<int, array{staff_id: int|string, location_id: int|string, full_name: string, title: string, experience_years: int|string, rating_avg: int|float|string, rating_count: int|string, avatar_url: string|null}> $barbers */
?>
<section class="booking-page page-wrap" data-booking-flow data-booking-step="staff" data-catalog-url="<?= BASE_URL ?>?act=getBookingInitData" data-staff-url="<?= BASE_URL ?>?act=getStaff">
    <div class="booking-breadcrumb">ĐẶT LỊCH TRỰC TUYẾN / BƯỚC 2 TRÊN 4</div>
    <header class="booking-heading"><h1>CHỌN THỢ CỦA BẠN</h1><p>Chọn nhân viên đang hoạt động tại chi nhánh bạn đã chọn.</p></header>
    <div class="booking-steps">
        <div class="booking-step done"><span>✓</span><b>Dịch vụ</b></div>
        <div class="booking-step active"><span>2</span><b>Thợ cắt tóc</b></div>
        <div class="booking-step"><span>3</span><b>Ngày &amp; Giờ</b></div>
        <div class="booking-step"><span>4</span><b>Xác nhận</b></div>
    </div>
    <div class="booking-layout">
        <div class="booking-main">
            <h2>Chọn nhân viên</h2>
            <p class="booking-muted">Danh sách lấy trực tiếp từ hồ sơ nhân viên đang hoạt động.</p>
            <div class="booking-barber-grid" data-booking-staff>
                <?php foreach ($barbers as $barber): ?>
                    <button
                        class="booking-barber-card"
                        type="button"
                        data-staff-id="<?= (int) $barber['staff_id'] ?>"
                        data-location-id="<?= (int) $barber['location_id'] ?>"
                        data-barber="<?= htmlspecialchars($barber['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                        data-title="<?= htmlspecialchars($barber['title'], ENT_QUOTES, 'UTF-8') ?>"
                        data-rating="<?= (float) $barber['rating_avg'] ?>"
                        data-rating-count="<?= (int) $barber['rating_count'] ?>"
                    >
                        <span class="barber-choice-radio"></span>
                        <?php if (!empty($barber['avatar_url'])): ?>
                            <img src="<?= htmlspecialchars(publicMediaUrl($barber['avatar_url']) ?? '', ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($barber['full_name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        <?php else: ?>
                            <span class="barber-avatar-placeholder" aria-hidden="true">POLY STYLE</span>
                        <?php endif; ?>
                        <strong><?= htmlspecialchars($barber['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= htmlspecialchars($barber['title'], ENT_QUOTES, 'UTF-8') ?> · <?= (int) $barber['experience_years'] ?> năm</small>
                        <span class="barber-card-label">Chọn thợ</span>
                    </button>
                <?php endforeach; ?>
                <?php if ($barbers === []): ?>
                    <p class="empty-state">Hiện chưa có nhân viên đang hoạt động.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php include __DIR__ . '/booking-summary.php'; ?>
    </div>
    <p class="booking-flow-message" data-booking-message role="status" aria-live="polite"></p>
    <div class="booking-bottom">
        <a class="booking-back" href="<?= BASE_URL ?>?act=booking-service">← Quay lại</a>
        <a class="button button-dark booking-next" data-booking-next href="<?= BASE_URL ?>?act=booking-time">Tiếp tục: Chọn giờ <span>→</span></a>
    </div>
</section>
