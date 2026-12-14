<?php
/** @var array<int, array{id: int|string, name: string, address: string, phone: string|null, open_time: string, close_time: string}> $branches */
?>
<section class="page-section page-wrap">
    <div class="page-heading">
        <p class="eyebrow">Poly Style Barber / Chi nhánh</p>
        <h1>Gần bạn. Đúng chất bạn.</h1>
        <p>Địa chỉ và giờ hoạt động đồng bộ với thông tin chi nhánh trong hệ thống.</p>
    </div>
    <?php if ($branches === []): ?>
        <p class="empty-state">Hiện chưa có chi nhánh đang hoạt động.</p>
    <?php else: ?>
        <div class="branch-layout">
            <div class="branch-list">
                <?php foreach ($branches as $index => $branch): ?>
                    <button class="branch-option <?= htmlspecialchars($index === 0 ? 'selected' : '', ENT_QUOTES, 'UTF-8') ?>" type="button" data-branch="<?= (int) $index ?>">
                        <span>
                            <strong><?= htmlspecialchars($branch['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= htmlspecialchars($branch['address'], ENT_QUOTES, 'UTF-8') ?></small>
                            <small><?= htmlspecialchars(substr($branch['open_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(substr($branch['close_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></small>
                        </span>
                        <b>Xem →</b>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="branch-feature">
                <?php foreach ($branches as $index => $branch): ?>
                    <article class="branch-panel branch-info-panel <?= htmlspecialchars($index === 0 ? 'is-active' : '', ENT_QUOTES, 'UTF-8') ?>" data-branch-panel="<?= (int) $index ?>">
                        <p class="eyebrow">POLY STYLE BARBER</p>
                        <h2><?= htmlspecialchars($branch['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <dl>
                            <div><dt>Địa chỉ</dt><dd><?= htmlspecialchars($branch['address'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <div><dt>Giờ hoạt động</dt><dd><?= htmlspecialchars(substr($branch['open_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(substr($branch['close_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <?php if (!empty($branch['phone'])): ?>
                                <div><dt>Điện thoại</dt><dd><a href="tel:<?= htmlspecialchars($branch['phone'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($branch['phone'], ENT_QUOTES, 'UTF-8') ?></a></dd></div>
                            <?php endif; ?>
                        </dl>
                        <a class="button button-dark" href="<?= BASE_URL ?>?act=booking-service&amp;location_id=<?= (int) $branch['id'] ?>">Đặt lịch tại chi nhánh này →</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
