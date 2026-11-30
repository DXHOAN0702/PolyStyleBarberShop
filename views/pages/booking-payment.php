<section class="booking-page page-wrap">
    <div class="booking-breadcrumb">ĐẶT LỊCH TRỰC TUYẾN / BƯỚC 4 TRÊN 4</div>
    <header class="booking-heading"><h1>XÁC NHẬN &amp; THANH TOÁN</h1><p>Dành một chút thời gian cho chính mình.</p></header>
    <div class="booking-steps">
        <div class="booking-step done"><span>✓</span><b>Dịch vụ</b></div>
        <div class="booking-step done"><span>✓</span><b>Thợ cắt tóc</b></div>
        <div class="booking-step done"><span>✓</span><b>Ngày &amp; Giờ</b></div>
        <div class="booking-step active"><span>4</span><b>Thanh toán</b></div>
    </div>
    <div class="booking-layout payment-layout">
        <div class="booking-main">
            <h2>Thông tin liên hệ</h2>
            <div class="payment-fields">
                <label>Họ và tên<input value="Nguyễn Minh Tuấn"></label>
                <label>Số điện thoại<input value="0901 234 567"></label>
                <label>Email (không bắt buộc)<input value="minhtuan@gmail.com"></label>
                <label>Ghi chú cho barber<textarea placeholder="Minh muốn tư vấn kiểu tóc phù hợp với khuôn mặt."></textarea></label>
            </div>
            <h2 class="payment-method-title">Phương thức thanh toán</h2>
            <button class="payment-method selected" type="button"><span class="radio-dot"></span><span><strong>Thanh toán tại salon</strong><small>Không cần trả trước. Thanh toán bằng tiền mặt hoặc chuyển khoản.</small></span></button>
            <p class="payment-note">✓ Tối đang có y sai Điều khoản dịch vụ và Chính sách hủy lịch.</p>
        </div>
        <?php include __DIR__ . '/booking-summary.php'; ?>
    </div>
    <div class="booking-bottom">
        <a class="booking-back" href="<?= BASE_URL ?>?act=booking-time">← Quay lại</a>
    </div>
</section>
