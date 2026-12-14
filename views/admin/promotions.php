<?php
/** @var array<int, array{id: int|string, code: string, description: string|null, discount_type: string, discount_value: int|float|string, max_discount: int|float|string|null, min_order_value: int|float|string, start_date: string, end_date: string, usage_limit: int|string, used_count: int|string, is_active: int|string}> $promotions */
$formatDateTimeLocal = static fn(string $value): string => str_replace(' ', 'T', substr($value, 0, 16));
?>
<section class="admin-content">
    <header class="admin-heading"><h1>QUẢN LÝ KHUYẾN MÃI</h1><p>Tạo và cập nhật mã giảm giá được sử dụng khi đặt lịch.</p></header>
    <details class="admin-panel editor-panel">
        <summary>+ Tạo mã khuyến mãi</summary>
        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-promotions" data-method="POST" class="admin-form-grid">
            <?= csrfHiddenInput() ?>
            <label>Mã khuyến mãi <input name="code" maxlength="50" required></label>
            <label>Loại giảm giá <select name="discount_type"><option value="percentage">Phần trăm</option><option value="fixed_amount">Số tiền cố định</option></select></label>
            <label>Giá trị <input name="discount_value" type="number" min="0" step="1" required></label>
            <label>Giảm tối đa (đ) <input name="max_discount" type="number" min="0" step="1"></label>
            <label>Đơn tối thiểu (đ) <input name="min_order_value" type="number" min="0" step="1" value="0" required></label>
            <label>Giới hạn lượt dùng <input name="usage_limit" type="number" min="1" step="1" required></label>
            <label>Bắt đầu <input name="start_date" type="datetime-local" required></label>
            <label>Kết thúc <input name="end_date" type="datetime-local" required></label>
            <label class="wide-field">Mô tả <textarea name="description"></textarea></label>
            <label>Trạng thái <select name="is_active"><option value="1">Đang hoạt động</option><option value="0">Ngừng hoạt động</option></select></label>
            <button class="dark" type="submit">Tạo mã</button>
            <small data-form-message aria-live="polite"></small>
        </form>
    </details>
    <div class="catalog-list">
        <?php if ($promotions === []): ?>
            <p class="admin-panel empty-state">Chưa có mã khuyến mãi trong cơ sở dữ liệu.</p>
        <?php else: ?>
            <?php foreach ($promotions as $promotion): ?>
                <article class="admin-panel catalog-item">
                    <div class="catalog-item-heading">
                        <div><h2><?= htmlspecialchars($promotion['code'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars($promotion['description'] ?? 'Không có mô tả', ENT_QUOTES, 'UTF-8') ?></p></div>
                        <strong><?= htmlspecialchars($promotion['discount_type'] === 'percentage' ? (int) $promotion['discount_value'] . '%' : number_format((float) $promotion['discount_value'], 0, ',', '.') . 'đ', ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <p class="catalog-meta">Áp dụng <?= htmlspecialchars($promotion['start_date'], ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars($promotion['end_date'], ENT_QUOTES, 'UTF-8') ?> · <?= number_format((int) $promotion['used_count']) ?>/<?= number_format((int) $promotion['usage_limit']) ?> lượt · Đơn tối thiểu <?= number_format((float) $promotion['min_order_value'], 0, ',', '.') ?>đ</p>
                    <span class="state-pill <?= (int) $promotion['is_active'] === 1 ? 'state-active' : '' ?>"><?= (int) $promotion['is_active'] === 1 ? 'Đang hoạt động' : 'Ngừng hoạt động' ?></span>
                    <details>
                        <summary>Sửa khuyến mãi</summary>
                        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-promotions" data-method="PUT" class="admin-form-grid">
                            <?= csrfHiddenInput() ?>
                            <input type="hidden" name="id" value="<?= (int) $promotion['id'] ?>">
                            <label>Mã khuyến mãi <input name="code" maxlength="50" value="<?= htmlspecialchars($promotion['code'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Loại giảm giá <select name="discount_type"><option value="percentage" <?= htmlspecialchars($promotion['discount_type'] === 'percentage' ? 'selected' : '', ENT_QUOTES, 'UTF-8') ?>>Phần trăm</option><option value="fixed_amount" <?= htmlspecialchars($promotion['discount_type'] === 'fixed_amount' ? 'selected' : '', ENT_QUOTES, 'UTF-8') ?>>Số tiền cố định</option></select></label>
                            <label>Giá trị <input name="discount_value" type="number" min="0" step="1" value="<?= (int) $promotion['discount_value'] ?>" required></label>
                            <label>Giảm tối đa (đ) <input name="max_discount" type="number" min="0" step="1" value="<?= htmlspecialchars((string) ($promotion['max_discount'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                            <label>Đơn tối thiểu (đ) <input name="min_order_value" type="number" min="0" step="1" value="<?= (int) $promotion['min_order_value'] ?>" required></label>
                            <label>Giới hạn lượt dùng <input name="usage_limit" type="number" min="1" step="1" value="<?= (int) $promotion['usage_limit'] ?>" required></label>
                            <label>Bắt đầu <input name="start_date" type="datetime-local" value="<?= htmlspecialchars($formatDateTimeLocal($promotion['start_date']), ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Kết thúc <input name="end_date" type="datetime-local" value="<?= htmlspecialchars($formatDateTimeLocal($promotion['end_date']), ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label class="wide-field">Mô tả <textarea name="description"><?= htmlspecialchars($promotion['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></label>
                            <label>Trạng thái <select name="is_active"><option value="1" <?= (int) $promotion['is_active'] === 1 ? 'selected' : '' ?>>Đang hoạt động</option><option value="0" <?= (int) $promotion['is_active'] !== 1 ? 'selected' : '' ?>>Ngừng hoạt động</option></select></label>
                            <button class="dark" type="submit">Lưu thay đổi</button>
                            <small data-form-message aria-live="polite"></small>
                        </form>
                        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-promotions" data-method="DELETE" class="delete-form" data-confirm="Xóa mã khuyến mãi này?">
                            <?= csrfHiddenInput() ?>
                            <input type="hidden" name="id" value="<?= (int) $promotion['id'] ?>">
                            <button type="submit" class="danger-button">Xóa mã</button>
                            <small data-form-message aria-live="polite"></small>
                        </form>
                    </details>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
