<?php
/** @var array<int, array{id: int|string, name: string}> $branches */
/** @var array<int, array{staff_id: int|string, location_id: int|string, full_name: string, title: string, bio: string|null, experience_years: int|string, rating_avg: int|float|string, rating_count: int|string, avatar_url: string|null}> $barbers */
/** @var int|null $selectedLocationId */
?>
<section class="page-section page-wrap">
    <div class="page-heading">
        <p class="eyebrow">Poly Style Barber / Đội ngũ</p>
        <h1>Gặp người giữ chất riêng.</h1>
        <p>Danh sách nhân viên đang hoạt động được cập nhật trực tiếp từ hệ thống.</p>
    </div>
    <form class="barber-toolbar" method="get" action="<?= BASE_URL ?>">
        <input type="hidden" name="act" value="barbers">
        <label class="select-wrap">
            <span class="visually-hidden">Lọc theo chi nhánh</span>
            <select name="location_id" aria-label="Lọc theo chi nhánh">
                <option value="">Tất cả chi nhánh</option>
                <?php foreach ($branches as $branch): ?>
                    <option value="<?= (int) $branch['id'] ?>" <?= htmlspecialchars($selectedLocationId === (int) $branch['id'] ? 'selected' : '', ENT_QUOTES, 'UTF-8') ?>><?= htmlspecialchars($branch['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="button button-outline">Lọc</button>
        <span><?= number_format(count($barbers)) ?> nhân viên đang hoạt động</span>
    </form>
    <div class="barber-grid">
        <?php if ($barbers === []): ?>
            <p class="empty-state">Không có nhân viên đang hoạt động tại chi nhánh này.</p>
        <?php else: ?>
            <?php foreach ($barbers as $barber): ?>
                <?php
                $barberLocation = null;
                foreach ($branches as $branch) {
                    if ((int) $branch['id'] === (int) $barber['location_id']) {
                        $barberLocation = $branch;
                        break;
                    }
                }
                $rating = (float) $barber['rating_avg'];
                ?>
                <article class="barber-card">
                    <?php if (!empty($barber['avatar_url'])): ?>
                        <img src="<?= htmlspecialchars(publicMediaUrl($barber['avatar_url']) ?? '', ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($barber['full_name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                    <?php else: ?>
                        <div class="barber-avatar-placeholder" aria-hidden="true">POLY STYLE</div>
                    <?php endif; ?>
                    <div class="barber-info">
                        <p class="eyebrow"><?= htmlspecialchars($barber['title'], ENT_QUOTES, 'UTF-8') ?></p>
                        <h2><?= htmlspecialchars($barber['full_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><?= (int) $barber['experience_years'] ?> năm kinh nghiệm<?= !empty($barber['bio']) ? ' · ' . htmlspecialchars($barber['bio'], ENT_QUOTES, 'UTF-8') : '' ?></p>
                        <div class="barber-meta">
                            <span><?= htmlspecialchars(($rating > 0 ? '★ ' . number_format($rating, 1, ',', '.') . ' · ' . number_format((int) $barber['rating_count']) . ' đánh giá' : 'Chưa có đánh giá') . ' · ' . ($barberLocation['name'] ?? 'Chi nhánh'), ENT_QUOTES, 'UTF-8') ?></span>
                            <a href="<?= BASE_URL ?>?act=booking-service&amp;location_id=<?= (int) $barber['location_id'] ?>">Đặt lịch →</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
