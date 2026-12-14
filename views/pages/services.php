<?php
/** @var array<int, array{id: int|string, name: string, description: string|null, price: int|float|string, duration_minutes: int|string, image_url: string|null}> $services */
?>
<section class="page-section page-wrap">
    <div class="page-heading">
        <p class="eyebrow">Poly Style Barber / Dịch vụ</p>
        <h1>Chăm chút từng chi tiết.</h1>
        <p>Dịch vụ dành riêng cho phái mạnh. Giá minh bạch, trải nghiệm trọn vẹn.</p>
    </div>
    <div class="service-grid" id="services-list">
        <?php if ($services === []): ?>
            <p class="empty-state">Hiện chưa có dịch vụ đang hoạt động. Vui lòng quay lại sau.</p>
        <?php else: ?>
            <?php foreach ($services as $index => $service): ?>
                <article class="service-card">
                    <?php if (!empty($service['image_url'])): ?>
                        <img class="service-card-image" src="<?= htmlspecialchars(publicMediaUrl($service['image_url']) ?? '', ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                    <?php endif; ?>
                    <p class="eyebrow">DỊCH VỤ <?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?> / <?= (int) $service['duration_minutes'] ?> PHÚT</p>
                    <h2><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($service['description'] ?? 'Liên hệ để biết thêm chi tiết.', ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="service-card-bottom">
                        <strong><?= number_format((float) $service['price'], 0, ',', '.') ?>đ</strong>
                        <a class="button button-dark" href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=booking-service&amp;service_id=<?= (int) $service['id'] ?>">Đặt dịch vụ →</a>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
