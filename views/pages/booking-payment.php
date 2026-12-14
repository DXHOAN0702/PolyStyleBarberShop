<?php
/** @var array{id: int, full_name: string, role: string, phone: string, email: string, avatar_url: string|null, staff_profile_id: int|null, location_id: int|null}|null $currentUser */
?>
<section class="booking-page page-wrap" data-booking-flow data-booking-step="confirm" data-catalog-url="<?= BASE_URL ?>?act=getBookingInitData" data-create-booking-url="<?= BASE_URL ?>?act=createBooking">
    <div class="booking-breadcrumb">ĐẶT LỊCH TRỰC TUYẾN / BƯỚC 4 TRÊN 4</div>
    <header class="booking-heading"><h1>XÁC NHẬN ĐẶT LỊCH</h1><p>Kiểm tra thông tin trước khi gửi yêu cầu đặt lịch.</p></header>
    <div class="booking-steps">
        <div class="booking-step done"><span>✓</span><b>Dịch vụ</b></div>
        <div class="booking-step done"><span>✓</span><b>Thợ cắt tóc</b></div>
        <div class="booking-step done"><span>✓</span><b>Ngày &amp; Giờ</b></div>
        <div class="booking-step active"><span>4</span><b>Xác nhận</b></div>
    </div>
    <div class="booking-layout payment-layout">
        <div class="booking-main">
            <h2>Thông tin liên hệ</h2>
            <form class="booking-confirm-form" data-booking-submit>
                <?= csrfHiddenInput() ?>
                <?php if (is_array($currentUser) && ($currentUser['role'] ?? null) === 'customer'): ?>
                    <p class="booking-account-note">Đặt lịch bằng tài khoản <strong><?= htmlspecialchars($currentUser['full_name'], ENT_QUOTES, 'UTF-8') ?></strong> · <?= htmlspecialchars($currentUser['phone'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <div class="payment-fields">
                        <label>Họ và tên<input name="guest_name" maxlength="100" autocomplete="name" required></label>
                        <label>Số điện thoại<input name="guest_phone" type="tel" autocomplete="tel" required></label>
                    </div>
                <?php endif; ?>
                <label class="booking-wide-field">Mã khuyến mãi (không bắt buộc)<input name="promotion_code" maxlength="50" autocomplete="off"></label>
                <label class="booking-wide-field">Ghi chú<textarea name="notes" maxlength="1000" placeholder="Thông tin thêm cho nhân viên (không bắt buộc)."></textarea></label>
                <h2 class="payment-method-title">Phương thức thanh toán</h2>
                <div class="payment-method selected"><span class="radio-dot"></span><span><strong>Thanh toán tại salon</strong><small>Thanh toán trực tiếp sau khi sử dụng dịch vụ.</small></span></div>
                <p class="payment-note">Lịch hẹn sẽ ở trạng thái chờ xác nhận cho đến khi salon tiếp nhận.</p>
                <button class="button button-dark booking-submit" type="submit">Gửi yêu cầu đặt lịch</button>
                <p class="booking-flow-message" data-booking-message role="status" aria-live="polite"></p>
            </form>
        </div>
        <?php include __DIR__ . '/booking-summary.php'; ?>
    </div>
    <div class="booking-bottom">
        <a class="booking-back" href="<?= BASE_URL ?>?act=booking-time">← Quay lại</a>
    </div>
</section>
