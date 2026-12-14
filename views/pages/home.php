<?php
/** @var array<int, array{id: int|string, name: string, description: string|null, price: int|float|string, duration_minutes: int|string, image_url: string|null}> $featuredServices */
/** @var array{ id: int|string, name: string, address: string, phone: string|null, open_time: string, close_time: string }|null $branch */
/** @var array<int, array{code: string, description: string|null, discount_type: string, discount_value: int|float|string, max_discount: int|float|string|null, min_order_value: int|float|string}> $activePromotions */
/** @var array{services: int, branches: int, staff: int, rating_count: int, rating_avg: int|float|null} $catalogStats */
$serviceCount = (int) $catalogStats['services'];
$branchCount = (int) $catalogStats['branches'];
$staffCount = (int) $catalogStats['staff'];
$ratingLabel = $catalogStats['rating_avg'] === null
    ? 'Chưa có đánh giá'
    : number_format((float) $catalogStats['rating_avg'], 1, ',', '.') . ' / 5';
?>
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">Gọn gàng diện mạo. Tự tin chất riêng.</p>
        <h1>Nâng tầm<br>phong cách<br>của bạn.</h1>
        <p class="hero-description">Một kiểu tóc đẹp. Một phiên bản tự tin hơn.<br>Trải nghiệm grooming chuyên nghiệp tại POLY STYLE.</p>
        <div class="button-row">
            <a class="button button-dark" href="<?= BASE_URL ?>?act=booking-service">Đặt lịch ngay <span>→</span></a>
            <a class="button button-outline" href="<?= BASE_URL ?>?act=services">Khám phá dịch vụ</a>
        </div>
        <?php if ($branch !== null): ?>
            <p class="small-note"><?= htmlspecialchars($branch['name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(substr($branch['open_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(substr($branch['close_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>
    <div class="hero-image image-cover" style="--image:url('https://images.unsplash.com/photo-1621605815971-fbc98d665033?auto=format&fit=crop&w=1400&q=85')">
        <span class="image-caption">Chuẩn tay nghề. Đúng chất bạn.</span>
    </div>
</section>
<section class="stats-bar">
    <div class="page-wrap stats-grid">
        <span><?= number_format((int) $catalogStats['rating_count']) ?> đánh giá từ khách hàng</span>
        <span><?= htmlspecialchars($ratingLabel, ENT_QUOTES, 'UTF-8') ?> trung bình</span>
        <span><?= number_format($branchCount) ?> chi nhánh đang hoạt động</span>
        <span><?= number_format($staffCount) ?> nhân viên sẵn sàng phục vụ</span>
    </div>
</section>
<section class="intro-section page-wrap">
    <div class="intro-image image-cover" style="--image:url('https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=1200&q=85')"></div>
    <div class="intro-copy">
        <p class="eyebrow">Không chỉ là một lần cắt tóc</p>
        <h2>Trải nghiệm<br>Poly Style.</h2>
        <p>Từ đường kéo tỉ mỉ đến phút giây thư giãn, chúng tôi chăm chút từng chi tiết để bạn luôn bước ra với diện mạo tốt nhất.</p>
        <div class="intro-points"><span>01 Tư vấn đúng chất</span><span>02 Tay nghề tận tâm</span></div>
        <a class="text-link" href="<?= BASE_URL ?>?act=barbers">Tìm hiểu đội ngũ của chúng tôi →</a>
    </div>
</section>
<section class="home-services">
    <div class="page-wrap">
        <div class="section-heading">
            <div><h2>Dịch vụ cho quý ông</h2><p>Chỉnh chu từ mái tóc đến phong thái.</p></div>
            <a class="text-link" href="<?= BASE_URL ?>?act=services">Tất cả dịch vụ →</a>
        </div>
        <?php if ($featuredServices === []): ?>
            <p class="empty-state">Hiện chưa có dịch vụ đang hoạt động. Vui lòng quay lại sau.</p>
        <?php else: ?>
        <div class="service-teasers">
            <?php foreach ($featuredServices as $index => $service): ?>
                <a class="teaser-card" href="<?= BASE_URL ?>?act=booking-service&amp;service_id=<?= (int) $service['id'] ?>">
                    <?php if (!empty($service['image_url'])): ?>
                        <img class="teaser-image" src="<?= htmlspecialchars(publicMediaUrl($service['image_url']) ?? '', ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                    <?php endif; ?>
                    <span class="eyebrow">0<?= htmlspecialchars((string) ($index + 1), ENT_QUOTES, 'UTF-8') ?></span><h3><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($service['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                    <strong><?= number_format((float) $service['price'], 0, ',', '.') ?>đ <span><?= (int) $service['duration_minutes'] ?> phút →</span></strong>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php if ($activePromotions !== []): ?>
    <section class="active-promotions page-wrap">
        <div class="section-heading"><div><h2>Ưu đãi đang áp dụng</h2><p>Mã còn hiệu lực được cập nhật từ hệ thống.</p></div></div>
        <div class="promotion-list">
            <?php foreach ($activePromotions as $promotion): ?>
                <article>
                    <strong><?= htmlspecialchars($promotion['code'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars($promotion['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                    <small>
                        <?= htmlspecialchars($promotion['discount_type'] === 'percentage' ? (int) $promotion['discount_value'] . '% giảm' : number_format((float) $promotion['discount_value'], 0, ',', '.') . 'đ giảm', ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($promotion['max_discount'] !== null): ?> · Tối đa <?= number_format((float) $promotion['max_discount'], 0, ',', '.') ?>đ<?php endif; ?>
                        <?php if ((float) $promotion['min_order_value'] > 0): ?> · Đơn từ <?= number_format((float) $promotion['min_order_value'], 0, ',', '.') ?>đ<?php endif; ?>
                    </small>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
<section class="booking-banner">
    <div class="page-wrap booking-inner">
        <div>
            <h2>Sẵn sàng cho<br>diện mạo mới?</h2>
            <?php if ($branch !== null): ?>
                <p><?= htmlspecialchars($branch['name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(substr($branch['open_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(substr($branch['close_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <p>Hiện chưa có chi nhánh đang hoạt động.</p>
            <?php endif; ?>
        </div>
        <div><a class="button button-dark" href="<?= BASE_URL ?>?act=booking-service">Đặt lịch của bạn →</a><p class="small-note"><?= number_format($serviceCount) ?> dịch vụ đang được cung cấp</p></div>
    </div>
</section>
