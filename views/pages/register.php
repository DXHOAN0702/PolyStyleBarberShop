<section class="auth-section page-wrap">
    <div class="auth-visual">
        <div class="auth-visual-photo"></div>
        <div class="auth-visual-content">
            <a class="brand brand-light" href="<?= BASE_URL ?>?act=home">
                <span class="brand-mark">P</span>
                <span class="brand-name">POLY<br>STYLE<br>BARBER</span>
            </a>
            <div>
                <p class="eyebrow">Chăm chút từng chi tiết</p>
                <h1>Trở thành<br>phiên bản<br>chất nhất.</h1>
                <p>Tạo tài khoản để lưu phong cách và những trải nghiệm yêu thích.</p>
            </div>
            <span class="auth-photo-caption">Poly Style Barber · Saigon</span>
        </div>
    </div>
    <div class="auth-panel">
        <div class="auth-form-wrap">
            <p class="eyebrow">Bắt đầu hành trình của bạn</p>
            <h2>Tạo tài khoản</h2>
            <p class="auth-intro">Điền thông tin bên dưới để đăng ký thành viên.</p>
            <?php foreach (getFlashMessages() as $flash): ?>
                <p class="auth-intro" role="<?= htmlspecialchars($flash['type'] === 'error' ? 'alert' : 'status', ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($flash['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </p>
            <?php endforeach; ?>
            <form class="auth-form" action="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=register" method="post">
                <?= csrfHiddenInput() ?>
                <label for="register-name">Họ và tên</label>
                <input id="register-name" name="full_name" type="text" placeholder="Tên của bạn" autocomplete="name" required>
                <label for="register-email">Email</label>
                <input id="register-email" name="email" type="email" placeholder="name@example.com" autocomplete="email">
                <label for="register-phone">Số điện thoại</label>
                <input id="register-phone" name="phone" type="tel" placeholder="09xx xxx xxx" autocomplete="tel" required>
                <div class="auth-fields-row">
                    <div>
                        <label for="register-password">Mật khẩu</label>
                        <input id="register-password" name="password" type="password" placeholder="Tối thiểu 6 ký tự" autocomplete="new-password" minlength="6" required>
                    </div>
                    <div>
                        <label for="register-confirm">Nhập lại mật khẩu</label>
                        <input id="register-confirm" name="confirm_password" type="password" placeholder="Nhập lại mật khẩu" autocomplete="new-password" minlength="6" required>
                    </div>
                </div>
                <label class="checkbox-label terms-label"><input type="checkbox" name="terms" value="1" required> <span>Tôi đồng ý với <a href="#terms">Điều khoản sử dụng</a> và chính sách bảo mật.</span></label>
                <button class="button button-dark auth-submit" type="submit">Tạo tài khoản <span>→</span></button>
            </form>
            <p class="auth-switch">Đã có tài khoản? <a href="<?= BASE_URL ?>?act=login">Đăng nhập</a></p>
            <a class="auth-back" href="<?= BASE_URL ?>?act=home">← Quay lại trang chủ</a>
        </div>
    </div>
</section>
