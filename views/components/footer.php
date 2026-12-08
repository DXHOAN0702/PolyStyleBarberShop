<footer class="site-footer" id="footer">
    <div class="footer-grid page-wrap">
        <div class="footer-brand">
            <a class="brand brand-light" href="<?= BASE_URL ?>?act=home">
                <span class="brand-mark">P</span>
                <span class="brand-name">POLY<br>STYLE<br>BARBER</span>
            </a>
            <p>CHỈN CHU DIỆN MẠO.<br>TỰ TIN CHẤT RIÊNG.</p>
        </div>
        <div class="footer-locations">
            <h3>Chi nhánh &amp; giờ hoạt động</h3>
            <?php if ($footerBranches === []): ?>
                <p>Hiện chưa có chi nhánh đang hoạt động.</p>
            <?php else: ?>
                <?php foreach ($footerBranches as $branch): ?>
                    <p>
                        <strong><?= htmlspecialchars($branch['name'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                        <?= htmlspecialchars($branch['address'], ENT_QUOTES, 'UTF-8') ?><br>
                        <?= htmlspecialchars(substr($branch['open_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(substr($branch['close_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                        <?php if (!empty($branch['phone'])): ?><br><a href="tel:<?= htmlspecialchars($branch['phone'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($branch['phone'], ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
                    </p>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div>
            <h3>Liên hệ</h3>
            <p>polystyle@gmail.com<br>Liên hệ trực tiếp chi nhánh để được hỗ trợ.</p>
        </div>
        <div>
            <h3>Kết nối</h3>
            <p><a href="#footer">Facebook →</a><br><a href="#footer">Instagram →</a><br><a href="#footer">YouTube →</a></p>
        </div>
    </div>
    <div class="footer-bottom page-wrap">
        <span>© <?= date('Y') ?> POLY STYLE BARBER. All rights reserved.</span>
        <span><a href="#footer">Điều khoản</a><a href="#footer">Chính sách bảo mật</a></span>
    </div>
</footer>
