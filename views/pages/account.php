<section class="account-page page-wrap">
    <header class="account-heading"><h1>TÀI KHOẢN CỦA BẠN</h1><p>Chào <?= htmlspecialchars($_SESSION['user']['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>, luôn sẵn sàng cho diện mạo tiếp theo.</p></header>
    <div class="account-layout">
        <aside class="account-sidebar">
            <h2><?= htmlspecialchars($_SESSION['user']['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
            <p>Thành viên từ 06/2026</p>
            <nav>
                <button class="selected" type="button">Hồ sơ cá nhân</button>
                <button type="button">Lịch sử đặt lịch</button>
                <form action="<?= BASE_URL ?>?act=logout" method="post">
                    <button type="submit">Đăng xuất</button>
                </form>
            </nav>
        </aside>
        <div class="account-content">
            <section class="profile-card">
                <div class="profile-title"><h2>THÔNG TIN CÁ NHÂN</h2><button type="button" class="button button-dark">Lưu thay đổi</button></div>
                <div class="profile-fields">
                    <label>Họ và tên<input value="<?= htmlspecialchars($_SESSION['user']['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></label>
                    <label>Số điện thoại<input value="<?= htmlspecialchars($_SESSION['user']['phone'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></label>
                    <label>Email<input value="<?= htmlspecialchars($_SESSION['user']['email'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></label>
                </div>
                <p class="profile-note">Thông tin của bạn chỉ được dùng để xác nhận lịch hẹn.</p>
            </section>
            <section class="appointments-card">
                <h2>LỊCH HẸN CỦA TÔI</h2>
                <div class="appointment-tabs"><button class="selected" type="button">Sắp tới (1)</button><button type="button">Đã hoàn tất (2)</button><button type="button">Đã hủy (0)</button></div>
                <article class="appointment-featured">
                    <div class="appointment-date"><b>21</b><span>THÁNG 11</span></div>
                    <div><strong>CẮT TÓC NAM</strong><small>10:00 – 10:30 · Minh Khang · Quận 1</small></div>
                    <div class="appointment-actions"><button type="button">Đổi lịch</button><button type="button">Hủy lịch</button></div>
                </article>
                <div class="appointment-history">
                    <div><span>07/11/2026</span><b>Combo Gentleman</b><span>Hoàng Nam</span><strong>200.000đ</strong><em>Đã hoàn tất</em></div>
                    <div><span>17/10/2026</span><b>Cắt tóc nam</b><span>Minh Khang</span><strong>120.000đ</strong><em>Đã hoàn tất</em></div>
                </div>
            </section>
        </div>
    </div>
</section>
